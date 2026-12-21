<?php

use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Identity\Enums\Role;
use App\Livewire\Content\ServicesList;
use App\Livewire\Content\SubServiceEditor;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * C4 step 2: the sub-service editor (reference/cms service-editor-{sub-service}, the 27 sub-service screens),
 * against the seeded live content (FR-C05).
 */
beforeEach(function () {
    seedLiveSite();
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::ContentEditor->value)));
});

/** The 27 seeded sub-services: the "Full-width sections" pages, then the "+ enquiry form" pages. */
const SECTIONS_PAGES = ['php-framework', 'mean-stack', 'mern-stack', 'wordpress', 'e-commerce', 'cms', 'ux-research-site-map', 'wireframes-prototyping', 'ui-visual-design-system', 'landing-page-design', 'website-redesign', 'native-app-development', 'react-native-app-development', 'flutter-app-development', 'hybrid-app-development', 'swift-app-development', 'kotlin-app-development', 'java-app-development'];
const FORM_PAGES = ['seo-ai-optimization', 'ppc-management', 'social-media-marketing', 'content-marketing', 'email-marketing', 'brand-strategy', 'brand-identity', 'custom-logo-design', 'rebrand-solutions'];

function seededSubService(string $slug): SubService
{
    return SubService::query()->where('slug', $slug)->firstOrFail();
}

function subServiceEditor(string $slug): Testable
{
    $subService = seededSubService($slug);

    return Livewire::test(SubServiceEditor::class, ['service' => $subService->service, 'subService' => $subService]);
}

it('opens each of the 27 sub-services and saves it back unchanged', function (string $slug) {
    $subService = seededSubService($slug);
    $before = $subService->draft;

    subServiceEditor($slug)
        ->assertSee('Basics')->assertSee('Hero')->assertSee('FAQs')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('toast', message: 'Draft saved');

    expect($subService->fresh()->draft)->toEqual($before);
})->with([...SECTIONS_PAGES, ...FORM_PAGES]);

it('shows the "Full-width sections" cards in the reference order', function () {
    subServiceEditor('mern-stack')
        ->assertSeeInOrder(['Basics', 'Hero', 'What we build', '(3–9)', 'Requirement band', 'Technology', '(4–16)', 'Shown as letter tiles — no third-party logos.', 'How we work', '(6 steps)', 'What every MERN build includes', '(4–8)', 'Standards', '(4)', 'Engagement models', '(3)', 'Selected work', 'FAQs', 'Closing call to action', 'Featured image', 'SEO'])
        ->assertDontSee('Business outcomes')->assertDontSee('Enquiry form')
        ->assertSee('+ 3 more items')->assertSee('+ 8 more items')->assertSee('+ 5 more items')->assertSee('+ 3 more FAQs');
});

it('shows the "+ enquiry form" cards in the reference order', function () {
    subServiceEditor('brand-identity')
        ->assertSeeInOrder(['Basics', 'Hero', 'What’s included', '(3–9)', 'Business outcomes', '(4)', 'Our approach', '(4 steps)', 'Offer', 'Deliverables', '(8)', 'Shown as letter tiles — no third-party logos.', 'FAQs', 'Enquiry form', 'The site’s own contact form — leads land in the Lead inbox like any other enquiry.', 'Featured image', 'SEO'])
        ->assertDontSee('Requirement band')->assertDontSee('Selected work')->assertDontSee('Closing call to action')
        ->assertSee('+ 3 more items')->assertSee('+ 4 more items')->assertSee('+ 2 more FAQs');

    subServiceEditor('content-marketing')->assertSee('Tools')->assertDontSee('Deliverables');
});

it('heads the features card with its "What every …" heading, or its eyebrow', function () {
    subServiceEditor('cms')->assertSee('What every CMS we build includes');
    subServiceEditor('php-framework')->assertSee('What every build includes')->assertDontSee('The core of a well-built PHP application</h2>', false);
});

