<?php

use App\Domain\Content\Models\Insight;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;

/**
 * C4 step 4 in a real browser: reference/cms insights-list and article-editor, from the seeded live
 * content, at 1440 in both themes, with no JavaScript errors or accessibility issues. Screenshots are
 * compared by eye with the reference files.
 */
beforeEach(function () {
    seedLiveSite();
    $this->editor = tap(User::factory()->create(['name' => 'Priya Ghosh']), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($this->editor);
});

function openInsightScreen(User $user, ThemePreference $theme, string $uri): mixed
{
    $user->forceFill(['theme' => $theme])->save();

    return visit($uri)->resize(1440, 1024)->assertScript('document.documentElement.dataset.theme', $theme->value);
}

function savedBlocks(): array
{
    return Insight::query()->where('slug', 'enquiry-form-fixes')->firstOrFail()->draft['blocks'];
}

it('lists the articles (reference insights-list)', function (ThemePreference $theme) {
    openInsightScreen($this->editor, $theme, '/insights')
        ->assertSee('Articles shown on the website.')
        ->assertSee('Article · Web design')
        ->assertSee('Showing 1–3 of 3')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'insights-list-'.$theme->value);
})->with(ThemePreference::cases());

it('opens the article editor (reference article-editor)', function (ThemePreference $theme) {
    openInsightScreen($this->editor, $theme, '/insights/enquiry-form-fixes')
        ->assertTitle('Edit Why your enquiry form loses leads — and the five fixes that work · Gigastack Technology CMS')
        ->assertValue('#readtime', '6 min read')
        ->assertSee('Calculated automatically.')
        ->assertScript('document.querySelectorAll("#body .repeat-item").length', 17)
        ->assertScript('[...document.querySelectorAll("#add-blocks button")].map(b => b.textContent.trim()).join(",")', 'Heading,Paragraph,Quote')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'article-editor-'.$theme->value);
})->with(ThemePreference::cases());

it('adds a quote, saves, and shows the new read time', function () {
    openInsightScreen($this->editor, ThemePreference::Light, '/insights/enquiry-form-fixes')
        ->click('#add-blocks button:nth-child(3)')
        ->assertScript('document.querySelectorAll("#body .repeat-item").length', 18)
        ->type('#f-blocks-17-text', 'Small fixes add up.')
        ->click('#save')
        ->assertSee('Draft saved')
        ->assertValue('#readtime', '2 min read');

    expect(savedBlocks()[17])->toEqual(['type' => 'quote', 'text' => 'Small fixes add up.', 'attribution' => null]);
});

/*
 * Dragging itself is not driven here: Playwright waits for the drop target to stop moving, and the sort
 * animation keeps it moving, so the drag can hang. The move the drop calls is covered by the feature test
 * ("reorders blocks by dragging"); this checks every block is wired to it, dragged by its heading.
 */
it('makes every block draggable by its heading', function () {
    openInsightScreen($this->editor, ThemePreference::Light, '/insights/enquiry-form-fixes')
        ->assertScript('document.getElementById("body").getAttribute("wire:sort")', "reorder('blocks')")
        ->assertScript('[...document.querySelectorAll("#body > .repeat-item")].map(i => i.getAttribute("wire:sort:item")).join(",")', implode(',', range(0, 16)))
        ->assertScript('document.querySelectorAll("#body > .repeat-item > .repeat-head[wire\\\\:sort\\\\:handle]").length', 17)
        ->assertNoJavaScriptErrors();
});
