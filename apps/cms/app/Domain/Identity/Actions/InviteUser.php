<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Notifications\InviteNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Add user (reference/cms user-edit "#new", FR-C14): creates the account with a random password nobody
 * knows and emails a signed set-password link that lasts 48 hours. Inviting someone whose invite is still
 * unaccepted sends a fresh one; the link carries invited_at, so the old link stops working.
 */
final class InviteUser
{
    public function handle(string $name, string $email, Role $role, User $by): User
    {
        $name = trim($name);
        $email = mb_strtolower(trim($email));

        $user = DB::transaction(function () use ($name, $email, $role, $by): User {
            /** @var User|null $existing */
            $existing = User::query()->where('email', $email)->whereNull('invite_accepted_at')->whereNotNull('invited_at')->lockForUpdate()->first();
            $user = $existing ?? new User;

            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => Str::password(40),
                'email_verified_at' => null,
                'disabled_at' => null,
                'invited_at' => now()->startOfSecond(), // as stored: MySQL rounds fractions, and the link carries this second
                'invited_by' => $by->getKey(),
                'invite_accepted_at' => null,
            ])->save();
            $user->syncRoles([$role->value]);

            activity()->performedOn($user)->causedBy($by)->event('invited')->log('Invited as '.$role->label().' by '.$by->name);

            return $user;
        });

        $user->notify(new InviteNotification(self::link($user), $by->name, $role));

        return $user;
    }

    /**
     * The set-password link for the user's current invite.
     */
    public static function link(User $user): string
    {
        // The path is signed, not the host, so the link works on whichever address serves the CMS.
        return url(URL::temporarySignedRoute('invite.accept', now()->addHours(48), [
            'user' => $user->getKey(),
            'v' => $user->invited_at?->getTimestamp() ?? 0,
        ], absolute: false));
    }
}
