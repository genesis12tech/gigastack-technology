<?php

use App\Domain\Identity\Actions\SignIn as SignInAction;
use App\Domain\Identity\Actions\TooManySignInAttempts;
use App\Livewire\Auth\SignIn;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * C2 step 1: sign-in (reference/cms sign-in, signing and error states). One generic message for every
 * failure, 5 attempts a minute per email and IP, a fresh session on success, disabled users refused.
 */
const FAILED = 'Sign-in failed. Check your details and try again.';

beforeEach(function () {
    $this->user = User::factory()->create([
        'email' => 'neha@gigastacktechnology.in',
        'password' => 'correct-horse-battery',
    ]);
});

function signIn(string $email, string $password): Testable
{
    return Livewire::test(SignIn::class)
        ->set('email', $email)
        ->set('password', $password)
        ->call('signIn');
}

it('shows the reference sign-in screen to guests', function () {
    $this->get('/sign-in')
        ->assertOk()
        ->assertSee('<title>Sign in · Gigastack Technology CMS</title>', false)
        ->assertSeeInOrder(['Gigastack Technology CMS', 'Authorized users only', 'Innovate. Create.', 'Elevate.'])
        ->assertSeeInOrder(['Sign in', 'Email', 'Password', 'Sign in securely', 'Forgotten your password? Ask an Administrator to reset it.'])
        ->assertSee('autocomplete="username"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('aria-label="Show password"', false)
        ->assertSee('Caps Lock is on');
});

it('sends guests to sign in and signed-in users away from it', function () {
    $this->get('/')->assertRedirect('/sign-in');

    $this->actingAs($this->user)->get('/sign-in')->assertRedirect('/');
});

it('asks for both fields with the reference messages', function () {
    Livewire::test(SignIn::class)
        ->call('signIn')
        ->assertHasErrors(['email' => 'Enter your email address.', 'password' => 'Enter your password.']);

    expect(Auth::check())->toBeFalse();
});

it('signs in, starts a fresh session and records the sign-in', function () {
    $this->freezeSecond();
    $before = session()->getId();

    signIn(' Neha@GigastackTechnology.in ', 'correct-horse-battery')
        ->assertHasNoErrors()
        ->assertSet('signedIn', true)
        ->assertRedirect('/');

    expect(Auth::id())->toBe($this->user->id)
        ->and(session()->getId())->not->toBe($before)
        ->and($this->user->fresh()->last_sign_in_at?->equalTo(now()))->toBeTrue();
});

it('returns to the page the user was going to', function () {
    session()->put('url.intended', url('/leads'));

    signIn('neha@gigastacktechnology.in', 'correct-horse-battery')->assertRedirect('/leads');
});

it('gives the same message for a wrong password, an unknown email and a disabled user', function (Closure $attempt) {
    $attempt($this)
        ->assertSet('error', FAILED)
        ->assertSet('password', '')
        ->assertSet('signedIn', false)
        ->assertNoRedirect();

    expect(Auth::check())->toBeFalse();
})->with([
    'wrong password' => [fn () => signIn('neha@gigastacktechnology.in', 'wrong-password')],
    'unknown email' => [fn () => signIn('nobody@gigastacktechnology.in', 'correct-horse-battery')],
    'disabled user' => [function ($test) {
        $test->user->forceFill(['disabled_at' => now()])->save();

        return signIn('neha@gigastacktechnology.in', 'correct-horse-battery');
    }],
]);

it('locks an email and IP for a minute after 5 failed attempts, even with the right password', function () {
    foreach (range(1, 5) as $attempt) {
        signIn('neha@gigastacktechnology.in', 'wrong-password')->assertSet('error', FAILED);
    }

    signIn('neha@gigastacktechnology.in', 'correct-horse-battery')
        ->assertSet('error', 'Too many attempts.')
        ->assertSet('lockedFor', fn (int $seconds) => $seconds > 0 && $seconds <= 60)
        ->assertNoRedirect();
    expect(Auth::check())->toBeFalse();

    $this->travel(61)->seconds();
    signIn('neha@gigastacktechnology.in', 'correct-horse-battery')->assertRedirect('/');
});

it('counts attempts per email and IP', function () {
    foreach (range(1, 5) as $attempt) {
        signIn('neha@gigastacktechnology.in', 'wrong-password');
    }

    User::factory()->create(['email' => 'priya@gigastacktechnology.in', 'password' => 'another-good-password']);
    signIn('priya@gigastacktechnology.in', 'another-good-password')->assertRedirect('/');
    Auth::logout();

    // The same email from another IP is not locked (the component passes request()->ip()).
    expect(app(SignInAction::class)->handle('neha@gigastacktechnology.in', 'correct-horse-battery', '203.0.113.9'))->toBeTrue()
        ->and(fn () => app(SignInAction::class)->handle('neha@gigastacktechnology.in', 'correct-horse-battery', '127.0.0.1'))
        ->toThrow(TooManySignInAttempts::class);
});

it('clears the count after a successful sign-in', function () {
    foreach (range(1, 4) as $attempt) {
        signIn('neha@gigastacktechnology.in', 'wrong-password');
    }
    signIn('neha@gigastacktechnology.in', 'correct-horse-battery')->assertRedirect('/');
    Auth::logout();

    foreach (range(1, 4) as $attempt) {
        signIn('neha@gigastacktechnology.in', 'wrong-password')->assertSet('error', FAILED);
    }
});

it('signs out, ending the session', function () {
    $this->actingAs($this->user);

    $this->post('/sign-out')->assertRedirect('/sign-in');

    $this->assertGuest();
});

it('signs out a user who is disabled while signed in', function () {
    $this->actingAs($this->user)->get('/')->assertOk();

    $this->user->forceFill(['disabled_at' => now()])->save();

    $this->get('/')->assertRedirect('/sign-in');
    $this->assertGuest();
});

it('has no register, forgotten-password or reset routes', function () {
    $uris = collect(Route::getRoutes()->getRoutes())->map->uri()->implode(' ');

    expect($uris)->not->toMatch('/register|forgot|password\/reset|reset-password/');
    $this->get('/register')->assertNotFound();
    $this->get('/forgot-password')->assertNotFound();
});
