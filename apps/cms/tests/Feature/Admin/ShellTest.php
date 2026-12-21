<?php

use App\Domain\Content\Models\Service;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;

/**
 * C2 step 2: the admin shell ported from reference/cms dashboard and dashboard-content-editor — the
 * sidebar for each role, the role card, the top bar, and the per-user light/dark preference.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function userWithRole(Role $role, array $attributes = []): User
{
    return tap(User::factory()->create($attributes), fn (User $user) => $user->assignRole($role->value));
}

it('shows an Administrator every sidebar section in the reference order', function () {
    $this->actingAs(userWithRole(Role::Administrator))
        ->get('/')
        ->assertOk()
        ->assertSeeInOrder([
            'Content', 'Dashboard', 'Pages', 'Services', 'Case Studies', 'Insights', 'Media',
            'Operations', 'Leads',
            'Administration', 'Users &amp; Roles', 'Site Settings',
        ], escape: false);
});

it('shows a Content Editor only the Content section', function () {
    $this->actingAs(userWithRole(Role::ContentEditor))
        ->get('/')
        ->assertOk()
        ->assertSeeInOrder(['Content', 'Dashboard', 'Pages', 'Services', 'Case Studies', 'Insights', 'Media'])
        ->assertDontSee('Operations')
        ->assertDontSee('Leads')
        ->assertDontSee('Administration')
        ->assertDontSee('Site Settings');
});

it('shows a Lead Manager the dashboard and leads only', function () {
    $this->actingAs(userWithRole(Role::LeadManager))
        ->get('/')
        ->assertOk()
        ->assertSeeInOrder(['Dashboard', 'Operations', 'Leads'])
        ->assertDontSee('Case Studies')
        ->assertDontSee('Administration');
});

it('marks the current page in the sidebar', function () {
    $this->actingAs(userWithRole(Role::Administrator))
        ->get('/')
        ->assertSee('<a class="side-item is-active" href="'.route('dashboard').'" aria-current="page">', escape: false);
});

it('lists the services from the database under Services, in position order', function () {
    Service::factory()->create(['title' => 'Branding', 'position' => 2]);
    Service::factory()->create(['title' => 'Web Design', 'position' => 1]);

    $this->actingAs(userWithRole(Role::ContentEditor))
        ->get('/')
        ->assertSee('aria-label="Services sections"', escape: false)
        ->assertSeeInOrder(['<span class="sub-text">Web Design</span>', '<span class="sub-text">Branding</span>'], escape: false);
});

it('lists the twelve Site Settings tabs, with a lock on the two that need manage code', function () {
    $this->actingAs(userWithRole(Role::Administrator))
        ->get('/')
        ->assertSeeInOrder([
            'Theme &amp; colours', 'Branding &amp; type', 'Header &amp; menu', 'Footer', 'Homepage &amp; layout',
            'Buttons &amp; forms', 'Contact &amp; social', 'SEO &amp; metadata', 'Integrations', 'Status &amp; privacy',
            'Advanced', 'History &amp; backups',
        ], escape: false)
        ->assertSee('aria-label="Manage code permission"', escape: false);
});

it('shows the signed-in user on the role card', function (Role $role, string $name, string $initials) {
    $this->actingAs(userWithRole($role, ['name' => $name]))
        ->get('/')
        ->assertSee('<span class="avatar">'.$initials.'</span><span><strong>'.$name.'</strong><br><span class="muted">'.$role->label().'</span></span>', escape: false);
})->with([
    'one name' => [Role::Administrator, 'Stephanie', 'S'],
    'two names' => [Role::ContentEditor, 'Priya Ghosh', 'PG'],
    'three names' => [Role::LeadManager, 'Anna Maria Rossi', 'AR'],
]);

it('shows the top bar with the theme toggle, the website link and sign out', function () {
    config(['cms.website_url' => 'https://gigastacktechnology.in']);

    $this->actingAs(userWithRole(Role::Administrator))
        ->get('/')
        ->assertSee('Gigastack Technology CMS')
        ->assertSee('data-theme-toggle', escape: false)
        ->assertSee('href="https://gigastacktechnology.in"', escape: false)
        ->assertSee('View website')
        ->assertSee('action="'.route('sign-out').'"', escape: false)
        ->assertSee('Sign out');
});

it('greets the user by first name for the time of day in India, with their role', function (string $utc, string $greeting) {
    Carbon::setTestNow(Carbon::parse($utc, 'UTC'));

    $this->actingAs(userWithRole(Role::ContentEditor, ['name' => 'Priya Ghosh']))
        ->get('/')
        ->assertSee('<span class="eyebrow">Dashboard</span>', escape: false)
        ->assertSee('<h1 class="h2">'.$greeting.', Priya</h1>', escape: false)
        ->assertSee('Content Editor · choose where to start.');
})->with([
    'morning (09:00 IST)' => ['2026-12-10 03:30', 'Good morning'],
    'afternoon (14:00 IST)' => ['2026-12-10 08:30', 'Good afternoon'],
    'evening (20:00 IST)' => ['2026-12-10 14:30', 'Good evening'],
]);

describe('light and dark preference', function () {
    it('renders the saved theme on the page so it does not flash', function (ThemePreference $theme) {
        $this->actingAs(userWithRole(Role::Administrator, ['theme' => $theme]))
            ->get('/')
            ->assertSee('<html lang="en" data-theme="'.$theme->value.'">', escape: false);
    })->with(ThemePreference::cases());

    it('follows the system setting when nothing is saved', function () {
        $this->actingAs(userWithRole(Role::Administrator))
            ->get('/')
            ->assertSee('<html lang="en">', escape: false)
            ->assertSee('prefers-color-scheme: dark', escape: false);
    });

    it('saves the choice to the signed-in account', function () {
        $user = userWithRole(Role::ContentEditor);
        $other = userWithRole(Role::Administrator, ['theme' => ThemePreference::Light]);

        $this->actingAs($user)
            ->patchJson(route('preferences.theme'), ['theme' => 'dark'])
            ->assertNoContent();

        expect($user->fresh()->theme)->toBe(ThemePreference::Dark)
            ->and($other->fresh()->theme)->toBe(ThemePreference::Light);
    });

    it('rejects a value that is not light or dark', function (mixed $value) {
        $user = userWithRole(Role::ContentEditor);

        $this->actingAs($user)
            ->patchJson(route('preferences.theme'), ['theme' => $value])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('theme');

        expect($user->fresh()->theme)->toBeNull();
    })->with(['sepia', '', null]);

    it('does not let a guest save a preference', function () {
        $this->patchJson(route('preferences.theme'), ['theme' => 'dark'])->assertUnauthorized();
    });

    it('does not let a disabled user save a preference', function () {
        $user = userWithRole(Role::ContentEditor, ['disabled_at' => now()]);

        $this->actingAs($user)->patch(route('preferences.theme'), ['theme' => 'dark'])->assertRedirect(route('login'));

        expect($user->fresh()->theme)->toBeNull();
    });
});
