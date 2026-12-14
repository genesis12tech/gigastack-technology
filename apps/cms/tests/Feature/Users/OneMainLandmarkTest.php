<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Leads\Models\Lead;
use App\Models\User;
use Database\Seeders\RoleSeeder;

/**
 * The C6 screens sit in the admin layout's <main class="cms-body">: one main landmark, one body padding.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::Administrator->value)));
});

it('renders one main element', function (string $uri) {
    Lead::factory()->create(['reference' => 'LD-0001']);
    $other = tap(User::factory()->create(['id' => 777]), fn (User $user) => $user->assignRole(Role::LeadManager->value));

    expect(substr_count($this->get($uri)->assertOk()->getContent(), '<main'))->toBe(1);
})->with(['/leads', '/leads/LD-0001', '/users', '/users/777']);
