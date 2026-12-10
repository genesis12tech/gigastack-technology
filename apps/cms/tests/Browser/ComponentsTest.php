<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;
use Database\Seeders\RoleSeeder;

/**
 * C2 step 3 in a real browser: the component library on /dev/components, in both themes, with the
 * behaviour that lives in Alpine (toast and Undo, confirm focus, tabs by keyboard, switch, counter).
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::Administrator->value));
});

it('renders every component with no JavaScript errors or accessibility issues, in both themes', function (ThemePreference $theme) {
    $this->admin->forceFill(['theme' => $theme])->save();
    $this->actingAs($this->admin);

    visit('/dev/components')
        ->resize(1440, 900)
        ->assertScript('document.documentElement.dataset.theme', $theme->value)
        ->assertSee('Components')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(fullPage: true, filename: 'components-'.$theme->value);
})->with(ThemePreference::cases());

it('shows a toast with Undo that restores the image, and hides itself', function () {
    $this->actingAs($this->admin);

    $page = visit('/dev/components')
        ->click('#g-remove')
        ->assertSeeIn('#toast-text', 'Image removed')
        ->assertSeeIn('#g-image-state', 'Image removed')
        ->assertScript("document.getElementById('toast').classList.contains('is-hidden')", false)
        ->click('.toast-action')
        ->assertSeeIn('#g-image-state', 'Image attached')
        ->assertSeeIn('#toast-text', 'Image restored');

    $page->wait(4.5)
        ->assertScript("document.getElementById('toast').classList.contains('is-hidden')", true)
        ->assertNoJavaScriptErrors();
});

it('keeps focus inside the confirm dialog, cancels with Esc and returns focus', function () {
    $this->actingAs($this->admin);

    $page = visit('/dev/components')
        ->click('#g-publish')
        ->assertVisible('[role="alertdialog"]')
        ->assertScript('document.activeElement.textContent.trim()', 'Cancel')
        ->keys('[role="alertdialog"]', 'Tab')
        ->assertScript('document.activeElement.textContent.trim()', 'Publish')
        ->keys('[role="alertdialog"]', 'Tab')
        ->assertScript('document.activeElement.textContent.trim()', 'Cancel')
        ->keys('[role="alertdialog"]', 'Escape')
        ->assertMissing('[role="alertdialog"]')
        ->assertScript('document.activeElement.id', 'g-publish');

    $page->click('#g-publish')
        ->click('.dialog-actions .btn-primary')
        ->assertSeeIn('#g-publish-state', 'Published')
        ->assertSeeIn('#toast-text', 'Published.');
});

it('moves between tabs with the arrow keys', function () {
    $this->actingAs($this->admin);

    visit('/dev/components')
        ->click('#media-tab-upload')
        ->keys('#media-tab-upload', 'ArrowRight')
        ->assertAttribute('#media-tab-library', 'aria-selected', 'true')
        ->assertScript('document.activeElement.id', 'media-tab-library')
        ->assertVisible('#media-panel-library')
        ->assertMissing('#media-panel-upload')
        ->keys('#media-tab-library', 'Home')
        ->assertAttribute('#media-tab-upload', 'aria-selected', 'true');
});

it('switches the toggle through Livewire and ticks the checkbox', function () {
    $this->actingAs($this->admin);

    visit('/dev/components')
        ->assertSeeIn('#g-sample-state', 'Sample tag shown')
        ->click('#g-sample')
        ->assertAttribute('#g-sample', 'aria-checked', 'false')
        ->assertSeeIn('#g-sample-state', 'Sample tag hidden')
        ->click('label.check-row')
        ->assertChecked('#g-terms');
});

it('counts characters as you type', function () {
    $this->actingAs($this->admin);

    visit('/dev/components')
        ->assertSeeIn('#g-title-count', '26 / 60')
        ->clear('#g-title')
        ->type('#g-title', 'Cloud')
        ->assertSeeIn('#g-title-count', '5 / 60');
});

it('adds repeater items up to the maximum and removes down to the minimum', function () {
    $this->actingAs($this->admin);

    visit('/dev/components')
        ->assertAttribute('[aria-label="Remove Item 4"]', 'disabled', '')
        ->press('Add item')
        ->assertSee('Item 5')
        ->press('Add item')
        ->assertSee('Item 6')
        ->assertAttribute('[wire\\:click="addItem"]', 'aria-disabled', 'true')
        ->click('[aria-label="Remove Item 6"]')
        ->assertDontSee('Item 6');
});
