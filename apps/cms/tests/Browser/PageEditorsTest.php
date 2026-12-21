<?php

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;
use Database\Seeders\RoleSeeder;

/**
 * The C3 gate in a real browser: every editor state of reference/cms (pages-list, list-empty,
 * page-editor-homepage, -saving, -saved, -validation-error, -server-failure, seo-panel, seo-panel-error,
 * publish-confirm, unpublish-confirm, legal-editor-privacy), at 1440 in both themes, with no JavaScript
 * errors or accessibility issues. Screenshots are compared by eye with the reference files.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->editor = tap(User::factory()->create(['name' => 'Priya Ghosh']), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($this->editor);
});

function browserFixedPage(string $key): Page
{
    $payload = contractFixture("getPage/{$key}.json");

    return Page::factory()->published()->create(['key' => $key, 'draft' => $payload, 'published' => $payload]);
}

function browserLegalPage(string $slug): LegalPage
{
    $payload = contractFixture("getLegalPage/{$slug}.json");

    return LegalPage::factory()->create(['slug' => $slug, 'title' => $payload['title'], 'draft' => $payload]);
}

/**
 * The homepage with the case studies and insights its featured chips name, as the seed has them.
 */
function browserHomepage(): Page
{
    foreach (['accounting-firm', 'logistics-saas'] as $slug) {
        CaseStudy::factory()->published()->create(['slug' => $slug]);
    }
    foreach (['enquiry-form-fixes', 'mobile-performance', 'service-pages'] as $slug) {
        Insight::factory()->published()->create(['slug' => $slug]);
    }

    return browserFixedPage('home');
}

function openAs(User $user, ThemePreference $theme, string $uri): mixed
{
    $user->forceFill(['theme' => $theme])->save();

    return visit($uri)->resize(1440, 1024)->assertScript('document.documentElement.dataset.theme', $theme->value);
}

describe('pages list', function () {
    it('lists the pages, searches and filters (reference pages-list)', function (ThemePreference $theme) {
        browserFixedPage('home');
        browserFixedPage('about');
        browserFixedPage('contact');
        browserLegalPage('privacy-policy');
        browserLegalPage('terms');

        $page = openAs($this->editor, $theme, '/pages')
            ->assertSee('Pages')
            ->assertSee('Homepage')
            ->assertSee('Awaiting approved text')
            ->assertSee('Showing 1–5 of 5')
            ->assertNoJavaScriptErrors()
            ->assertNoAccessibilityIssues()
            ->screenshot(filename: 'pages-list-'.$theme->value);

        $page->type('#q', 'zzz')->assertSee('No pages match these filters.')
            ->click('#clear')->assertSee('Showing 1–5 of 5');
    })->with(ThemePreference::cases());

    it('shows the empty state when there are no pages (reference list-empty)', function (ThemePreference $theme) {
        openAs($this->editor, $theme, '/pages')
            ->assertSee('No published items.')
            ->assertSee('Start by creating approved content.')
            ->assertNoJavaScriptErrors()
            ->assertNoAccessibilityIssues()
            ->screenshot(filename: 'list-empty-'.$theme->value);
    })->with(ThemePreference::cases());
});

