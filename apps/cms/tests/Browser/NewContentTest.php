<?php

use App\Domain\Content\Models\Service;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;

/**
 * C4 step 5 in a real browser: reference/cms case-study-new, article-new, service-new and the sub-service
 * editor for a new page, at 1440 in both themes, with no JavaScript errors or accessibility issues. The
 * name fills the slug and the search preview until the slug is edited by hand; Publish stays disabled and
 * names what is still needed. Screenshots are compared by eye with the reference files.
 */
beforeEach(function () {
    seedLiveSite();
    $this->editor = tap(User::factory()->create(['name' => 'Priya Ghosh']), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($this->editor);
});

function openNewScreen(User $user, ThemePreference $theme, string $uri): mixed
{
    $user->forceFill(['theme' => $theme])->save();

    return visit($uri)->resize(1440, 1024)->assertScript('document.documentElement.dataset.theme', $theme->value);
}

it('opens each new screen empty and locked', function (string $uri, string $title, string $screen, ThemePreference $theme) {
    openNewScreen($this->editor, $theme, $uri)
        ->assertTitle($title.' · Gigastack Technology CMS')
        ->assertSee('Not saved yet')
        ->assertSee('No image yet')
        ->assertScript('document.getElementById("publish").disabled', true)
        ->assertAttribute('#publish', 'aria-disabled', 'true')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: $screen.'-'.$theme->value);
})->with([
    'case study' => ['/case-studies/new', 'New case study', 'case-study-new'],
    'article' => ['/insights/new', 'New article', 'article-new'],
    'service' => ['/services/new', 'New service', 'service-new'],
    'sub-service page' => ['/services/branding/new', 'New sub-service page', 'sub-service-new'],
])->with(ThemePreference::cases());

it('fills the slug, canonical URL and search preview from the name until the slug is edited', function () {
    openNewScreen($this->editor, ThemePreference::Light, '/services/new')
        ->type('#f-name', 'Brand Identity')
        ->assertValue('#f-slug', 'brand-identity')
        ->assertValue('#f-slug-address', '/services/brand-identity')
        ->assertValue('#f-seo-canonicalUrl', 'https://gigastacktechnology.in/services/brand-identity')
        ->assertSee('services › brand-identity')
        ->assertScript('document.getElementById("doc-title").textContent.trim()', 'Brand Identity')
        ->type('#f-slug', 'identity')
        ->type('#f-name', 'Brand Identity Design')
        ->assertValue('#f-slug', 'identity')
        ->assertNoJavaScriptErrors();
});

it('names what Publish still needs as the fields are filled', function () {
    $page = openNewScreen($this->editor, ThemePreference::Light, '/services/new')
        ->assertSeeIn('#publish-hint', 'Still needed: Name, Slug, Hero headline, Lead')
        ->type('#f-name', 'Brand Identity')
        ->type('#f-headline', 'Identity that lasts')
        ->type('#f-lead', 'Logos, type and colour that hold together.')
        ->click('#f-highlight');

    $page->assertDontSeeIn('#publish-hint', 'Hero headline')
        ->assertSeeIn('#publish-hint', 'Still needed: Alt text, Featured image')
        ->assertScript('document.getElementById("publish").disabled', true)
        ->assertNoJavaScriptErrors();
});

it('asks for the article body once, as body text', function () {
    openNewScreen($this->editor, ThemePreference::Light, '/insights/new')
        ->assertSeeIn('#publish-hint', 'Still needed: Title, Slug, Topic, Alt text, Body text, Featured image.')
        ->type('#f-blocks-0-text', 'Most enquiry forms ask for too much.')
        ->click('#f-title')
        ->assertDontSeeIn('#publish-hint', 'Body text')
        ->assertNoJavaScriptErrors();
});

it('saves a new sub-service page under its service and opens it', function () {
    openNewScreen($this->editor, ThemePreference::Light, '/services/branding/new')
        ->type('#f-name', 'Packaging Design')
        ->assertValue('#f-slug', 'packaging-design')
        ->click('#save')
        ->assertPathIs('/services/branding/packaging-design')
        ->assertSee('Draft saved')
        ->assertTitle('Edit Packaging Design · Gigastack Technology CMS')
        ->assertNoJavaScriptErrors();

    expect(Service::query()->where('slug', 'branding')->firstOrFail()->subServices()->where('slug', 'packaging-design')->exists())->toBeTrue();
});
