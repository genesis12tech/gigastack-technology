<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Identity\Enums\Role;
use App\Livewire\Content\CaseStudiesList;
use App\Livewire\Content\CaseStudyEditor;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * C4 step 3: the Case Studies list and the case study editor (reference/cms case-studies-list,
 * case-study-editor-accounting and case-study-editor-validation-error), against the seeded live content.
 * Unverified results cannot be published (FR-C06).
 */
beforeEach(function () {
    config(['cms.website_url' => 'https://web.test', 'cms.revalidate_secret' => 'shh']);
    Http::fake(['web.test/api/revalidate' => Http::response(['revalidated' => [], 'now' => now()->toIso8601String()])]);
    seedLiveSite();
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::ContentEditor->value)));
});

function seededCaseStudy(string $slug = 'accounting-firm'): CaseStudy
{
    return CaseStudy::query()->where('slug', $slug)->firstOrFail();
}

function caseStudyEditor(string $slug = 'accounting-firm'): Testable
{
    return Livewire::test(CaseStudyEditor::class, ['caseStudy' => seededCaseStudy($slug)]);
}

describe('case studies list', function () {
    it('lists the three sample case studies', function () {
        Livewire::test(CaseStudiesList::class)
            ->assertSee('Sample case studies until approved work is supplied.')
            ->assertSeeInOrder(['A clearer website for a 40-person accounting firm', 'Case study · Sample', 'Published', 'A launch site and demo funnel for a logistics SaaS', 'Fewer drop-offs at checkout for a D2C skincare brand'])
            ->assertSee('Showing 1–3 of 3')
            ->assertSeeHtml('href="'.route('case-studies.edit', ['caseStudy' => 'accounting-firm']).'"');
    });

    it('searches and filters, then clears', function () {
        seededCaseStudy('d2c-skincare')->forceFill(['status' => ContentStatus::Draft])->save();

        Livewire::test(CaseStudiesList::class)
            ->set('search', 'saas')->assertSee('logistics SaaS')->assertDontSee('accounting firm')->assertSee('Showing 1–1 of 1')
            ->set('search', '')->set('status', 'draft')->assertSee('D2C skincare')->assertDontSee('logistics SaaS')
            ->set('search', 'zzz')->assertSee('No case studies match these filters.')->assertSee('Showing 0 of 3')
            ->call('clear')->assertSee('Showing 1–3 of 3');
    });

    it('is closed to Lead Managers', function () {
        $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::LeadManager->value)));

        $this->get('/case-studies')->assertForbidden();
        $this->get('/case-studies/accounting-firm')->assertForbidden();
    });
});

describe('case study editor', function () {
    it('opens each case study and saves it back unchanged', function (string $slug) {
        $caseStudy = seededCaseStudy($slug);
        $before = $caseStudy->draft;

        caseStudyEditor($slug)
            ->assertSee('Basics')->assertSee('Story')->assertSee('Results')->assertSee('Gallery')
            ->call('save')->assertHasNoErrors()->assertDispatched('toast', message: 'Draft saved');

        expect($caseStudy->fresh()->draft)->toEqual($before);
    })->with(['accounting-firm', 'logistics-saas', 'd2c-skincare']);

    it('shows the reference fields', function () {
        caseStudyEditor()
            ->assertSet('form.servicesUsed', 'Web Design, Web Development')
            ->assertSet('form.sample', true)
            ->assertSee('Show “Sample case study” tag')
            ->assertSeeInOrder(['Result 1', 'Value', 'Label', 'Verified by client', 'Result 2', 'Result 3', 'Add result'])
            ->assertSeeInOrder(['Gallery', '(2)'])
            ->assertSeeHtml('aria-label="Replace gallery image 2"');
    });

    it('turns the sample tag off', function () {
        $caseStudy = seededCaseStudy();

        caseStudyEditor()->set('form.sample', false)->call('save');

        expect($caseStudy->fresh())->is_sample->toBeFalse()->and($caseStudy->fresh()->draft['sample'])->toBeFalse();
        Livewire::test(CaseStudiesList::class)->assertSee('Case study</td>', false);
    });

    it('matches "Services used" to the services, ignoring case', function () {
        $caseStudy = seededCaseStudy();

        caseStudyEditor()->set('form.servicesUsed', 'branding,  digital marketing')->call('save')->assertHasNoErrors();

        expect($caseStudy->fresh()->draft['services'])->toEqual([
            ['name' => 'Branding', 'slug' => 'branding', 'href' => '/services/branding'],
            ['name' => 'Digital Marketing', 'slug' => 'digital-marketing', 'href' => '/services/digital-marketing'],
        ]);
    });

    it('refuses a service name it does not know', function () {
        caseStudyEditor()->set('form.servicesUsed', 'Web Design, Web Hosting')->call('save')
            ->assertHasErrors('form.servicesUsed')
            ->assertSee('No service called “Web Hosting”.')
            ->assertSee('Services used — no service called “Web Hosting”');
    });

    it('refuses a slug another case study uses', function () {
        caseStudyEditor()->set('form.slug', 'd2c-skincare')->call('save')
            ->assertHasErrors('form.slug')->assertSee('Another case study already uses this slug.');
    });

    it('adds and removes results', function () {
        $caseStudy = seededCaseStudy();

        caseStudyEditor()->call('addResult')
            ->assertSet('form.results.3', ['value' => '', 'label' => '', 'verified' => false, 'source' => 'client'])
            ->set('form.results.3.value', '+40%')->set('form.results.3.label', 'returning visitors')
            ->call('removeItem', 'results', 0)
            ->call('save')->assertHasNoErrors();

        $results = $caseStudy->fresh()->draft['results'];
        expect($results)->toHaveCount(3)
            ->and($results[2])->toEqual(['value' => '+40%', 'label' => 'returning visitors', 'verified' => false, 'source' => 'client']);
    });
});

