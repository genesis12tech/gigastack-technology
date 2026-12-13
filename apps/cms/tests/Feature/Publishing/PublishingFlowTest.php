<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Publishing\Actions\PublishContent;
use App\Domain\Publishing\Actions\SaveDraft;
use App\Domain\Publishing\Actions\UnpublishContent;
use App\Domain\Publishing\Jobs\RetryRevalidation;
use App\Domain\Publishing\Models\Redirect;
use App\Models\User;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Spatie\Activitylog\Models\Activity;

/**
 * C3 step 1 (FR-C10, FR-C11, FR-A05): publish, unpublish and save draft, with the activity log, website
 * revalidation after the response, and a 301 when a published slug changes.
 */
beforeEach(function () {
    config(['cms.website_url' => 'https://web.test', 'cms.revalidate_secret' => 'shh']);
    $this->user = User::factory()->create();
});

/**
 * The website accepts revalidation (failure tests fake their own answer instead: the first stub that
 * matches wins).
 */
function fakeWebsite(): void
{
    Http::fake(['web.test/api/revalidate' => Http::response(['revalidated' => [], 'now' => now()->toIso8601String()])]);
}

/**
 * Run what the app does once the response has gone (terminating callbacks).
 */
function afterResponse(): void
{
    app()->terminate();
}

describe('publish', function () {
    it('logs who published what', function () {
        fakeWebsite();
        $insight = Insight::factory()->create(['draft' => contractFixture('getInsight/service-pages.json')]);

        app(PublishContent::class)->handle($insight, $this->user);

        $activity = Activity::query()->latest('id')->firstOrFail();
        expect($activity->event)->toBe('published')
            ->and($activity->description)->toBe('Published')
            ->and($activity->subject->is($insight))->toBeTrue()
            ->and($activity->causer->is($this->user))->toBeTrue()
            ->and($activity->properties['revision'])->toBe(1);
    });

    it('asks the website to refresh the item after the response, with the secret', function () {
        fakeWebsite();
        $insight = Insight::factory()->create(['slug' => 'service-pages', 'draft' => contractFixture('getInsight/service-pages.json')]);

        app(PublishContent::class)->handle($insight, $this->user);
        Http::assertNothingSent();
        afterResponse();

        Http::assertSent(fn ($request) => $request->url() === 'https://web.test/api/revalidate'
            && $request->header('x-revalidate-secret') === ['shh']
            && $request['tags'] === ['insight:service-pages', 'insights', 'page:home', 'sitemap']);
    });

    it('adds a 301 from the old address when a published slug changes, and refreshes redirects', function () {
        fakeWebsite();
        $content = contractFixture('getInsight/service-pages.json');
        $insight = Insight::factory()->create(['slug' => $content['slug'], 'draft' => $content]);
        app(PublishContent::class)->handle($insight, $this->user);
        afterResponse();

        $insight->draft = [...$content, 'slug' => 'writing-service-pages'];
        app(PublishContent::class)->handle($insight, $this->user);
        afterResponse();

        expect($insight->fresh()->slug)->toBe('writing-service-pages')
            ->and(Redirect::query()->where('from_path', '/insights/'.$content['slug'])->first())
            ->to_path->toBe('/insights/writing-service-pages')
            ->type->toBe(301);
        Http::assertSent(fn ($request) => in_array('redirects', $request['tags'], true)
            && in_array('insight:'.$content['slug'], $request['tags'], true)
            && in_array('insight:writing-service-pages', $request['tags'], true));
    });

    it('points older redirects at the new address and drops one that would loop', function () {
        fakeWebsite();
        $content = contractFixture('getInsight/service-pages.json');
        $insight = Insight::factory()->create(['slug' => $content['slug'], 'draft' => $content]);
        app(PublishContent::class)->handle($insight, $this->user);
        Redirect::factory()->create(['from_path' => '/insights/older', 'to_path' => '/insights/'.$content['slug'], 'type' => 301]);
        Redirect::factory()->create(['from_path' => '/insights/next', 'to_path' => '/insights/elsewhere', 'type' => 301]);

        $insight->draft = [...$content, 'slug' => 'next'];
        app(PublishContent::class)->handle($insight, $this->user);

        expect(Redirect::query()->where('from_path', '/insights/older')->value('to_path'))->toBe('/insights/next')
            ->and(Redirect::query()->where('from_path', '/insights/next')->exists())->toBeFalse();
    });

    it('adds no redirect the first time, or when the slug stays the same', function () {
        fakeWebsite();
        $content = contractFixture('getInsight/service-pages.json');
        $insight = Insight::factory()->create(['slug' => $content['slug'], 'draft' => $content]);

        app(PublishContent::class)->handle($insight, $this->user);
        app(PublishContent::class)->handle($insight, $this->user);

        expect(Redirect::query()->count())->toBe(0);
    });
});

