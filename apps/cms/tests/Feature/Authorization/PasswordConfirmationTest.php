<?php

use App\Domain\Identity\Actions\ConfirmPassword;
use App\Domain\Identity\Enums\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\Livewire\RoleChangeStandIn;

/**
 * Role and access changes need the password again, at most every 15 minutes (reference/cms user-edit
 * "Confirm it’s you"; Laravel's password.confirm session marker and auth.password_timeout = 900).
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = tap(User::factory()->create(['password' => 'correct-horse-battery']), fn (User $user) => $user->assignRole(Role::Administrator->value));
    $this->actingAs($this->admin);
});

it('waits 900 seconds before asking again', function () {
    expect(config('auth.password_timeout'))->toBe(900);
});

it('asks for the password before a role change, and makes the change once it is right', function () {
    Livewire::test(RoleChangeStandIn::class)
        ->call('changeRole', 'administrator')
        ->assertDispatched('open-reauth')
        ->assertSet('role', 'content_editor')
        ->set('confirmablePassword', 'correct-horse-battery')
        ->call('confirmPassword')
        ->assertHasNoErrors()
        ->assertDispatched('close-reauth')
        ->assertSet('role', 'administrator')
        ->assertSet('confirmablePassword', '');

    expect(session('auth.password_confirmed_at'))->toBeInt();
});

it('does not ask again within 15 minutes', function () {
    session()->passwordConfirmed();
    $this->travel(899)->seconds();

    Livewire::test(RoleChangeStandIn::class)
        ->call('changeRole', 'administrator')
        ->assertNotDispatched('open-reauth')
        ->assertSet('role', 'administrator');
});

it('asks again after 15 minutes', function () {
    session()->passwordConfirmed();
    $this->travel(901)->seconds();

    Livewire::test(RoleChangeStandIn::class)
        ->call('changeRole', 'administrator')
        ->assertDispatched('open-reauth')
        ->assertSet('role', 'content_editor');
});

it('asks for a password left empty, as the reference does', function () {
    Livewire::test(RoleChangeStandIn::class)
        ->call('changeRole', 'administrator')
        ->call('confirmPassword')
        ->assertHasErrors(['confirmablePassword' => 'Enter your password.'])
        ->assertSet('role', 'content_editor');
});

it('refuses a wrong password and keeps the change waiting', function () {
    Livewire::test(RoleChangeStandIn::class)
        ->call('changeRole', 'administrator')
        ->set('confirmablePassword', 'wrong')
        ->call('confirmPassword')
        ->assertHasErrors(['confirmablePassword' => 'That password isn’t right. Try again.'])
        ->assertDispatched('reauth-failed')
        ->assertSet('role', 'content_editor')
        ->set('confirmablePassword', 'correct-horse-battery')
        ->call('confirmPassword')
        ->assertSet('role', 'administrator');

    expect(session('auth.password_confirmed_at'))->toBeInt();
});

it('stops guessing after 5 wrong passwords in a minute, even with the right one', function () {
    $component = Livewire::test(RoleChangeStandIn::class)->call('changeRole', 'administrator');

    foreach (range(1, 5) as $attempt) {
        $component->set('confirmablePassword', 'wrong')->call('confirmPassword');
    }

    $component->set('confirmablePassword', 'correct-horse-battery')
        ->call('confirmPassword')
        ->assertHasErrors(['confirmablePassword' => 'Too many attempts. Try again in a minute.'])
        ->assertSet('role', 'content_editor');

    RateLimiter::clear(ConfirmPassword::throttleKey($this->admin, '127.0.0.1'));
});

it('drops the waiting change on Cancel', function () {
    Livewire::test(RoleChangeStandIn::class)
        ->call('changeRole', 'administrator')
        ->call('cancelPasswordConfirmation')
        ->set('confirmablePassword', 'correct-horse-battery')
        ->call('confirmPassword')
        ->assertSet('role', 'content_editor')
        ->assertSet('changes', 0);
});

it('does not let the browser choose what runs after confirming', function () {
    Livewire::test(RoleChangeStandIn::class)
        ->call('changeRole', 'administrator')
        ->set('pendingConfirmation', ['applyRole', ['administrator']]);
})->throws(CannotUpdateLockedPropertyException::class);

it('refuses to hold back a public method, which the browser could call directly', function () {
    Livewire::test(RoleChangeStandIn::class)->call('sneakPublic');
})->throws(LogicException::class, 'must not be public');

it('renders the reference dialog, hidden until needed', function () {
    Livewire::test(RoleChangeStandIn::class)
        ->assertSeeHtml('<div class="dialog-layer" id="reauth" hidden')
        ->assertSeeHtml('<form class="dialog dialog-sm" role="dialog" aria-modal="true" aria-labelledby="ra-title" id="reauth-form" novalidate')
        ->assertSeeHtml('<h2 class="h3" id="ra-title">Confirm it’s you</h2><p class="muted">Changes to roles and access need your password. You won’t be asked again for 15 minutes.</p>')
        ->assertSeeHtml('<label class="label" for="ra-pass">Your password</label><label class="input"><input id="ra-pass" type="password" autocomplete="current-password" aria-describedby="ra-pass-err"')
        ->assertSeeHtml('<span class="error-text" id="ra-pass-err" hidden>')
        ->assertSeeHtml('<button class="btn btn-secondary" type="button" id="ra-cancel"')
        ->assertSeeHtml('>Cancel</button><button class="btn btn-primary" type="submit">Confirm</button></div></form></div>');
});

it('shows the error under the field', function () {
    Livewire::test(RoleChangeStandIn::class)
        ->call('changeRole', 'administrator')
        ->set('confirmablePassword', 'wrong')
        ->call('confirmPassword')
        ->assertSeeHtml('<label class="input is-error"><input id="ra-pass" type="password" autocomplete="current-password" aria-describedby="ra-pass-err" aria-invalid="true"')
        ->assertSeeHtml('<span class="error-text" id="ra-pass-err">')
        ->assertSeeHtml('<span>That password isn’t right. Try again.</span></span>');
});

it('shows only the latest problem with the password', function () {
    $component = Livewire::test(RoleChangeStandIn::class)
        ->call('changeRole', 'administrator')
        ->call('confirmPassword')
        ->set('confirmablePassword', 'wrong')
        ->call('confirmPassword');

    expect($component->errors()->get('confirmablePassword'))->toBe(['That password isn’t right. Try again.']);
});
