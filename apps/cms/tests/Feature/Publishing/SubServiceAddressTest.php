<?php

use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Identity\Enums\Role;
use App\Domain\Publishing\Models\Redirect;
use App\Livewire\Content\SubServiceEditor;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/**
 * C4 step 2: publishing a sub-service under a new slug or parent moves its page. The old address gets a 301,
 * the addresses other payloads hold for it follow (its parent's sub-service list and cards, sibling related
 * links), and under a new parent its cards move to that service (FR-C05, FR-C10, NFR-11).
 */
beforeEach(function () {
    config(['cms.website_url' => 'https://web.test', 'cms.revalidate_secret' => 'shh']);
    Http::fake(['web.test/api/revalidate' => Http::response(['revalidated' => [], 'now' => now()->toIso8601String()])]);
    seedLiveSite();
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::ContentEditor->value)));

    $this->sub = SubService::query()->where('slug', 'mern-stack')->firstOrFail();
});

/**
 * @param  array<string, string>  $changes
 */
function publishSubServiceWith(SubService $sub, array $changes): Testable
{
    $sub = $sub->fresh();
    $editor = Livewire::test(SubServiceEditor::class, ['service' => $sub->service, 'subService' => $sub]);
    foreach ($changes as $field => $value) {
        $editor->set('form.'.$field, $value);
    }
    $editor->call('publish')->assertHasNoErrors();
    app()->terminate();

    return $editor;
}

/**
 * @return list<string>
 */
function subServiceHrefs(string $service, string $list, string $column = 'published'): array
{
    return array_column(Service::query()->where('slug', $service)->firstOrFail()->getAttribute($column)[$list], 'href');
}

it('adds a 301 and rewrites the parent’s links when the slug changes', function () {
    publishSubServiceWith($this->sub, ['slug' => 'mern'])
        ->assertRedirect(route('services.sub-services.edit', ['service' => 'web-development', 'subService' => 'mern']));

    expect(Redirect::query()->where('from_path', '/services/web-development/mern-stack')->value('to_path'))->toBe('/services/web-development/mern')
        ->and(subServiceHrefs('web-development', 'subServices'))->toContain('/services/web-development/mern')->not->toContain('/services/web-development/mern-stack')
        ->and(subServiceHrefs('web-development', 'subServiceCards', 'draft'))->toContain('/services/web-development/mern')
        ->and($this->sub->fresh())->slug->toBe('mern')->and($this->sub->fresh()->published['href'])->toBe('/services/web-development/mern');

    $related = collect(SubService::query()->where('slug', 'mean-stack')->firstOrFail()->published['sections'])->firstWhere('type', 'related');
    expect(array_column($related['items'], 'href'))->toContain('/services/web-development/mern');
});

it('moves the page, its cards and breadcrumb to a new parent', function () {
    $mobile = Service::query()->where('slug', 'mobile-app-development')->firstOrFail();
    $before = count($mobile->published['subServices']);

    publishSubServiceWith($this->sub, ['pillar' => 'mobile-app-development'])
        ->assertRedirect(route('services.sub-services.edit', ['service' => 'mobile-app-development', 'subService' => 'mern-stack']));

    $sub = $this->sub->fresh();
    expect($sub->service_id)->toBe($mobile->getKey())
        ->and($sub->published['href'])->toBe('/services/mobile-app-development/mern-stack')
        ->and(collect($sub->published['breadcrumb'])->last())->toEqual(['label' => 'Mobile App Development', 'href' => '/services/mobile-app-development'])
        ->and(Redirect::query()->where('from_path', '/services/web-development/mern-stack')->value('to_path'))->toBe('/services/mobile-app-development/mern-stack')
        ->and(subServiceHrefs('web-development', 'subServices'))->not->toContain('/services/mobile-app-development/mern-stack')
        ->and(subServiceHrefs('web-development', 'subServiceCards', 'draft'))->not->toContain('/services/mobile-app-development/mern-stack')
        ->and(subServiceHrefs('mobile-app-development', 'subServices'))->toHaveCount($before + 1)->toContain('/services/mobile-app-development/mern-stack')
        ->and(subServiceHrefs('mobile-app-development', 'subServiceCards'))->toContain('/services/mobile-app-development/mern-stack');
});

it('refreshes both parents and logs the move', function () {
    publishSubServiceWith($this->sub, ['pillar' => 'mobile-app-development']);

    $tags = [];
    Http::assertSent(function (Request $request) use (&$tags): bool {
        $tags = [...$tags, ...(array) ($request['tags'] ?? [])];

        return true;
    });
    expect($tags)->toContain('service:web-development', 'service:mobile-app-development', 'sub-service:mern-stack', 'redirects');

    $activity = Activity::query()->where('event', 'moved')->sole();
    expect($activity->properties['from'])->toBe('/services/web-development/mern-stack')
        ->and($activity->properties['to'])->toBe('/services/mobile-app-development/mern-stack');
});

it('keeps the parent and layout until the page is published', function () {
    Livewire::test(SubServiceEditor::class, ['service' => $this->sub->service, 'subService' => $this->sub])
        ->set('form.pillar', 'branding')->set('form.layout', 'article')->call('save')->assertHasNoErrors();

    expect($this->sub->fresh()->service->slug)->toBe('web-development')
        ->and($this->sub->fresh()->layout->value)->toBe('sections')
        ->and(Redirect::query()->count())->toBe(0);
});

it('does not move a page whose address stays the same', function () {
    publishSubServiceWith($this->sub, ['name' => 'MERN']);

    expect(Redirect::query()->count())->toBe(0)
        ->and(Activity::query()->where('event', 'moved')->exists())->toBeFalse();
});