describe('unpublish', function () {
    it('takes the item off the website, logs it and refreshes it, keeping the draft', function () {
        fakeWebsite();
        $content = contractFixture('getLegalPage/terms.json');
        $legal = LegalPage::factory()->create(['slug' => 'terms', 'draft' => $content]);
        app(PublishContent::class)->handle($legal, $this->user);
        afterResponse();

        app(UnpublishContent::class)->handle($legal, $this->user);
        afterResponse();

        $legal->refresh();
        expect($legal->status)->toBe(ContentStatus::Draft)
            ->and($legal->published)->toBeNull()
            ->and($legal->published_at)->toBeNull()
            ->and($legal->draft)->toEqual($content)
            ->and(Activity::query()->latest('id')->firstOrFail()->event)->toBe('unpublished');
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['tags'] === ['legal:terms', 'sitemap']);
    });
});

describe('save draft', function () {
    it('stores the draft and keeps list columns current, without touching what is live', function () {
        fakeWebsite();
        $content = contractFixture('getLegalPage/terms.json');
        $legal = LegalPage::factory()->create(['slug' => 'terms', 'draft' => $content]);
        app(PublishContent::class)->handle($legal, $this->user);

        app(SaveDraft::class)->handle($legal, [...$content, 'title' => 'Terms of service']);

        $legal->refresh();
        expect($legal->draft['title'])->toBe('Terms of service')
            ->and($legal->title)->toBe('Terms of service')
            ->and($legal->published['title'])->toBe($content['title'])
            ->and($legal->status)->toBe(ContentStatus::Published);
    });

    it('does not refresh the website for a draft', function () {
        fakeWebsite();
        $page = Page::factory()->create(['key' => 'about', 'draft' => contractFixture('getPage/about.json')]);

        app(SaveDraft::class)->handle($page, contractFixture('getPage/about.json'));
        afterResponse();

        Http::assertNothingSent();
    });
});

describe('revalidation failure', function () {
    it('queues a retry with backoff when the website does not answer', function () {
        Http::fake(['web.test/api/revalidate' => Http::response(null, 503)]);
        Queue::fake();
        $page = Page::factory()->create(['key' => 'about', 'draft' => contractFixture('getPage/about.json')]);

        app(PublishContent::class)->handle($page, $this->user);
        afterResponse();

        Queue::assertPushed(RetryRevalidation::class, fn (RetryRevalidation $job) => $job->tags === ['page:about', 'sitemap']);
        expect((new RetryRevalidation(['x']))->backoff())->toBe([30, 120, 600, 1800])
            ->and((new RetryRevalidation(['x']))->tries)->toBe(5);
    });

    it('retries from the queue and fails loudly so the job is retried', function () {
        Http::fake(['web.test/api/revalidate' => Http::sequence()->push(null, 500)->push(['revalidated' => ['sitemap'], 'now' => now()->toIso8601String()])]);
        $job = new RetryRevalidation(['sitemap']);

        expect(fn () => $job->handle())->toThrow(RequestException::class);
        $job->handle();

        Http::assertSentCount(2);
    });
});

describe('revalidation off', function () {
    it('does not call the website when no revalidation secret is set (local and seeding)', function () {
        config(['cms.revalidate_secret' => null]);
        Http::fake();
        $page = Page::factory()->create(['key' => 'about', 'draft' => contractFixture('getPage/about.json')]);

        app(PublishContent::class)->handle($page, $this->user);
        afterResponse();

        Http::assertNothingSent();
    });
});
