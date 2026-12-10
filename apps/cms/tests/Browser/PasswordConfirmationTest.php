<?php

use App\Domain\Identity\Enums\Role;
use App\Http\Middleware\EnsureUserIsEnabled;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Route;
use Tests\Support\Livewire\RoleChangeStandIn;

/**
 * "Confirm it’s you" in a real browser, on a stand-in for the User edit screen (C6).
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Route::middleware(['web', 'auth', EnsureUserIsEnabled::class])->group(function () {
        Route::livewire('/_test/role-change', RoleChangeStandIn::class);
    });
    $this->actingAs(tap(User::factory()->create(['password' => 'correct-horse-battery']), fn (User $user) => $user->assignRole(Role::Administrator->value)));
});

it('asks for the password with focus inside the dialog, and Esc drops the change', function () {
    visit('/_test/role-change')
        ->click('#make-admin')
        ->assertVisible('#reauth-form')
        ->assertScript('document.activeElement.id', 'ra-pass')
        ->assertNoAccessibilityIssues()
        ->keys('#ra-pass', 'Escape')
        ->assertMissing('#reauth-form')
        ->assertSeeIn('#role', 'Role: content_editor')
        ->assertNoJavaScriptErrors();
});

it('explains an empty or wrong password, then makes the change and does not ask again', function () {
    visit('/_test/role-change')
        ->click('#make-admin')
        ->press('Confirm')
        ->assertSeeIn('#ra-pass-err', 'Enter your password.')
        ->type('#ra-pass', 'wrong-password')
        ->press('Confirm')
        ->assertSeeIn('#ra-pass-err', 'That password isn’t right. Try again.')
        ->assertAttribute('#ra-pass', 'aria-invalid', 'true')
        ->assertScript('document.activeElement.id', 'ra-pass')
        ->type('#ra-pass', 'correct-horse-battery')
        ->press('Confirm')
        ->assertMissing('#reauth-form')
        ->assertSeeIn('#role', 'Role: administrator')
        ->click('#make-admin')
        ->assertMissing('#reauth-form')
        ->assertNoJavaScriptErrors();
});
