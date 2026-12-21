<?php

use App\Domain\Identity\Actions\InviteUser;
use App\Domain\Identity\Enums\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;

/**
 * C6 in a real browser: the invite link's set-password page in the sign-in layout, both themes, and its
 * expired state.
 */
beforeEach(function () {
    Notification::fake();
    $this->seed(RoleSeeder::class);
    $admin = tap(User::factory()->create(['name' => 'Stephanie']), fn (User $user) => $user->assignRole(Role::Administrator->value));
    $this->arjun = app(InviteUser::class)->handle('Arjun Rao', 'arjun@example.com', Role::ContentEditor, $admin);
    $this->link = str_replace(url('/'), '', InviteUser::link($this->arjun)); // the browser server has its own address
});

it('sets a password from the invite link', function (string $theme) {
    $page = $theme === 'dark' ? visit($this->link)->inDarkMode() : visit($this->link)->inLightMode();

    $page->resize(1440, 1024)
        ->assertTitle('Set your password · Gigastack Technology CMS')
        ->assertSee('Set your password')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'set-password-'.$theme)
        ->type('#password', 'short')
        ->type('#password_confirmation', 'short')
        ->press('Set password')
        ->assertSeeIn('#password-err', 'Use at least 12 characters.')
        ->type('#password', 'a-long-new-password')
        ->type('#password_confirmation', 'a-long-new-password')
        ->press('Set password')
        ->assertPathIs('/');

    expect($this->arjun->fresh()->invite_accepted_at)->not->toBeNull();
})->with(['light', 'dark']);

it('explains an expired link', function () {
    $this->travel(49)->hours();

    visit($this->link)->resize(1440, 1024)
        ->assertSee('This link has expired. Ask an Administrator to send a new invite.')
        ->assertMissing('#password')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'set-password-expired');
});
