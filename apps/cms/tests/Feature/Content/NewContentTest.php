<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Enums\SubServiceLayout;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Identity\Enums\Role;
use App\Livewire\Content\ArticleEditor;
use App\Livewire\Content\CaseStudiesList;
use App\Livewire\Content\CaseStudyEditor;
use App\Livewire\Content\InsightsList;
use App\Livewire\Content\ServiceEditor;
use App\Livewire\Content\ServicesList;
use App\Livewire\Content\SubServiceEditor;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/**
 * C4 step 5: new-item flows (reference/cms case-study-new, article-new, service-new and the sub-service
 * editor for a new page). New items save as Draft until published; the first save creates the item and
 * moves the editor to its own address (FR-C10).
 */
beforeEach(function () {
    config(['cms.website_url' => 'https://web.test', 'cms.revalidate_secret' => 'shh']);
    Http::fake(['web.test/api/revalidate' => Http::response(['revalidated' => [], 'now' => now()->toIso8601String()])]);
    seedLiveSite();
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::ContentEditor->value)));
});

describe('new case study', function () {
    it('is offered from the list', function () {
        Livewire::test(CaseStudiesList::class)
            ->assertSee('Add new case study')
            ->assertSeeHtml('href="'.route('case-studies.create').'"');
    });

    it('opens empty, as a draft that is not saved yet', function () {
        $this->get('/case-studies/new')->assertOk()
            ->assertSee('<title>New case study · Gigastack Technology CMS</title>', false)
            ->assertSee('New case studies save as Draft until you publish them.')
            ->assertSee('Publish unlocks once the required fields are filled and every result is verified by the client.')
            ->assertSee('Not saved yet')
            ->assertSee('Created from the title. Used in /case-studies/…')
            ->assertSee('No image yet')
            ->assertSeeHtml('id="publish" wire:click="requestPublish" wire:ignore.self disabled aria-disabled="true"')
            ->assertDontSee('Preview');

        Livewire::test(CaseStudyEditor::class)
            ->assertSet('form.title', '')
            ->assertSet('form.sample', true)
            ->assertSet('form.results', [['value' => '', 'label' => '', 'verified' => false, 'source' => 'client']]);
    });

    it('creates the draft on the first save and moves to its address', function () {
        Livewire::test(CaseStudyEditor::class)
            ->set('form.title', 'A faster booking site for a Kolkata clinic')
            ->set('form.slug', 'faster-booking-site-clinic')
            ->set('form.industry', 'Healthcare')
            ->set('form.servicesUsed', 'Web Design')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('case-studies.edit', ['caseStudy' => 'faster-booking-site-clinic']));

        $caseStudy = CaseStudy::query()->where('slug', 'faster-booking-site-clinic')->firstOrFail();
        expect($caseStudy)
            ->status->toBe(ContentStatus::Draft)
            ->title->toBe('A faster booking site for a Kolkata clinic')
            ->is_sample->toBeTrue()
            ->published->toBeNull()
            ->and($caseStudy->draft)->toMatchArray([
                'name' => 'A faster booking site for a Kolkata clinic',
                'slug' => 'faster-booking-site-clinic',
                'href' => '/case-studies/faster-booking-site-clinic',
                'industry' => 'Healthcare',
                'services' => [['name' => 'Web Design', 'slug' => 'web-design', 'href' => '/services/web-design']],
            ])
            ->and($caseStudy->draft['labels'])->toBe(seededCaseStudyLabels())
            ->and(session('toast'))->toBe(['message' => 'Draft saved'])
            ->and(Activity::query()->where('event', 'created')->where('subject_id', $caseStudy->id)->exists())->toBeTrue();
    });

    it('refuses a slug in use, or "new"', function (string $slug) {
        Livewire::test(CaseStudyEditor::class)->set('form.title', 'Another one')->set('form.slug', $slug)->call('save')
            ->assertHasErrors('form.slug')->assertNoRedirect();

        expect(CaseStudy::query()->count())->toBe(3);
    })->with(['accounting-firm', 'new']);

    it('needs a title and a slug to save', function () {
        Livewire::test(CaseStudyEditor::class)->call('save')
            ->assertHasErrors(['form.title', 'form.slug'])->assertSee('Check 2 fields before saving.');
    });

    it('cannot publish while incomplete', function () {
        Livewire::test(CaseStudyEditor::class)
            ->set('form.title', 'A faster booking site')->set('form.slug', 'faster-booking-site')
            ->call('publish')
            ->assertHasErrors(['form.industry', 'form.context', 'form.results.0.value', 'form.results.0.verified'])
            ->assertNoRedirect();

        expect(CaseStudy::query()->where('slug', 'faster-booking-site')->exists())->toBeFalse();
    });

    it('is closed to Lead Managers', function () {
        $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::LeadManager->value)));

        $this->get('/case-studies/new')->assertForbidden();
    });
});

