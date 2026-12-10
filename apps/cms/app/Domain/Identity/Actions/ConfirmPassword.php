<?php

namespace App\Domain\Identity\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Re-confirms the signed-in user's password before a role or access change (reference/cms user-edit,
 * "Confirm it’s you"). A right password sets Laravel's password.confirm marker in the session, so neither
 * this nor the password.confirm middleware asks again for auth.password_timeout seconds (900).
 */
final class ConfirmPassword
{
    public const int MAX_ATTEMPTS = 5;

    public const int DECAY_SECONDS = 60;

    /**
     * @throws TooManyPasswordConfirmations
     */
    public function __invoke(User $user, string $password, string $ip): bool
    {
        $key = self::throttleKey($user, $ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw new TooManyPasswordConfirmations(RateLimiter::availableIn($key));
        }

        if (! Hash::check($password, $user->getAuthPassword())) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            return false;
        }

        RateLimiter::clear($key);
        session()->passwordConfirmed();

        return true;
    }

    /**
     * Whether the password was confirmed within auth.password_timeout seconds.
     */
    public static function isFresh(): bool
    {
        $confirmedAt = (int) session('auth.password_confirmed_at', 0);

        return $confirmedAt > 0 && now()->getTimestamp() - $confirmedAt < (int) config('auth.password_timeout', 900);
    }

    public static function throttleKey(User $user, string $ip): string
    {
        return 'confirm-password:'.$user->getKey().'|'.$ip;
    }
}