it('shows the hero headline around the highlighted phrase', function () {
    subServiceEditor('brand-identity')
        ->assertSet('form.hero.headline', 'A visual identity that …')
        ->assertSet('form.hero.highlight', 'looks like you')
        ->assertSet('form.hero.after', 'everywhere.')
        ->assertSet('form.hero.buttons.0.label', 'Plan my brand identity')
        ->assertSet('form.hero.notes.1', 'All files and rights are yours');

    $subService = seededSubService('mern-stack');
    subServiceEditor('mern-stack')
        ->assertSet('form.hero.headline', 'Fast, interactive web apps …')->assertSet('form.hero.after', '')
        ->set('form.hero.after', 'today.')->call('save');

    expect($subService->fresh()->draft['hero']['headline'])->toBe('Fast, interactive web apps built with React. today.');
});

it('picks item icons from the shared vocabulary and stores a blank icon as none', function () {
    $subService = seededSubService('brand-identity');

    subServiceEditor('brand-identity')
        ->assertSet('form.sections.capabilities.items.0.icon', 'pentool')
        ->assertSeeHtml('<option value="pentool" selected>Pen tool</option>')
        ->assertSeeHtml('<option value="users2">People</option>')
        ->set('form.sections.capabilities.items.0.icon', 'rocket')
        ->set('form.sections.capabilities.items.1.icon', '')
        ->call('save');

    $items = $subService->fresh()->draft['sections'][0]['items'];
    expect($items[0]['icon'])->toBe('rocket')->and($items[1]['icon'])->toBeNull();
});

it('links the Digital Marketing pages to an offer and lets the Branding pages write their own card', function () {
    subServiceEditor('content-marketing')
        ->assertSee('Linked offer')->assertSee('Card details come from Offers, so every page shows the same terms.')
        ->assertDontSee('Offer tag');

    subServiceEditor('brand-identity')
        ->assertDontSee('Linked offer')
        ->assertSet('form.sections.offer.card.tag', 'Identity')
        ->assertSee('Offer heading')->assertSee('Best for');
});

it('keeps the closing call to action on the site’s button unless the page sets its own', function () {
    $subService = seededSubService('mern-stack');
    subServiceEditor('mern-stack')
        ->assertSet('form.ctaBand.heading', 'Planning a MERN Stack project?')
        ->assertSet('form.ctaBand.highlight', 'Let’s scope it.')
        ->assertSeeHtml('placeholder="Discuss a Project"')
        ->set('form.ctaBand.buttonLabel', 'Start a MERN project')
        ->call('save');

    expect($subService->fresh()->draft['ctaBand'])
        ->heading->toBe('Planning a MERN Stack project? Let’s scope it.')
        ->buttonLabel->toBe('Start a MERN project');
});

describe('selected work', function () {
    it('hides the section with None', function () {
        $subService = seededSubService('mern-stack');

        subServiceEditor('mern-stack')
            ->assertSet('form.work', 'logistics-saas')
            ->set('form.work', '')
            ->assertSee('No matching case study yet — the section is hidden on the live page.')
            ->call('save');

        expect(array_column($subService->fresh()->draft['sections'], 'type'))->not->toContain('work');
    });

    it('adds the section before the FAQs with the card other pages show for that case study', function () {
        $subService = seededSubService('flutter-app-development');
        $card = collect(seededSubService('cms')->draft['sections'])->firstWhere('type', 'work')['caseStudy'];

        subServiceEditor('flutter-app-development')
            ->assertSet('form.work', '')
            ->assertSee('None — section hidden')
            ->set('form.work', 'accounting-firm')
            ->call('save')->assertHasNoErrors();

        $sections = $subService->fresh()->draft['sections'];
        $types = array_column($sections, 'type');
        expect(array_search('work', $types, true))->toBe(array_search('faq', $types, true) - 1)
            ->and(collect($sections)->firstWhere('type', 'work'))
            ->eyebrow->toBe('Selected work')->heading->toBe('Proof, not promises')->caseStudy->toEqual($card);
    });

    it('swaps the case study a page shows', function () {
        $subService = seededSubService('mern-stack');

        subServiceEditor('mern-stack')->set('form.work', 'd2c-skincare')->call('save');

        expect(collect($subService->fresh()->draft['sections'])->firstWhere('type', 'work')['caseStudy']['slug'])->toBe('d2c-skincare');
    });
});

