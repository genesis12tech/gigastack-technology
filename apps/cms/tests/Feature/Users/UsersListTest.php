<?php

use App\Domain\Identity\Enums\Role;
use App\Livewire\Users\UsersList;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

/*
| Users & Roles (reference/cms users-list, FR-C14): who can sign in and what each person can do.
| Administrators only.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->travelTo(Carbon::parse('2026-10-30 15:00', 'Asia/Kolkata'));
    $this->admin = tap(User::factory()->create(['name' => 'Stephanie', 'email' => 'stephanie@gigastacktechnology.in', 'last_sign_in_at' => Carbon::parse('2026-10-30 09:12', 'Asia/Kolkata')->utc()]), fn (User $user) => $user->assignRole(Role::Administrator->value));
    tap(User::factory()->create(['name' => 'Neha Das', 'email' => 'neha@gigastacktechnology.in', 'last_sign_in_at' => Carbon::parse('2026-10-28 11:02', 'Asia/Kolkata')->utc()]), fn (User $user) => $user->assignRole(Role::LeadManager->value));
    tap(User::factory()->create(['name' => 'Priya Ghosh', 'email' => 'priya@gigastacktechnology.in', 'disabled_at' => now(), 'last_sign_in_at' => null]), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($this->admin);
});

it('lists users with role, status and last sign-in', function () {
    $this->get(route('users.index'))->assertOk()
        ->assertSeeInOrder(['Administration', 'Users &amp; Roles', 'Who can sign in, and what each person can do. Administrators only.', 'Add user'], false)
        ->assertSeeInOrder(['User', 'Email', 'Role', 'Status', 'Last sign-in'])
        ->assertSeeInOrder(['Stephanie', 'Administrator', 'Enabled', 'Today, 09:12', 'ND', 'Neha Das', 'neha@gigastacktechnology.in', 'Lead Manager', 'Enabled', '28 Oct 2026, 11:02', 'PG', 'Priya Ghosh', 'priya@gigastacktechnology.in', 'Content Editor', 'Disabled', '—'])
        ->assertSee('Showing 1–3 of 3 users');
});

it('filters by status and search, in the address', function () {
    Livewire::withQueryParams(['status' => 'disabled'])->test(UsersList::class)
        ->assertSee('Priya Ghosh')->assertDontSee('Neha Das')
        ->set('status', '')->set('q', 'NEHA@')
        ->assertSee('Neha Das')->assertDontSee('Priya Ghosh');
});

it('shows "No users match these filters" with Clear filters', function () {
    Livewire::test(UsersList::class)->set('q', 'nobody')
        ->assertSee('No users match these filters')
        ->call('clear')
        ->assertSee('Neha Das');
});

it('is for Administrators only', function (Role $role) {
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole($role->value)));

    $this->get(route('users.index'))->assertForbidden();
})->with([Role::LeadManager, Role::ContentEditor]);