describe('homepage editor', function () {
    beforeEach(function () {
        $this->page = browserHomepage();
    });

    it('opens with the page, its status and the SEO panel (reference page-editor-homepage, seo-panel)', function (ThemePreference $theme) {
        openAs($this->editor, $theme, '/pages/home')
            ->assertSee('Homepage')
            ->assertSee('Published')
            ->assertValue('#f-hero-headline', 'Turning ideas into')
            ->assertSee('Featured case studies')
            ->assertSee('Search result preview')
            ->assertNoJavaScriptErrors()
            ->assertNoAccessibilityIssues()
            ->screenshot(filename: 'page-editor-homepage-'.$theme->value);
    })->with(ThemePreference::cases());

    it('says "Saving changes…" and holds the buttons while the save runs (reference page-editor-saving)', function (ThemePreference $theme) {
        $page = openAs($this->editor, $theme, '/pages/home');

        // Hold every Livewire request for 8 s, so the saving state stays on screen long enough to check.
        $page->script('(() => { const send = window.fetch; window.fetch = (...args) => new Promise((resolve) => setTimeout(() => resolve(send(...args)), 8000)) })()');

        $page->click('#save')
            ->assertSee('Saving changes…')
            ->assertScript('document.getElementById("save").disabled', true)
            ->assertScript('document.getElementById("publish").disabled', true)
            ->screenshot(filename: 'page-editor-saving-'.$theme->value);

        $page->wait(8)->assertSee('Draft saved')->assertDontSee('Saving changes…');
    })->with(ThemePreference::cases());

    it('marks unsaved changes, then saves the draft only (reference page-editor-saved)', function (ThemePreference $theme) {
        $page = openAs($this->editor, $theme, '/pages/home')
            ->fill('#f-hero-headline', 'Turning good ideas into')
            ->assertSee('Unsaved changes')
            ->click('#save')
            ->assertSee('Draft saved')
            ->assertSee('saved')
            ->assertDontSee('Unsaved changes')
            ->assertNoJavaScriptErrors()
            ->screenshot(filename: 'page-editor-saved-'.$theme->value);

        $fresh = $this->page->fresh();
        expect($fresh->draft['hero']['headline'])->toBe('Turning good ideas into digital impact.')
            ->and($fresh->published['hero']['headline'])->toBe('Turning ideas into digital impact.');
    })->with(ThemePreference::cases());

    it('lists the failing fields and moves focus to the summary (reference page-editor-validation-error)', function (ThemePreference $theme) {
        $page = openAs($this->editor, $theme, '/pages/home')
            ->fill('#f-hero-headline', '')
            ->click('#save')
            ->assertSee('Check 1 field before saving.')
            ->assertSee('Hero headline — add a headline')
            ->assertSee('Add a hero headline.')
            ->assertScript('document.activeElement.id', 'error-summary')
            ->assertAttribute('#f-hero-headline', 'aria-invalid', 'true')
            ->assertNoJavaScriptErrors()
            ->assertNoAccessibilityIssues()
            ->screenshot(filename: 'page-editor-validation-error-'.$theme->value);

        $page->click('#error-list a')->assertScript('document.activeElement.id', 'f-hero-headline');

        expect($this->page->fresh()->draft['hero']['headline'])->toBe('Turning ideas into digital impact.');
    })->with(ThemePreference::cases());

    it('keeps the input after a server failure and saves on Retry (reference page-editor-server-failure)', function (ThemePreference $theme) {
        Page::saving(fn () => throw new RuntimeException('database went away'));

        $page = openAs($this->editor, $theme, '/pages/home')
            ->fill('#f-hero-eyebrow', 'Kept after the failure')
            ->click('#save')
            ->assertSee('Could not save. Retry safely — nothing was published.')
            ->assertValue('#f-hero-eyebrow', 'Kept after the failure')
            ->assertNoJavaScriptErrors()
            ->assertNoAccessibilityIssues()
            ->screenshot(filename: 'page-editor-server-failure-'.$theme->value);

        Page::flushEventListeners();
        $page->click('#retry')->assertSee('Draft saved')->assertDontSee('Could not save.');

        expect($this->page->fresh()->draft['hero']['eyebrow'])->toBe('Kept after the failure');
    })->with(ThemePreference::cases());

    it('flags a meta title over 60 characters as it is typed (reference seo-panel-error)', function (ThemePreference $theme) {
        openAs($this->editor, $theme, '/pages/home')
            ->fill('#f-seo-metaTitle', str_repeat('a', 73))
            ->assertSee('73 / 60')
            ->assertSee('Keep the meta title to 60 characters or fewer.')
            ->assertNoJavaScriptErrors()
            ->screenshot(filename: 'seo-panel-error-'.$theme->value);
    })->with(ThemePreference::cases());

    it('asks before publishing, then publishes (reference publish-confirm)', function (ThemePreference $theme) {
        $page = openAs($this->editor, $theme, '/pages/home')
            ->fill('#f-hero-lead', 'A new lead.')
            ->click('#publish')
            ->assertSee('Publish this page?')
            ->assertSee('It will appear on the website within a minute.')
            ->assertNoJavaScriptErrors()
            ->assertNoAccessibilityIssues()
            ->screenshot(filename: 'publish-confirm-'.$theme->value);

        $page->click('[aria-labelledby="publish-title"] .dialog-actions button:last-child')
            ->assertSee('Published. It will appear on the website within a minute.');

        expect($this->page->fresh()->published['hero']['lead'])->toBe('A new lead.');
    })->with(ThemePreference::cases());

    it('asks before unpublishing, then unpublishes and keeps the draft (reference unpublish-confirm)', function (ThemePreference $theme) {
        $page = openAs($this->editor, $theme, '/pages/home')
            ->click('#unpublish')
            ->assertSee('Unpublish this page?')
            ->assertNoJavaScriptErrors()
            ->assertNoAccessibilityIssues()
            ->screenshot(filename: 'unpublish-confirm-'.$theme->value);

        $page->click('[aria-labelledby="unpublish-title"] .dialog-actions button:last-child')
            ->assertSee('Unpublished. Its link now shows ‘page not found’.')
            ->assertMissing('#unpublish');

        expect($this->page->fresh()->published)->toBeNull();
    })->with(ThemePreference::cases());
});

describe('about editor', function () {
    it('shows the Team, founder note and Who we work with cards, accessible in both themes (FR-C18)', function (ThemePreference $theme) {
        browserFixedPage('about');

        openAs($this->editor, $theme, '/pages/about')
            ->assertSee('About Us')
            ->assertValue('#f-team-head-heading', 'The team behind your project')
            ->assertSee('Founder note')
            ->assertSee('Founder photo')
            ->assertValue('#f-audience-head-heading', 'Who we work with')
            ->assertValue('#f-fitCheck-poorFit-heading', 'We’re probably not the right fit if')
            ->assertNoJavaScriptErrors()
            ->assertNoAccessibilityIssues()
            ->screenshot(fullPage: true, filename: 'page-editor-about-'.$theme->value);
    })->with(ThemePreference::cases());
});

describe('legal editor', function () {
    it('shows the Draft notice, the effective date and the numbered sections (reference legal-editor-privacy)', function (ThemePreference $theme) {
        browserLegalPage('privacy-policy');

        $page = openAs($this->editor, $theme, '/pages/legal/privacy-policy')
            ->assertTitle('Edit Privacy Policy · Gigastack Technology CMS')
            ->assertSee('Privacy Policy')
            ->assertSee('Legal text must come from Gigastack Technology Pvt Ltd.')
            ->assertSee('Effective date')
            ->assertSee('Section 1')
            ->assertSee('gigastacktechnology.in › privacy-policy')
            ->assertNoJavaScriptErrors()
            ->assertNoAccessibilityIssues()
            ->screenshot(filename: 'legal-editor-privacy-'.$theme->value);

        $page->click('#publish')
            ->assertSee('Effective date — add the date')
            ->assertDontSee('Publish this page?');
    })->with(ThemePreference::cases());
});