describe('repeaters', function () {
    it('adds items up to each card’s maximum', function () {
        $editor = subServiceEditor('mern-stack');

        foreach ([7, 8, 9] as $count) {
            $editor->call('addItem', 'capabilities')->assertCount('form.sections.capabilities.items', $count);
        }
        $editor->call('addItem', 'capabilities')->call('save')->assertHasErrors('form.sections.capabilities.items');
    });

    it('needs the reference counts to publish', function () {
        $editor = subServiceEditor('brand-identity');

        foreach ([5, 4, 3] as $index) {
            $editor->call('removeItem', 'sections.capabilities.items', $index);
        }
        $editor->call('removeItem', 'sections.process.steps', 3)
            ->call('requestPublish')
            ->assertHasNoErrors('form.sections.capabilities.items')
            ->assertHasErrors('form.sections.process.steps')
            ->assertNotDispatched('open-confirm');

        subServiceEditor('mern-stack')->call('removeItem', 'sections.technology.items', 0)
            ->set('form.sections.faq.items.0.answer', '')
            ->call('requestPublish')->assertHasErrors('form.sections.faq.items.0.answer');
    });

    it('reorders What we build and keeps every item field', function () {
        $subService = seededSubService('mern-stack');
        $items = collect($subService->draft['sections'])->firstWhere('type', 'capabilities')['items'];

        subServiceEditor('mern-stack')->call('reorder', 'sections.capabilities.items', 0, 2)->call('save');

        expect(collect($subService->fresh()->draft['sections'])->firstWhere('type', 'capabilities')['items'])
            ->toEqual([$items[1], $items[2], $items[0], ...array_slice($items, 3)]);
    });

    it('keeps each engagement model’s icon and button when its text changes', function () {
        $subService = seededSubService('mern-stack');

        subServiceEditor('mern-stack')->set('form.sections.engagement.items.0.title', 'Fixed scope')->call('save');

        expect(collect($subService->fresh()->draft['sections'])->firstWhere('type', 'engagement')['items'][0])
            ->title->toBe('Fixed scope')->icon->toBe('clip')->buttonLabel->toBe('Discuss this model');
    });
});

describe('basics', function () {
    it('refuses a slug another page under the same service uses', function () {
        subServiceEditor('mern-stack')->set('form.slug', 'mean-stack')->call('save')
            ->assertHasErrors('form.slug')->assertSee('Another page under this service already uses this slug.');

        subServiceEditor('mern-stack')->set('form.slug', 'cms')->call('save')->assertHasErrors('form.slug');
        subServiceEditor('mern-stack')->set('form.slug', 'brand-identity')->call('save')->assertHasNoErrors();
    });

    it('moves the stored address and breadcrumb with the slug and parent', function () {
        $subService = seededSubService('mern-stack');

        subServiceEditor('mern-stack')->set('form.slug', 'mern')->set('form.pillar', 'mobile-app-development')->call('save')->assertHasNoErrors();

        $draft = $subService->fresh()->draft;
        expect($draft['href'])->toBe('/services/mobile-app-development/mern')
            ->and($draft['pillar'])->toBe('mobile-app-development')
            ->and(end($draft['breadcrumb']))->toEqual(['label' => 'Mobile App Development', 'href' => '/services/mobile-app-development'])
            ->and($subService->fresh()->service->slug)->toBe('web-development');
    });

    it('names the editor tab after the page', function () {
        $subService = seededSubService('mern-stack');

        $this->get(route('services.sub-services.edit', ['service' => 'web-development', 'subService' => 'mern-stack']))
            ->assertOk()->assertSee('<title>Edit MERN Stack · Gigastack Technology CMS</title>', false);

        $this->get('/services/web-design/mern-stack')->assertNotFound();
        expect($subService->exists)->toBeTrue();
    });

    it('is reached from the Services list', function () {
        Livewire::test(ServicesList::class)->assertSeeHtml('href="'.route('services.sub-services.edit', ['service' => 'web-development', 'subService' => 'mern-stack']).'"');
    });

    it('is closed to Lead Managers', function () {
        $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::LeadManager->value)));

        $this->get('/services/web-development/mern-stack')->assertForbidden();
    });
});

it('counts every seeded sub-service', function () {
    expect(SubService::query()->count())->toBe(count(SECTIONS_PAGES) + count(FORM_PAGES))
        ->and(Service::query()->count())->toBe(5);
});
