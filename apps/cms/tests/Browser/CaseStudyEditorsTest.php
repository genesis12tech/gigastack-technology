<?php

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;

/**
 * C4 step 3 in a real browser: reference/cms case-studies-list, case-study-editor-accounting and
 * case-study-editor-validation-error, from the seeded live content, at 1440 in both themes, with no
 * JavaScript errors or accessibility issues. Screenshots are compared by eye with the reference files.
 */
beforeEach(function () {
    seedLiveSite();
    $this->editor = tap(User::factory()->create(['name' => 'Priya Ghosh']), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($this->editor);
});

function openCaseStudyScreen(User $user, ThemePreference $theme, string $uri): mixed
{
    $user->forceFill(['theme' => $theme])->save();

    return visit($uri)->resize(1440, 1024)->assertScript('document.documentElement.dataset.theme', $theme->value);
}

it('lists the case studies (reference case-studies-list)', function (ThemePreference $theme) {
    openCaseStudyScreen($this->editor, $theme, '/case-studies')
        ->assertSee('Sample case studies until approved work is supplied.')
        ->assertSee('Case study · Sample')
        ->assertSee('Showing 1–3 of 3')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'case-studies-list-'.$theme->value);
})->with(ThemePreference::cases());

it('opens the case study editor (reference case-study-editor-accounting)', function (ThemePreference $theme) {
    openCaseStudyScreen($this->editor, $theme, '/case-studies/accounting-firm')
        ->assertTitle('Edit A clearer website for a 40-person accounting firm · Gigastack Technology CMS')
        ->assertSee('Show “Sample case study” tag')
        ->assertScript('document.getElementById("sample-tag").getAttribute("aria-checked")', 'true')
        ->assertScript('document.querySelectorAll("#results .repeat-item").length', 3)
        ->assertScript('document.querySelectorAll(".gallery-item").length', 2)
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'case-study-editor-accounting-'.$theme->value);
})->with(ThemePreference::cases());

it('refuses to publish an unverified result (reference case-study-editor-validation-error)', function (ThemePreference $theme) {
    openCaseStudyScreen($this->editor, $theme, '/case-studies/accounting-firm')
        ->click('.check-row:has(#f-results-2-verified)')
        ->click('#publish')
        ->assertSee('Unverified results cannot be published.')
        ->assertSee('Result 3 — tick “Verified by client” or remove it')
        ->assertSee('Unverified results cannot publish.')
        ->assertScript('document.activeElement.id', 'error-summary')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'case-study-editor-validation-error-'.$theme->value);
})->with(ThemePreference::cases());

it('turns the sample tag off and saves', function () {
    openCaseStudyScreen($this->editor, ThemePreference::Light, '/case-studies/accounting-firm')
        ->click('#sample-tag')
        ->assertScript('document.getElementById("sample-tag").getAttribute("aria-checked")', 'false')
        ->click('#save')
        ->assertSee('Draft saved');

    expect(CaseStudy::query()->where('slug', 'accounting-firm')->firstOrFail()->is_sample)->toBeFalse();
});
