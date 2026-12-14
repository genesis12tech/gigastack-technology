<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Domain\Media\Models\MediaAsset;
use App\Models\User;

/**
 * C5 in a real browser: reference/cms media-dialog-empty, the Add media dialog over the case study editor
 * for its Featured image, at 1440 in both themes, with no JavaScript errors or accessibility issues.
 * Picking a library image and describing it fills the field; Escape closes the dialog. Screenshots are
 * compared by eye with the reference file.
 */
beforeEach(function () {
    fakeMediaDisk();
    seedLiveSite();
    $this->editor = tap(User::factory()->create(['name' => 'Priya Ghosh']), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($this->editor);
});

function openDialogOn(User $user, ThemePreference $theme, string $uri): mixed
{
    $user->forceFill(['theme' => $theme])->save();

    return visit($uri)->resize(1440, 1024)
        ->assertScript('document.documentElement.dataset.theme', $theme->value)
        ->click('Change image')
        ->assertSee('Add media');
}

it('opens the dialog over the case study editor', function (ThemePreference $theme) {
    openDialogOn($this->editor, $theme, '/case-studies/accounting-firm')
        ->assertSee('Drag a file here or')
        ->assertSee('JPG, PNG or WebP · up to 5 MB')
        ->assertScript('document.getElementById("md-use").disabled', true)
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'media-dialog-empty-'.$theme->value);
})->with(ThemePreference::cases());

it('picks a library image, describes it and fills the field', function () {
    $asset = MediaAsset::factory()->withFile(name: 'studio-wall.png')->create(['alt' => null]);

    openDialogOn($this->editor, ThemePreference::Light, '/insights/enquiry-form-fixes')
        ->click('#md-tab-library')
        ->click('#md-grid .media-tile')
        ->assertPresent('#md-grid .media-tile.is-selected')
        ->assertScript('document.getElementById("md-use").disabled', true)
        ->type('#md-alt', 'A studio wall with sketches')
        ->assertScript('document.getElementById("md-use").disabled', false)
        ->click('#md-use')
        ->assertDontSee('Add media')
        ->assertScript('document.querySelector(".side-panel img.media").getAttribute("src")', $asset->url())
        ->assertValue('#f-featuredImage-alt', 'A studio wall with sketches')
        ->assertSee('Unsaved changes')
        ->assertNoJavaScriptErrors();
});

it('closes on Escape', function () {
    openDialogOn($this->editor, ThemePreference::Light, '/insights/enquiry-form-fixes')
        ->keys('#md-alt', 'Escape')
        ->assertDontSee('Add media')
        ->assertNoJavaScriptErrors();
});
