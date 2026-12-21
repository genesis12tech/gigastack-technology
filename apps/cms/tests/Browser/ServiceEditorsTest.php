<?php

use App\Domain\Content\Models\Service;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;

/**
 * C4 step 1 in a real browser: reference/cms services-list and the five service-editor-* screens, from the
 * seeded live content, at 1440 in both themes, with no JavaScript errors or accessibility issues.
 * Screenshots are compared by eye with the reference files.
 */
beforeEach(function () {
    seedLiveSite();
    $this->editor = tap(User::factory()->create(['name' => 'Priya Ghosh']), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($this->editor);
});

function openServiceScreen(User $user, ThemePreference $theme, string $uri): mixed
{
    $user->forceFill(['theme' => $theme])->save();

    return visit($uri)->resize(1440, 1024)->assertScript('document.documentElement.dataset.theme', $theme->value);
}

it('lists the services with their sub-services nested under them (reference services-list)', function (ThemePreference $theme) {
    openServiceScreen($this->editor, $theme, '/services')
        ->assertSee('Services')
        ->assertSee('UX research & site map')
        ->assertSee('Native App Development')
        ->assertSee('Showing 1–5 of 5')
        ->assertScript('document.querySelectorAll("tr.child-row").length', 27)
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'services-list-'.$theme->value);
})->with(ThemePreference::cases());

it('opens each service editor with its sub-service pages under Basics (reference service-editor-*)', function (string $slug, string $name, int $subPages, ThemePreference $theme) {
    openServiceScreen($this->editor, $theme, '/services/'.$slug)
        ->assertTitle('Edit '.$name.' · Gigastack Technology CMS')
        ->assertSee('Basics')
        ->assertSee('Sub-service pages')
        ->assertScript('document.querySelectorAll(".subpage-row").length', $subPages)
        ->assertSee('+ 2 more items')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'service-editor-'.$slug.'-'.$theme->value);
})->with([
    ['web-design', 'Web Design', 5],
    ['web-development', 'Web Development', 6],
    ['digital-marketing', 'Digital Marketing', 5],
    ['branding', 'Branding', 4],
    ['mobile-app-development', 'Mobile App Development', 7],
])->with(ThemePreference::cases());

it('shows the collapsed What you get items on "+ 2 more items"', function () {
    openServiceScreen($this->editor, ThemePreference::Light, '/services/web-design')
        ->assertScript('document.querySelectorAll("#wyg .repeat-item:not([hidden])").length', 2)
        ->click('#wyg [data-more]')
        ->assertScript('document.querySelectorAll("#wyg .repeat-item:not([hidden])").length', 4)
        ->assertMissing('#wyg [data-more]');
});

it('saves a change from the editor', function () {
    openServiceScreen($this->editor, ThemePreference::Light, '/services/branding')
        ->fill('#f-timeline', '4–6 weeks')
        ->click('#save')
        ->assertSee('Draft saved');

    expect(Service::query()->where('slug', 'branding')->firstOrFail()->draft['timeline'])->toBe('4–6 weeks');
});
