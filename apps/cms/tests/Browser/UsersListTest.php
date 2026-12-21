<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;

/**
 * C6 in a real browser: reference/cms users-list at 1440 in both themes.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->travelTo(Carbon::parse('2026-10-30 15:00', 'Asia/Kolkata'));
    $this->admin = tap(User::factory()->create(['name' => 'Stephanie', 'email' => 'stephanie@gigastacktechnology.in', 'last_sign_in_at' => Carbon::parse('2026-10-30 09:12', 'Asia/Kolkata')->utc()]), fn (User $user) => $user->assignRole(Role::Administrator->value));
    tap(User::factory()->create(['name' => 'Neha Das', 'email' => 'neha@gigastacktechnology.in', 'last_sign_in_at' => Carbon::parse('2026-10-30 11:02', 'Asia/Kolkata')->utc()]), fn (User $user) => $user->assignRole(Role::LeadManager->value));
    tap(User::factory()->create(['name' => 'Priya Ghosh', 'email' => 'priya@gigastacktechnology.in', 'last_sign_in_at' => Carbon::parse('2026-10-28 17:40', 'Asia/Kolkata')->utc()]), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($this->admin);
});

it('lists the users', function (ThemePreference $theme) {
    $this->admin->forceFill(['theme' => $theme])->save();

    visit('/users')->resize(1440, 1024)
        ->assertTitle('Users & Roles · Gigastack Technology CMS')
        ->assertSee('Showing 1–3 of 3 users')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'users-list-'.$theme->value);
})->with(ThemePreference::cases());
