<?php

use App\Domain\Content\Models\Service;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;
use Database\Seeders\RoleSeeder;

/**
 * C2 step 2 in a real browser: the admin shell from reference/cms dashboard, its light/dark toggle saved
 * to the account, and the collapsible sidebar groups.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);

    foreach (['Web Design', 'Web Development', 'Digital Marketing', 'Branding', 'Mobile App Development'] as $i => $title) {
        Service::factory()->create(['title' => $title, 'position' => $i + 1]);
    }

    $this->admin = tap(
        User::factory()->create(['name' => 'Stephanie', 'email' => 'stephanie@gigastacktechnology.in', 'password' => 'correct-horse-battery']),
        fn (User $user) => $user->assignRole(Role::Administrator->value),
    );
});

function signInThroughTheForm(): mixed
{
    return visit('/sign-in')
        ->type('#email', 'stephanie@gigastacktechnology.in')
        ->type('#password', 'correct-horse-battery')
        ->press('Sign in securely')
        ->assertPathIs('/');
}

it('renders the shell with no JavaScript errors or accessibility issues, in both themes', function (ThemePreference $theme) {
    $this->admin->forceFill(['theme' => $theme])->save();

    signInThroughTheForm()
        ->assertScript('document.documentElement.dataset.theme', $theme->value)
        ->assertSee('Good')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues();
})->with(ThemePreference::cases());

it('switches theme from the top bar, saves it to the account and keeps it after a reload', function () {
    $page = signInThroughTheForm();
    $page->script('localStorage.removeItem("gigastack-technology-theme")');

    $start = $page->script('document.documentElement.getAttribute("data-theme")');
    $next = $start === 'dark' ? 'light' : 'dark';

    $page->click('[data-theme-toggle]')
        ->assertScript('document.documentElement.dataset.theme', $next)
        ->assertAttribute('[data-theme-toggle]', 'aria-pressed', $next === 'dark' ? 'true' : 'false')
        ->assertAttribute('[data-theme-toggle]', 'aria-label', $next === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');

    $page->wait(0.5);
    expect($this->admin->fresh()->theme)->toBe(ThemePreference::from($next));

    $page->script('localStorage.removeItem("gigastack-technology-theme")');
    $page->navigate('/')->assertScript('document.documentElement.dataset.theme', $next);
});

it('opens and closes the Services group', function () {
    $page = signInThroughTheForm();
    $page->script('localStorage.removeItem("gigastack-technology-side-services")');

    $page->navigate('/')
        ->assertAttribute('[aria-controls="sub-services"]', 'aria-expanded', 'false')
        ->assertAttribute('[aria-controls="sub-services"]', 'aria-label', 'Show Services sections')
        ->assertMissing('#sub-services')
        ->click('[aria-controls="sub-services"]')
        ->assertAttribute('[aria-controls="sub-services"]', 'aria-expanded', 'true')
        ->assertAttribute('[aria-controls="sub-services"]', 'aria-label', 'Hide Services sections')
        ->assertVisible('#sub-services')
        ->assertSee('Mobile App Development');

    $page->navigate('/')->assertAttribute('[aria-controls="sub-services"]', 'aria-expanded', 'true');

    $page->click('[aria-controls="sub-services"]')
        ->assertAttribute('[aria-controls="sub-services"]', 'aria-expanded', 'false')
        ->assertMissing('#sub-services');
});

it('signs out from the top bar', function () {
    signInThroughTheForm()
        ->click('Sign out')
        ->assertPathIs('/sign-in');

    $this->assertGuest();
});

it('takes 1440 screenshots in both themes for comparison with the reference dashboard', function (ThemePreference $theme) {
    $this->admin->forceFill(['theme' => $theme])->save();

    signInThroughTheForm()
        ->resize(1440, 1024)
        ->assertScript('document.documentElement.dataset.theme', $theme->value)
        ->screenshot(filename: 'admin-shell-'.$theme->value);
})->with(ThemePreference::cases());
