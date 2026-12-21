<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\Service;
use App\Domain\Identity\Enums\Role;
use App\Livewire\Content\ServiceEditor;
use App\Livewire\Content\ServicesList;
use App\Models\User;
use Livewire\Livewire;

/**
 * C4 step 1: the Services list (reference/cms services-list) and the service editor
 * (service-editor-web-design and its four siblings), against the seeded live content (FR-C05).
 */
beforeEach(function () {
    seedLiveSite();
    $this->editor = tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($this->editor);
});

const SERVICE_SLUGS = ['web-design', 'web-development', 'digital-marketing', 'branding', 'mobile-app-development'];

function seededService(string $slug = 'web-design'): Service
{
    return Service::query()->where('slug', $slug)->firstOrFail();
}

describe('services list', function () {
    it('lists the 5 services in menu order, each with its sub-services nested under it', function () {
        $list = Livewire::test(ServicesList::class)
            ->assertSeeInOrder(['Web Design', '/services/web-design', 'Service', 'UX research &amp; site map', '/services/web-design/ux-research-site-map', 'Sub-service', 'Website redesign', 'Web Development', 'PHP Framework', 'Digital Marketing', 'Branding', 'Mobile App Development', 'Native App Development'], false)
            ->assertSee('Showing 1–5 of 5');

        expect(substr_count($list->html(), 'class="child-row"'))->toBe(27)
            ->and(substr_count($list->html(), '<span class="child-mark" aria-hidden="true">↳</span>'))->toBe(27);
    });

    it('links each service to its editor', function () {
        Livewire::test(ServicesList::class)->assertSeeHtml('href="'.route('services.edit', ['service' => 'web-design']).'"');
    });

    it('finds a service by a sub-service title and shows only the matches under it', function () {
        Livewire::test(ServicesList::class)
            ->set('search', 'mern')
            ->assertSee('Web Development')->assertSee('MERN Stack')
            ->assertDontSee('PHP Framework')->assertDontSee('Web Design')
            ->assertSee('Showing 1–1 of 1');
    });

    it('shows every sub-service of a service found by its own title', function () {
        $list = Livewire::test(ServicesList::class)->set('search', 'branding');

        $list->assertSee('Brand Strategy')->assertSee('Rebrand Solutions')->assertSee('Showing 1–1 of 1');
        expect(substr_count($list->html(), 'class="child-row"'))->toBe(4);
    });

    it('filters by status, and Clear brings everything back', function () {
        seededService('branding')->forceFill(['status' => ContentStatus::Draft])->save();

        Livewire::test(ServicesList::class)
            ->set('status', 'draft')
            ->assertSee('Branding')->assertDontSee('Web Design')->assertSee('Showing 1–1 of 1')
            ->set('search', 'zzz')
            ->assertSee('No services match these filters.')->assertSee('Showing 0 of 5')
            ->call('clear')
            ->assertSet('search', '')->assertSet('status', '')->assertSee('Showing 1–5 of 5');
    });

    it('shows the empty state when there are no services', function () {
        Service::query()->each(fn (Service $service) => $service->delete());

        Livewire::test(ServicesList::class)->assertSee('No published items.');
    });

    it('is closed to Lead Managers', function () {
        $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::LeadManager->value)));

        $this->get('/services')->assertForbidden();
        $this->get('/services/web-design')->assertForbidden();
    });
});

