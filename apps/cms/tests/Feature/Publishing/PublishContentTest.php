<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Publishing\Actions\PublishContent;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * PublishContent: the one writer of `published`. It validates the draft against the contract, copies
 * it to published and appends a numbered content revision.
 */
function publishFixture(string $path): array
{
    return json_decode((string) file_get_contents(dirname(__DIR__, 5).'/packages/contracts/fixtures/'.$path), true, flags: JSON_THROW_ON_ERROR);
}

it('copies the draft to published and records who published it and when', function () {
    $user = User::factory()->create();
    $content = publishFixture('getInsight/service-pages.json');
    $insight = Insight::factory()->create(['draft' => $content]);

    app(PublishContent::class)->handle($insight, $user);

    $insight->refresh();
    expect($insight->status)->toBe(ContentStatus::Published)
        ->and($insight->published)->toEqual($content)
        ->and($insight->published_at)->not->toBeNull()
        ->and($insight->publishedBy->is($user))->toBeTrue();
});

it('appends a revision for every publish, numbered from 1', function () {
    $user = User::factory()->create();
    $content = publishFixture('getInsight/service-pages.json');
    $insight = Insight::factory()->create(['draft' => $content]);

    app(PublishContent::class)->handle($insight, $user);
    $insight->draft = [...$content, 'title' => 'A second title'];
    app(PublishContent::class)->handle($insight, $user);

    $revisions = $insight->revisions()->get();
    expect($revisions->pluck('revision')->all())->toBe([1, 2])
        ->and($revisions[0]->payload)->toEqual($content)
        ->and($revisions[1]->payload['title'])->toBe('A second title')
        ->and($revisions[1]->published_by)->toBe($user->id);
});

it('refuses a draft the contract rejects, and leaves the item as it was', function () {
    $content = publishFixture('getCaseStudy/d2c-skincare.json');
    $content['results'][0]['verified'] = false;
    $case = CaseStudy::factory()->create(['draft' => $content]);

    expect(fn () => app(PublishContent::class)->handle($case, User::factory()->create()))
        ->toThrow(ValidationException::class);

    expect($case->fresh()->status)->toBe(ContentStatus::Draft)
        ->and($case->fresh()->published)->toBeNull()
        ->and($case->revisions()->count())->toBe(0);
});
