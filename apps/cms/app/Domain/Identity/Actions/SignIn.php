<?php

namespace App\Domain\Identity\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Signs a CMS user in. Every failure looks the same to the caller (wrong password, unknown email,
 * disabled account) and counts towards a limit of 5 a minute per email and IP; the session guard's
 * timebox keeps the response time from telling them apart. A successful sign-in clears the count,
 * regenerates the session and records the time.
 */
final class SignIn
{
    public const int MAX_ATTEMPTS = 5;

    public const int DECAY_SECONDS = 60;

    /**
     * @return bool Whether the user is now signed in.
     *
     * @throws TooManySignInAttempts
     */
    public function handle(string $email, string $password, string $ip): bool
    {
        $email = Str::lower(trim($email));
        $key = self::throttleKey($email, $ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw new TooManySignInAttempts(RateLimiter::availableIn($key));
        }

        $signedIn = Auth::attemptWhen(
            ['email' => $email, 'password' => $password],
            fn (User $user): bool => $user->disabled_at === null,
        );

        if (! $signedIn) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            return false;
        }

        RateLimiter::clear($key);
        session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $user->forceFill(['last_sign_in_at' => now()])->save();

        return true;
    }

    public static function throttleKey(string $email, string $ip): string
    {
        return 'sign-in:'.hash('sha256', Str::lower(trim($email)).'|'.$ip);
    }
}