describe('service editor', function () {
    it('opens each of the 5 services and saves it back unchanged', function (string $slug) {
        $service = seededService($slug);
        $before = $service->draft;

        Livewire::test(ServiceEditor::class, ['service' => $service])
            ->assertSee('Basics')->assertSee('Sub-service pages')->assertSee('What you get')
            ->assertSee('Pain points')->assertSee('Results points')->assertSee('Handover')->assertSee('FAQs')->assertSee('Related case study')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'Draft saved');

        expect($service->fresh()->draft)->toEqual($before);
    })->with(SERVICE_SLUGS);

    it('lists the sub-service pages under Basics, in menu order, with their status', function () {
        Livewire::test(ServiceEditor::class, ['service' => seededService()])
            ->assertSeeHtml('Sub-service pages <span class="optional">(5)</span>')
            ->assertSee('Detail pages that sit under Web Design. They appear in the Services menu, on the Services page and in this page’s services grid.')
            ->assertSeeInOrder(['UX research &amp; site map', '/services/web-design/ux-research-site-map', 'Published', 'Edit page', 'Wireframes', 'UI &amp; visual design system', 'Landing page design', 'Website redesign'], false);
    });

    it('marks the highlighted phrase with … in the headline, as the reference does, and keeps the whole headline', function () {
        $service = seededService();

        Livewire::test(ServiceEditor::class, ['service' => $service])
            ->assertSet('form.headline', 'Websites people …')
            ->assertSet('form.highlight', 'understand in seconds.')
            ->set('form.highlight', 'get in seconds.')
            ->call('save');

        expect($service->fresh()->draft)->headline->toBe('Websites people get in seconds.')->highlight->toBe('get in seconds.');
    });

    it('holds What you get to 4–6 items, collapsed after 2', function () {
        $editor = Livewire::test(ServiceEditor::class, ['service' => seededService()])
            ->assertSeeInOrder(['What you get', '(4–6)', 'Item 1', 'Item 2', '+ 2 more items'])
            ->assertSee('+ 2 more items');

        $editor->call('addWhatYouGet')->call('addWhatYouGet')->assertSet('form.whatYouGet.5', ['title' => '', 'icon' => null, 'line' => '']);
        $editor->call('addWhatYouGet')->call('save')->assertHasErrors('form.whatYouGet')->assertSee('What you get — keep it to 6 items');

        foreach ([6, 5, 4, 3] as $index) {
            $editor->call('removeItem', 'whatYouGet', $index);
        }
        $editor->call('requestPublish')->assertHasErrors('form.whatYouGet')->assertSee('What you get — add at least 4 items')->assertNotDispatched('open-confirm');
    });

    it('adds, collapses and removes FAQs', function () {
        $service = seededService();
        $editor = Livewire::test(ServiceEditor::class, ['service' => $service])->assertSee('+ 3 more FAQs')->assertSee('Add FAQ');

        $editor->call('addFaq')->set('form.faqs.4.question', 'How long does it take?')->set('form.faqs.4.answer', 'Six to eight weeks.')
            ->call('removeItem', 'faqs', 0)->call('save')->assertHasNoErrors();

        expect($service->fresh()->draft['faqs'])->toHaveCount(4)
            ->and($service->fresh()->draft['faqs'][3])->toEqual(['question' => 'How long does it take?', 'answer' => 'Six to eight weeks.']);
    });

    it('needs every pain point, results point and FAQ answer to publish', function () {
        Livewire::test(ServiceEditor::class, ['service' => seededService()])
            ->set('form.painPoints.2', '')
            ->set('form.resultsPoints.0', '')
            ->set('form.faqs.1.answer', '')
            ->call('save')->assertHasNoErrors()
            ->call('requestPublish')
            ->assertHasErrors(['form.painPoints.2', 'form.resultsPoints.0', 'form.faqs.1.answer'])
            ->assertSee('Pain point 3 — add the pain point')
            ->assertSee('Point 1 — add the point')
            ->assertSee('FAQ 2 answer — add the answer');
    });

    it('offers the 4 offer tiers and the case studies, with "None — section hidden" first', function () {
        $service = seededService();

        Livewire::test(ServiceEditor::class, ['service' => $service])
            ->assertSeeInOrder(['Launch', 'Optimize', 'Grow', 'Evolve'])
            ->assertSee('Launch · Optimize · Grow · Evolve')
            ->assertSeeHtml('<option value="">None — section hidden</option>')
            ->assertSeeHtml('<option value="accounting-firm" selected>')
            ->set('form.relatedCaseStudy', '')
            ->set('form.offer', 'Grow')
            ->call('save');

        expect($service->fresh()->draft)->relatedCaseStudy->toBeNull()->offer->toBe('Grow');
    });

    it('refuses a slug another service uses, or one with capitals or spaces', function () {
        Livewire::test(ServiceEditor::class, ['service' => seededService()])
            ->set('form.slug', 'branding')
            ->call('save')
            ->assertHasErrors('form.slug')->assertSee('Another service already uses this slug.')
            ->set('form.slug', 'Web Design')
            ->call('save')
            ->assertSee('Use lowercase letters, numbers and hyphens only.');
    });

    it('moves the addresses stored in the draft with the slug, and nothing else until it is published', function () {
        $service = seededService();

        Livewire::test(ServiceEditor::class, ['service' => $service])->set('form.slug', 'websites')->call('save')->assertHasNoErrors();

        $draft = $service->fresh()->draft;
        expect($service->fresh()->slug)->toBe('web-design')
            ->and($draft['href'])->toBe('/services/websites')
            ->and(array_column($draft['subServices'], 'href'))->each->toStartWith('/services/websites/')
            ->and(array_column($draft['subServiceCards'], 'href'))->each->toStartWith('/services/websites/')
            ->and($service->fresh()->published['href'])->toBe('/services/web-design');
    });

    it('opens the new address after publishing a new slug', function () {
        Livewire::test(ServiceEditor::class, ['service' => seededService()])
            ->set('form.slug', 'websites')
            ->call('publish')
            ->assertHasNoErrors()
            ->assertRedirect(route('services.edit', ['service' => 'websites']));
    });

    it('names the tab after the service', function () {
        $this->get('/services/branding')->assertOk()->assertSee('<title>Edit Branding · Gigastack Technology CMS</title>', false);
    });
});
