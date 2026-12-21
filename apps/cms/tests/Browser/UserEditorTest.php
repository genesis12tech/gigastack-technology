<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;

/**
 * C6 in a real browser: reference/cms user-edit at 1440 in both themes, with its error and disable states and
 * the "Confirm it’s you" flow for a role change.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = tap(User::factory()->create(['name' => 'Stephanie', 'email' => 'stephanie@gigastacktechnology.in', 'password' => 'correct-horse-battery']), fn (User $user) => $user->assignRole(Role::Administrator->value));
    $this->neha = tap(User::factory()->create(['name' => 'Neha Das', 'email' => 'neha@gigastacktechnology.in']), fn (User $user) => $user->assignRole(Role::LeadManager->value));
    activity()->performedOn($this->neha)->causedBy($this->admin)->createdAt(Carbon::parse('2026-09-03 10:15', 'Asia/Kolkata')->utc())->log('Invited as Lead Manager by Stephanie');
    activity()->performedOn($this->neha)->causedBy($this->neha)->createdAt(Carbon::parse('2026-09-03 18:40', 'Asia/Kolkata')->utc())->log('Accepted invite and set password');
    $this->actingAs($this->admin);
});

it('shows the user form with its activity', function (ThemePreference $theme) {
    $this->admin->forceFill(['theme' => $theme])->save();

    visit('/users/'.$this->neha->id)->resize(1440, 1024)
        ->assertTitle('Edit user · Users & Roles · Gigastack Technology CMS')
        ->assertValue('#user-name', 'Neha Das')
        ->assertChecked('input[name=role][value=lead_manager]')
        ->assertSeeIn('#activity', 'Accepted invite and set password')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'user-edit-'.$theme->value);
})->with(ThemePreference::cases());

it('shows the errors and moves focus to the summary', function (ThemePreference $theme) {
    $this->admin->forceFill(['theme' => $theme])->save();

    visit('/users/'.$this->neha->id)->resize(1440, 1024)
        ->clear('#user-name')
        ->clear('#user-email')
        ->click('#save')
        ->assertSeeIn('#summary-title', 'Check 2 fields before saving.')
        ->assertSeeIn('#user-name-err', 'Add a name.')
        ->assertSeeIn('#user-email-err', 'Add an email address.')
        ->assertScript('document.activeElement.id', 'summary')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'user-edit-error-'.$theme->value);
})->with(ThemePreference::cases());

it('asks before disabling the account', function (ThemePreference $theme) {
    $this->admin->forceFill(['theme' => $theme])->save();

    visit('/users/'.$this->neha->id)->resize(1440, 1024)
        ->click('#enabled')
        ->assertVisible('#disable-title')
        ->assertSee('They will be signed out.')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'user-edit-disable-confirm-'.$theme->value)
        ->click('Disable account')
        ->assertMissing('#disable-title')
        ->assertSeeIn('#enabled-label', 'Disabled')
        ->assertAttribute('#enabled', 'aria-checked', 'false');

    expect($this->neha->fresh()->disabled_at)->toBeNull();
})->with(ThemePreference::cases());

it('changes a role after the dialog and the password', function () {
    visit('/users/'.$this->neha->id)->resize(1440, 1024)
        ->click('input[name=role][value=content_editor]')
        ->click('#save')
        ->assertSeeIn('#role-confirm-title', 'Change Neha’s role?')
        ->click('Change role')
        ->assertVisible('#reauth-form')
        ->type('#ra-pass', 'correct-horse-battery')
        ->press('Confirm')
        ->assertMissing('#reauth-form')
        ->assertSee('Saved — removed access applies now; new access at next sign-in')
        ->assertSeeIn('#activity', 'Role changed from Lead Manager to Content Editor by Stephanie · signed out of all sessions')
        ->assertNoJavaScriptErrors();

    expect($this->neha->fresh()->cmsRole())->toBe(Role::ContentEditor);
});

it('keeps your own switch and role locked', function () {
    visit('/users/'.$this->admin->id)->resize(1440, 1024)
        ->assertSee('You can’t disable your own account.')
        ->assertSee('You can’t change your own role.')
        ->assertScript('document.getElementById("enabled").disabled', true)
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues();
});

it('shows the Add user form', function (ThemePreference $theme) {
    $this->admin->forceFill(['theme' => $theme])->save();

    visit('/users/new')->resize(1440, 1024)
        ->assertTitle('Add user · Users & Roles · Gigastack Technology CMS')
        ->assertSee('Send invite')
        ->assertChecked('input[name=role][value=content_editor]')
        ->assertMissing('#enabled')
        ->assertSeeIn('#activity', 'Nothing yet — the invite is recorded here once sent.')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'user-new-'.$theme->value);
})->with(ThemePreference::cases());
