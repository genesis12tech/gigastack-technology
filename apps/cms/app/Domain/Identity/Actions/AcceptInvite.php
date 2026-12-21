<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\InvalidInvite;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The invitee sets their password (FR-C14). Works once, for the latest invite, on an enabled account; the
 * email address is verified by following the link.
 */
final class AcceptInvite
{
    public function handle(User $user, int $version, string $password): void
    {
        DB::transaction(function () use ($user, $version, $password): void {
            /** @var User $current */
            $current = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if (! self::isOpen($current, $version)) {
                throw new InvalidInvite;
            }

            $current->forceFill([
                'password' => $password,
                'invite_accepted_at' => now(),
                'email_verified_at' => $current->email_verified_at ?? now(),
            ])->save();

            activity()->performedOn($current)->causedBy($current)->event('accepted')->log('Accepted invite and set password');
        });

        $user->refresh();
    }

    /**
     * Whether this invite version can still be accepted.
     */
    public static function isOpen(User $user, int $version): bool
    {
        return $user->invited_at !== null
            && $user->invite_accepted_at === null
            && $user->disabled_at === null
            && $user->invited_at->getTimestamp() === $version;
    }
}
