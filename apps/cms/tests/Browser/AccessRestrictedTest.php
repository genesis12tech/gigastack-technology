<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Domain\Leads\Models\Lead;
use App\Http\Middleware\EnsureUserIsEnabled;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Route;

/**
 * S35 in a real browser: a Content Editor opening leads, as reference/cms access-restricted shows it.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Route::middleware(['web', 'auth', EnsureUserIsEnabled::class])
        ->get('/_test/leads', fn () => 'leads')->can('viewAny', Lead::class);
});

it('shows Access restricted with no JavaScript errors or accessibility issues, in both themes', function (ThemePreference $theme) {
    $editor = tap(User::factory()->create(['name' => 'Priya Ghosh', 'theme' => $theme]), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($editor);

    visit('/_test/leads')
        ->resize(1440, 900)
        ->assertScript('document.documentElement.dataset.theme', $theme->value)
        ->assertSee('You don’t have access to this page')
        ->assertSee('Leads and user management are limited to Administrators and Lead Managers.')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'access-restricted-'.$theme->value)
        ->click('Back to content')
        ->assertPathIs('/');
})->with(ThemePreference::cases());
