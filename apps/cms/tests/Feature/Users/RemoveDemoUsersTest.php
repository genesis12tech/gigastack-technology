<?php

use App\Domain\Identity\Enums\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/**
 * Launch (I1): the seeded Lead Manager and Content Editor from the reference demo are removed once real
 * people hold those roles. Stephanie, the seeded Administrator, is the real approver and stays.
 */
function launchUser(string $email, Role $role, array $attributes = []): User
{
    return tap(User::factory()->create(['email' => $email, ...$attributes]), fn (User $user) => $user->assignRole($role->value));
}

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(UserSeeder::class);
});

it('removes Neha and Priya once real accounts hold their roles, and keeps Stephanie', function () {
    launchUser('leads@gigastacktechnology.in', Role::LeadManager);
    launchUser('content@gigastacktechnology.in', Role::ContentEditor);
    $neha = User::where('email', 'neha@gigastacktechnology.in')->sole();
    DB::table('sessions')->insert(['id' => 'neha-session', 'user_id' => $neha->id, 'payload' => '', 'last_activity' => time()]);

    $this->artisan('users:remove-demo')
        ->expectsOutputToContain('Removed Neha Das (neha@gigastacktechnology.in)')
        ->expectsOutputToContain('Removed Priya Ghosh (priya@gigastacktechnology.in)')
        ->assertSuccessful();

    expect(User::pluck('email')->sort()->values()->all())->toBe([
        'content@gigastacktechnology.in',
        'leads@gigastacktechnology.in',
        UserSeeder::ADMINISTRATOR,
    ])
        ->and(DB::table('sessions')->where('id', 'neha-session')->exists())->toBeFalse()
        ->and(Activity::where('event', 'deleted')->pluck('description')->all())
        ->toContain('Demo account removed: Neha Das (neha@gigastacktechnology.in)', 'Demo account removed: Priya Ghosh (priya@gigastacktechnology.in)');
});

it('removes nothing while a demo user is the only working account in its role', function () {
    launchUser('leads@gigastacktechnology.in', Role::LeadManager);

    $this->artisan('users:remove-demo')
        ->expectsOutputToContain('No other enabled Content Editor has accepted an invite yet. Invite the real Content Editor first.')
        ->assertFailed();

    expect(User::whereIn('email', ['neha@gigastacktechnology.in', 'priya@gigastacktechnology.in'])->count())->toBe(2);
});

it('does not count disabled accounts or invites not yet accepted as replacements', function () {
    launchUser('leads@gigastacktechnology.in', Role::LeadManager, ['disabled_at' => now()]);
    launchUser('content@gigastacktechnology.in', Role::ContentEditor, ['invited_at' => now(), 'invite_accepted_at' => null]);

    $this->artisan('users:remove-demo')->assertFailed();

    expect(User::whereIn('email', ['neha@gigastacktechnology.in', 'priya@gigastacktechnology.in'])->count())->toBe(2);
});

it('succeeds with nothing to do once the demo users are gone', function () {
    User::whereIn('email', ['neha@gigastacktechnology.in', 'priya@gigastacktechnology.in'])->delete();

    $this->artisan('users:remove-demo')
        ->expectsOutputToContain('No demo users left.')
        ->assertSuccessful();
});
