<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Identity\Enums\Role;
use App\Domain\Publishing\Models\Redirect;
use App\Livewire\Content\ServiceEditor;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/**
 * C4 step 1: publishing a service under a new slug moves everything whose address contains it (the
 * user's choice: cascade). Each published sub-service gets a 301, and the addresses stored in content
 * payloads follow, in both draft and published (FR-C05, FR-C10, NFR-11).
 */
beforeEach(function () {
    config(['cms.website_url' => 'https://web.test', 'cms.revalidate_secret' => 'shh']);
    Http::fake(['web.test/api/revalidate' => Http::response(['revalidated' => [], 'now' => now()->toIso8601String()])]);
    seedLiveSite();
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::ContentEditor->value)));

    $this->service = Service::query()->where('slug', 'web-design')->firstOrFail();
    // One sub-service still in Draft: it has no live address, so it gets no 301.
    $this->draftSub = SubService::query()->where('slug', 'website-redesign')->firstOrFail();
    $this->draftSub->forceFill(['status' => ContentStatus::Draft, 'published' => null, 'published_at' => null])->save();
    // A lookalike address that must not move.
    $this->home = Page::query()->where('key', 'home')->firstOrFail();
    $this->home->forceFill(['draft' => [...$this->home->draft, 'note' => '/services/web-design-x']])->save();
});

function publishServiceAs(Service $service, string $slug): void
{
    Livewire::test(ServiceEditor::class, ['service' => $service->fresh()])->set('form.slug', $slug)->call('publish')->assertHasNoErrors();
    app()->terminate();
}

it('adds a 301 for the service and each published sub-service, not for one in Draft', function () {
    publishServiceAs($this->service, 'websites');

    expect(Redirect::query()->pluck('to_path', 'from_path')->all())->toMatchArray([
        '/services/web-design' => '/services/websites',
        '/services/web-design/ux-research-site-map' => '/services/websites/ux-research-site-map',
        '/services/web-design/landing-page-design' => '/services/websites/landing-page-design',
    ])->and(Redirect::query()->where('from_path', '/services/web-design/website-redesign')->exists())->toBeFalse()
        ->and(Redirect::query()->where('from_path', 'like', '/services/web-design/%')->count())->toBe(4);
});

it('rewrites the addresses stored in sub-service, homepage and case-study payloads, draft and published', function () {
    publishServiceAs($this->service, 'websites');

    $sub = SubService::query()->where('slug', 'ux-research-site-map')->firstOrFail();
    $home = $this->home->fresh();
    $study = CaseStudy::query()->where('slug', 'accounting-firm')->firstOrFail();

    foreach (['draft', 'published'] as $column) {
        expect($sub->{$column}['href'])->toBe('/services/websites/ux-research-site-map')
            ->and(array_column($sub->{$column}['breadcrumb'], 'href'))->toContain('/services/websites')
            ->and(array_column($home->{$column}['services'], 'href'))->toContain('/services/websites')->not->toContain('/services/web-design')
            ->and(array_column($study->{$column}['services'], 'href'))->toContain('/services/websites');
    }
    expect($this->draftSub->fresh()->draft['href'])->toBe('/services/websites/website-redesign')
        ->and($home->draft['note'])->toBe('/services/web-design-x')
        ->and(json_encode(Service::query()->where('slug', 'web-development')->first()?->published))->not->toContain('/services/websites');
});

it('refreshes every moved page on the website, and the redirects', function () {
    publishServiceAs($this->service, 'websites');

    Http::assertSent(function (Request $request): bool {
        $tags = (array) $request['tags'];

        return in_array('service:web-design', $tags, true) && in_array('service:websites', $tags, true)
            && in_array('sub-service:ux-research-site-map', $tags, true) && in_array('redirects', $tags, true)
            && array_intersect(Page::query()->where('key', 'home')->firstOrFail()->cacheTags(), $tags) !== []
            && array_intersect(CaseStudy::query()->where('slug', 'accounting-firm')->firstOrFail()->cacheTags(), $tags) !== [];
    });
});

it('logs the move', function () {
    publishServiceAs($this->service, 'websites');

    $activity = Activity::query()->where('event', 'moved')->sole();
    expect($activity->properties['from'])->toBe('/services/web-design')
        ->and($activity->properties['to'])->toBe('/services/websites')
        ->and($activity->properties['redirected_sub_services'])->toHaveCount(4);
});

it('leaves no loop when the slug goes back', function () {
    publishServiceAs($this->service, 'websites');
    publishServiceAs($this->service, 'web-design');

    expect(Redirect::query()->where('from_path', '/services/web-design')->exists())->toBeFalse()
        ->and(Redirect::query()->where('from_path', '/services/web-design/ux-research-site-map')->exists())->toBeFalse()
        ->and(Redirect::query()->where('from_path', '/services/websites')->value('to_path'))->toBe('/services/web-design')
        ->and(Redirect::query()->whereColumn('from_path', 'to_path')->exists())->toBeFalse()
        ->and(SubService::query()->where('slug', 'ux-research-site-map')->firstOrFail()->published['href'])->toBe('/services/web-design/ux-research-site-map');
});

it('moves nothing when the slug stays the same', function () {
    Livewire::test(ServiceEditor::class, ['service' => $this->service])->set('form.lead', 'A new lead.')->call('publish')->assertHasNoErrors();

    expect(Redirect::query()->where('from_path', 'like', '/services/web-design%')->exists())->toBeFalse()
        ->and(Activity::query()->where('event', 'moved')->exists())->toBeFalse();
});