describe('verification rule', function () {
    it('saves an unverified result as a draft', function () {
        $caseStudy = seededCaseStudy();

        caseStudyEditor()->set('form.results.2.verified', false)->call('save')->assertHasNoErrors();

        expect($caseStudy->fresh()->draft['results'][2]['verified'])->toBeFalse();
    });

    it('blocks publishing with the reference message while any result is unverified', function () {
        caseStudyEditor()
            ->set('form.results.2.verified', false)
            ->call('requestPublish')
            ->assertHasErrors('form.results.2.verified')
            ->assertNotDispatched('open-confirm')
            ->assertSee('Unverified results cannot be published.')
            ->assertSeeHtml('href="#f-results-2-verified"')
            ->assertSee('Result 3 — tick “Verified by client” or remove it')
            ->assertSee('Unverified results cannot publish.')
            ->assertDontSee('before saving.');
    });

    it('lists every unverified result', function () {
        caseStudyEditor()
            ->set('form.results.0.verified', false)->set('form.results.2.verified', false)
            ->call('requestPublish')
            ->assertSee('Unverified results cannot be published.')
            ->assertSee('Result 1 — tick “Verified by client” or remove it')
            ->assertSee('Result 3 — tick “Verified by client” or remove it');
    });

    it('never publishes an unverified result, even when asked directly', function () {
        $caseStudy = seededCaseStudy();
        $published = $caseStudy->published;

        caseStudyEditor()->set('form.results.1.verified', false)->call('publish')->assertHasErrors('form.results.1.verified');

        expect($caseStudy->fresh()->published)->toEqual($published);
    });

    it('publishes once every result is ticked, or the unverified one is removed', function () {
        $caseStudy = seededCaseStudy();

        caseStudyEditor()
            ->set('form.results.2.verified', false)->call('requestPublish')->assertHasErrors()
            ->call('removeItem', 'results', 2)
            ->call('requestPublish')->assertHasNoErrors()->assertDispatched('open-confirm', name: 'publish')
            ->call('publish')->assertHasNoErrors();

        expect($caseStudy->fresh()->published['results'])->toHaveCount(2);
    });

    it('names other publish problems with the usual summary', function () {
        caseStudyEditor()->set('form.industry', '')->set('form.results.2.verified', false)->call('requestPublish')
            ->assertSee('Check 2 fields before saving.')->assertSee('Industry — add the industry');
    });
});

it('names the editor tab after the case study', function () {
    $this->get(route('case-studies.edit', ['caseStudy' => 'accounting-firm']))
        ->assertOk()->assertSee('<title>Edit A clearer website for a 40-person accounting firm · Gigastack Technology CMS</title>', false);
});
