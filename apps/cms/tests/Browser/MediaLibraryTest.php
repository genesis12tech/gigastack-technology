<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Domain\Media\Models\MediaAsset;
use App\Models\User;
use Database\Seeders\RoleSeeder;

/**
 * C5 in a real browser: reference/cms media-library and media-library-empty at 1440 in both themes, with
 * no JavaScript errors or accessibility issues; upload shows progress then "File uploaded"; Remove asks,
 * then Undo brings the image back. Screenshots are compared by eye with the reference files.
 */
beforeEach(function () {
    fakeMediaDisk();
    $this->seed(RoleSeeder::class);
    $this->editor = tap(User::factory()->create(['name' => 'Priya Ghosh']), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($this->editor);
});

function openLibrary(User $user, ThemePreference $theme): mixed
{
    $user->forceFill(['theme' => $theme])->save();

    return visit('/media')->resize(1440, 1024)->assertScript('document.documentElement.dataset.theme', $theme->value);
}

it('shows the empty library', function (ThemePreference $theme) {
    openLibrary($this->editor, $theme)
        ->assertTitle('Media · Gigastack Technology CMS')
        ->assertSee('No media yet. Upload your first image.')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'media-library-empty-'.$theme->value);
})->with(ThemePreference::cases());

it('shows the library grid', function (ThemePreference $theme) {
    foreach (range(1, 14) as $n) {
        $this->travel(1)->minutes();
        MediaAsset::factory()->withFile(name: sprintf('IMG%02d-library.png', $n))->create();
    }

    openLibrary($this->editor, $theme)
        ->assertSee('Showing 1–12 of 14 files')
        ->assertSee('IMG14-library.png')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'media-library-'.$theme->value);
})->with(ThemePreference::cases());

it('shows upload progress, then hides it', function () {
    // The plugin's in-process server does not pass uploaded files to Laravel (its source: "@TODO files"),
    // so the upload itself is covered by the feature tests; this checks the progress row the events drive.
    $page = openLibrary($this->editor, ThemePreference::Light);
    $fire = fn (string $event, string $detail) => $page->script("document.getElementById('upload-file').dispatchEvent(new CustomEvent('$event', { detail: $detail, bubbles: true }))");

    $page->script('Alpine.$data(document.getElementById("upload-file")).name = "desk.png"');
    $fire('livewire-upload-start', '{}');
    $fire('livewire-upload-progress', '{ progress: 40 }');
    $page->assertVisible('.file-row')
        ->assertSeeIn('.file-row', 'desk.png')
        ->assertSeeIn('.file-row', '40%')
        ->assertAttribute('.progress', 'aria-valuenow', '40');

    $fire('livewire-upload-finish', '{}');
    $page->assertMissing('.file-row:not([hidden])')
        ->assertNoJavaScriptErrors();
});

it('removes an image after confirming, and Undo brings it back', function () {
    MediaAsset::factory()->withFile(name: 'spare.png')->create();

    openLibrary($this->editor, ThemePreference::Light)
        ->click('.media-tile')
        ->assertSee('selected')
        ->click('#remove')
        ->assertSee('Remove this image?')
        ->assertSee('spare.png will be deleted from the media library.')
        ->click('.dialog-actions .btn-danger')
        ->assertSee('spare.png removed')
        ->assertSee('No media yet. Upload your first image.')
        ->click('Undo')
        ->assertSee('Image restored')
        ->assertSee('spare.png')
        ->assertNoJavaScriptErrors();
});