describe('new article', function () {
    it('is offered from the list', function () {
        Livewire::test(InsightsList::class)
            ->assertSee('Add new article')
            ->assertSeeHtml('href="'.route('insights.create').'"');
    });

    it('opens empty with one paragraph and no topic chosen', function () {
        $this->get('/insights/new')->assertOk()
            ->assertSee('<title>New article · Gigastack Technology CMS</title>', false)
            ->assertSee('New articles save as Draft until you publish them.')
            ->assertSee('Created from the title. Used in /insights/…')
            ->assertSee('Choose a topic')
            ->assertSee('Open with the problem your reader has.')
            ->assertDontSee('Preview');

        Livewire::test(ArticleEditor::class)
            ->assertSet('form.title', '')
            ->assertSet('form.topic', '')
            ->assertSet('form.blocks', [['type' => 'paragraph', 'text' => '']]);
    });

    it('creates the draft with its read time and moves to its address', function () {
        Livewire::test(ArticleEditor::class)
            ->set('form.title', 'Five signs your website is costing you leads')
            ->set('form.slug', 'five-signs-website-costing-leads')
            ->set('form.topic', 'marketing')
            ->set('form.blocks.0.text', str_repeat('word ', 250))
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('insights.edit', ['insight' => 'five-signs-website-costing-leads']));

        $insight = Insight::query()->where('slug', 'five-signs-website-costing-leads')->firstOrFail();
        expect($insight)
            ->status->toBe(ContentStatus::Draft)
            ->published->toBeNull()
            ->and($insight->draft)->toMatchArray([
                'title' => 'Five signs your website is costing you leads',
                'href' => '/insights/five-signs-website-costing-leads',
                'readTimeMinutes' => 2,
                'relatedService' => null,
            ]);
    });

    it('refuses a slug in use, or "new"', function (string $slug) {
        Livewire::test(ArticleEditor::class)->set('form.title', 'Another one')->set('form.slug', $slug)->call('save')
            ->assertHasErrors('form.slug')->assertNoRedirect();

        expect(Insight::query()->count())->toBe(3);
    })->with(['mobile-performance', 'new']);

    it('cannot publish while incomplete', function () {
        Livewire::test(ArticleEditor::class)
            ->set('form.title', 'Five signs')->set('form.slug', 'five-signs')
            ->call('publish')
            ->assertHasErrors(['form.topic', 'form.blocks.0.text'])
            ->assertNoRedirect();

        expect(Insight::query()->where('slug', 'five-signs')->exists())->toBeFalse();
    });
});

describe('new service', function () {
    it('is offered from the list', function () {
        Livewire::test(ServicesList::class)
            ->assertSee('Add new service')
            ->assertSeeHtml('href="'.route('services.create').'"');
    });

    it('opens empty, without the sub-service pages', function () {
        $this->get('/services/new')->assertOk()
            ->assertSee('<title>New service · Gigastack Technology CMS</title>', false)
            ->assertSee('New services save as Draft until you publish them.')
            ->assertSee('Created from the name. Used in /services/…')
            ->assertSee('Choose an offer')
            ->assertDontSee('Sub-service pages')
            ->assertDontSee('Preview');

        Livewire::test(ServiceEditor::class)
            ->assertSet('form.name', '')
            ->assertSet('form.whatYouGet', [['title' => '', 'icon' => null, 'line' => '']])
            ->assertSet('form.faqs', [['question' => '', 'answer' => '']]);
    });

    it('creates the draft last in the menu and moves to its address', function () {
        Livewire::test(ServiceEditor::class)
            ->set('form.name', 'Brand Identity')
            ->set('form.slug', 'brand-identity')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('services.edit', ['service' => 'brand-identity']));

        $service = Service::query()->where('slug', 'brand-identity')->firstOrFail();
        expect($service)
            ->status->toBe(ContentStatus::Draft)
            ->title->toBe('Brand Identity')
            ->published->toBeNull()
            ->position->toBe((int) Service::query()->whereKeyNot($service->id)->max('position') + 1)
            ->and($service->draft['href'])->toBe('/services/brand-identity')
            ->and($service->draft['eyebrow'])->toBe('Service · Brand Identity')
            ->and($service->draft)->not->toHaveKey('work')
            ->and($service->draft['sectionHeads']['services']['eyebrow'])->toBeNull();
    });

    it('refuses a slug in use, or "new"', function (string $slug) {
        Livewire::test(ServiceEditor::class)->set('form.name', 'Another one')->set('form.slug', $slug)->call('save')
            ->assertHasErrors('form.slug')->assertNoRedirect();

        expect(Service::query()->count())->toBe(5);
    })->with(['branding', 'new']);

    it('cannot publish while incomplete', function () {
        Livewire::test(ServiceEditor::class)
            ->set('form.name', 'Brand Identity')->set('form.slug', 'brand-identity')
            ->call('publish')
            ->assertHasErrors(['form.headline', 'form.lead', 'form.offer', 'form.whatYouGet'])
            ->assertNoRedirect();

        expect(Service::query()->where('slug', 'brand-identity')->exists())->toBeFalse();
    });
});

