<?php

namespace App\Livewire\Auth;

use App\Domain\Identity\Actions\SignIn as SignInAction;
use App\Domain\Identity\Actions\TooManySignInAttempts;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Sign-in screen (reference/cms sign-in, signing and error states). Thin: validates the two fields
 * and calls the SignIn action. Show password and the Caps Lock hint run in the browser (Alpine).
 */
#[Layout('components.layouts.auth')]
#[Title('Sign in · Gigastack Technology CMS')]
final class SignIn extends Component
{
    public const string FAILED = 'Sign-in failed. Check your details and try again.';

    public const string LOCKED = 'Too many attempts.';

    public string $email = '';

    public string $password = '';

    /** The alert title after a failed attempt, or null. */
    #[Locked]
    public ?string $error = null;

    /** Seconds until the form unlocks after too many attempts. */
    #[Locked]
    public int $lockedFor = 0;

    #[Locked]
    public bool $signedIn = false;

    /** Bumped on every submit so field state in the browser starts afresh. */
    #[Locked]
    public int $attempt = 0;

    public function signIn(SignInAction $signIn): void
    {
        $this->attempt++;
        $this->error = null;
        $this->lockedFor = 0;

        $this->validate(
            ['email' => ['required', 'string'], 'password' => ['required', 'string']],
            ['email.required' => 'Enter your email address.', 'password.required' => 'Enter your password.'],
        );

        try {
            $signedIn = $signIn->handle($this->email, $this->password, (string) request()->ip());
        } catch (TooManySignInAttempts $e) {
            $this->password = '';
            $this->error = self::LOCKED;
            $this->lockedFor = $e->seconds;

            return;
        }

        if (! $signedIn) {
            $this->password = '';
            $this->error = self::FAILED;

            return;
        }

        $this->signedIn = true;
        $this->redirectIntended(route('dashboard'));
    }

    public function render(): View
    {
        return view('livewire.auth.sign-in');
    }
}
