<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Enums\InsightTopic;
use App\Domain\Content\Enums\SubServiceLayout;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Leads\Enums\LeadStatus;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Models\LeadNote;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Media\Models\MediaUsage;
use App\Domain\Publishing\Models\ContentRevision;
use App\Domain\Publishing\Models\Redirect;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * C1: the domain models. Each saves and reads back through its factory with ULID keys and its casts;
 * relations, cascades and unique keys hold; revisions and lead notes are append-only.
 */
dataset('models', [
    Page::class, LegalPage::class, Service::class, SubService::class, CaseStudy::class, Insight::class,
    Redirect::class, Lead::class, LeadNote::class, ContentRevision::class, SiteSettingsVersion::class,
    MediaAsset::class, MediaUsage::class,
]);

it('saves :dataset with a ULID key and reads it back', function (string $class) {
    /** @var Model $model */
    $model = $class::factory()->create();
    $fresh = $class::query()->findOrFail($model->getKey());

    expect(Str::isUlid($model->getKey()))->toBeTrue()
        ->and($fresh->getKey())->toBe($model->getKey());
})->with('models');

it('casts statuses, layout and topic to the domain enums and JSON to arrays', function () {
    $page = Page::factory()->create(['draft' => ['hero' => ['headline' => 'Hello']]]);
    $sub = SubService::factory()->create(['layout' => SubServiceLayout::Article]);
    $insight = Insight::factory()->create(['topic' => InsightTopic::Marketing]);
    $lead = Lead::factory()->create();

    expect($page->fresh()->status)->toBe(ContentStatus::Draft)
        ->and($page->fresh()->draft)->toBe(['hero' => ['headline' => 'Hello']])
        ->and($page->fresh()->published)->toBeNull()
        ->and($sub->fresh()->layout)->toBe(SubServiceLayout::Article)
        ->and($insight->fresh()->topic)->toBe(InsightTopic::Marketing)
        ->and($lead->fresh()->status)->toBe(LeadStatus::New);
});

it('records who published an item, and keeps the item when that user is deleted', function () {
    $user = User::factory()->create();
    $case = CaseStudy::factory()->published($user)->create();

    expect($case->fresh()->publishedBy->is($user))->toBeTrue()
        ->and($case->fresh()->status)->toBe(ContentStatus::Published)
        ->and($case->fresh()->published_at)->not->toBeNull();

    $user->delete();
    expect($case->fresh()->published_by)->toBeNull();
});

it('nests sub-services under their service, in position order, and deletes them with it', function () {
    $service = Service::factory()->create();
    $second = SubService::factory()->for($service)->create(['position' => 2]);
    $first = SubService::factory()->for($service)->create(['position' => 1]);

    expect($service->subServices->modelKeys())->toBe([$first->getKey(), $second->getKey()])
        ->and($first->service->is($service))->toBeTrue();

    $service->delete();
    expect(SubService::query()->count())->toBe(0);
});

it('keeps slugs unique per sub-service parent, not across parents', function () {
    $web = Service::factory()->create();
    $brand = Service::factory()->create();
    SubService::factory()->for($web)->create(['slug' => 'strategy']);
    SubService::factory()->for($brand)->create(['slug' => 'strategy']);

    expect(fn () => SubService::factory()->for($web)->create(['slug' => 'strategy']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('keeps :dataset unique', function (string $class, array $attributes) {
    $class::factory()->create($attributes);

    expect(fn () => $class::factory()->create($attributes))->toThrow(UniqueConstraintViolationException::class);
})->with([
    'page key' => [Page::class, ['key' => 'home']],
    'legal slug' => [LegalPage::class, ['slug' => 'privacy-policy']],
    'service slug' => [Service::class, ['slug' => 'branding']],
    'case-study slug' => [CaseStudy::class, ['slug' => 'acme']],
    'insight slug' => [Insight::class, ['slug' => 'seo-basics']],
    'redirect from' => [Redirect::class, ['from_path' => '/old']],
    'lead reference' => [Lead::class, ['reference' => 'LD-0001']],
    'lead idempotency key' => [Lead::class, ['idempotency_key' => 'k-1']],
    'settings version' => [SiteSettingsVersion::class, ['version' => 1]],
]);

it('keeps the revisions of an item, numbered once each', function () {
    $insight = Insight::factory()->create();
    ContentRevision::factory()->for($insight, 'revisionable')->create(['revision' => 1]);
    ContentRevision::factory()->for($insight, 'revisionable')->create(['revision' => 2]);

    expect($insight->revisions()->pluck('revision')->all())->toBe([1, 2])
        ->and(fn () => ContentRevision::factory()->for($insight, 'revisionable')->create(['revision' => 2]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('does not let a content revision be changed or deleted', function () {
    $revision = ContentRevision::factory()->create();

    expect(fn () => $revision->update(['payload' => ['changed' => true]]))->toThrow(LogicException::class)
        ->and(fn () => $revision->delete())->toThrow(LogicException::class)
        ->and($revision->fresh())->not->toBeNull();
});

it('appends notes to a lead, never changing or deleting one, and deletes them with the lead', function () {
    $lead = Lead::factory()->create();
    $note = LeadNote::factory()->for($lead)->create(['body' => 'Called back']);

    expect($lead->notes->modelKeys())->toBe([$note->getKey()])
        ->and($note->author)->toBeInstanceOf(User::class)
        ->and(fn () => $note->update(['body' => 'Edited']))->toThrow(LogicException::class)
        ->and(fn () => $note->delete())->toThrow(LogicException::class);

    $lead->delete();
    expect(LeadNote::query()->count())->toBe(0);
});

it('records where a media asset is used, once per field, and soft-deletes the asset', function () {
    $asset = MediaAsset::factory()->create();
    $page = Page::factory()->create();
    MediaUsage::factory()->for($asset)->for($page, 'usable')->create(['field' => 'hero.image']);

    expect($asset->usages()->count())->toBe(1)
        ->and($asset->usages()->first()->usable->is($page))->toBeTrue()
        ->and(fn () => MediaUsage::factory()->for($asset)->for($page, 'usable')->create(['field' => 'hero.image']))
        ->toThrow(UniqueConstraintViolationException::class);

    $asset->delete();
    expect(MediaAsset::query()->count())->toBe(0)
        ->and(MediaAsset::withTrashed()->count())->toBe(1);
});