describe('new sub-service page', function () {
    it('is offered from its service', function () {
        Livewire::test(ServiceEditor::class, ['service' => Service::query()->where('slug', 'branding')->firstOrFail()])
            ->assertSee('Create page')
            ->assertSeeHtml('href="'.route('services.sub-services.create', ['service' => 'branding']).'"');
    });

    it('opens under its service with the empty sections of the first layout', function () {
        $this->get('/services/branding/new')->assertOk()
            ->assertSee('<title>New sub-service page · Gigastack Technology CMS</title>', false)
            ->assertSee('New sub-service pages save as Draft until you publish them.')
            ->assertSee('Created from the name. Used in /services/<parent>/…')
            ->assertSee('Same layouts as the live sub-pages')
            ->assertDontSee('Preview');

        $editor = Livewire::test(SubServiceEditor::class, ['service' => Service::query()->where('slug', 'branding')->firstOrFail()])
            ->assertSet('form.name', '')
            ->assertSet('form.pillar', 'branding')
            ->assertSet('form.layout', 'sections')
            ->assertSet('form.work', '')
            ->assertSet('form.hero.eyebrow', '');

        expect(array_keys($editor->get('form.sections')))->not->toContain('work', 'enquiry')
            ->and(array_keys($editor->get('form.sections')))->toContain('capabilities', 'faq')
            ->and($editor->get('form.breadcrumb'))->toContain(['label' => 'Branding', 'href' => '/services/branding']);
    });

    it('swaps in the other layout’s sections and keeps what was typed', function () {
        $editor = Livewire::test(SubServiceEditor::class, ['service' => Service::query()->where('slug', 'branding')->firstOrFail()])
            ->set('form.name', 'Packaging Design')
            ->set('form.hero.headline', 'Packaging that sells')
            ->set('form.layout', 'sections-form')
            ->assertSet('form.name', 'Packaging Design')
            ->assertSet('form.hero.headline', 'Packaging that sells')
            ->assertSet('form.layout', 'sections-form');

        expect(array_keys($editor->get('form.sections')))->toContain('outcomes', 'offer', 'enquiry');
    });

    it('creates the draft last under its service and moves to its address', function () {
        $branding = Service::query()->where('slug', 'branding')->firstOrFail();

        Livewire::test(SubServiceEditor::class, ['service' => $branding])
            ->set('form.name', 'Packaging Design')
            ->set('form.slug', 'packaging-design')
            ->set('form.layout', 'sections-form')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('services.sub-services.edit', ['service' => 'branding', 'subService' => 'packaging-design']));

        $page = SubService::query()->where('slug', 'packaging-design')->firstOrFail();
        expect($page)
            ->status->toBe(ContentStatus::Draft)
            ->title->toBe('Packaging Design')
            ->service_id->toBe($branding->id)
            ->layout->toBe(SubServiceLayout::SectionsForm)
            ->published->toBeNull()
            ->position->toBe((int) SubService::query()->where('service_id', $branding->id)->whereKeyNot($page->id)->max('position') + 1)
            ->and($page->draft)->toMatchArray(['href' => '/services/branding/packaging-design', 'pillar' => 'branding', 'layout' => 'sections-form']);

        $this->get(route('services.sub-services.edit', ['service' => 'branding', 'subService' => 'packaging-design']))->assertOk();
    });

    it('refuses a slug in use under the service, or "new"', function (string $slug) {
        Livewire::test(SubServiceEditor::class, ['service' => Service::query()->where('slug', 'branding')->firstOrFail()])
            ->set('form.name', 'Another one')->set('form.slug', $slug)->call('save')
            ->assertHasErrors('form.slug')->assertNoRedirect();

        expect(SubService::query()->count())->toBe(27);
    })->with(['brand-identity', 'new']);

    it('cannot publish while incomplete', function () {
        Livewire::test(SubServiceEditor::class, ['service' => Service::query()->where('slug', 'branding')->firstOrFail()])
            ->set('form.name', 'Packaging Design')->set('form.slug', 'packaging-design')
            ->call('publish')
            ->assertHasErrors(['form.hero.headline', 'form.hero.lead', 'form.sections.capabilities.items'])
            ->assertNoRedirect();

        expect(SubService::query()->where('slug', 'packaging-design')->exists())->toBeFalse();
    });
});

/**
 * @return array<string, string>
 */
function seededCaseStudyLabels(): array
{
    return CaseStudy::query()->where('slug', 'accounting-firm')->firstOrFail()->draft['labels'];
}
