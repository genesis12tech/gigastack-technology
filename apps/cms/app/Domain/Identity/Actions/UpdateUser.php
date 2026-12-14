<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\LastAdministrator;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Saves the user form (reference/cms user-edit, FR-C14). Nobody disables or demotes themselves; one
 * Administrator always stays enabled (the enabled Administrators are locked while that is checked, so two
 * Administrators removing each other at once cannot both succeed). Removed access applies now: disabling,
 * or a role change away from Administrator, signs the user out everywhere. A new email address is
 * unverified until the link sent to it is followed. Each change is recorded with who made it.
 */
final class UpdateUser
{
    public function __construct(private readonly SignOutEverywhere $signOut) {}

    public function handle(User $user, string $name, string $email, Role $role, bool $enabled, User $by): void
    {
        $name = trim($name);
        $email = mb_strtolower(trim($email));

        $emailChanged = DB::transaction(function () use ($user, $name, $email, $role, $enabled, $by): bool {
            /** @var User $current */
            $current = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $from = $current->cmsRole();
            $wasEnabled = $current->disabled_at === null;
            $roleChanged = $from !== $role;
            $enabledChanged = $wasEnabled !== $enabled;

            if ($by->is($current) && $enabledChanged && ! $enabled) {
                throw new DomainException('You can’t disable your own account.');
            }

            if ($by->is($current) && $roleChanged) {
                throw new DomainException('You can’t change your own role.');
            }

            if ($from === Role::Administrator && $wasEnabled && ($role !== Role::Administrator || ! $enabled)
                && self::otherEnabledAdministrators($current, lock: true) === 0) {
                throw new LastAdministrator;
            }

            $emailChanged = $current->email !== $email;
            $detailsChanged = $emailChanged || $current->name !== $name;

            $current->forceFill([
                'name' => $name,
                'email' => $email,
                'email_verified_at' => $emailChanged ? null : $current->email_verified_at,
                'disabled_at' => $enabled ? null : ($current->disabled_at ?? now()),
            ])->save();

            if ($roleChanged) {
                $current->syncRoles([$role->value]);
                $this->log($current, $by, 'role changed', 'Role changed from '.($from?->label() ?? 'no role').' to '.$role->label().' by '.$by->name.($role === Role::Administrator ? '' : ' · signed out of all sessions'));
            }

            if ($enabledChanged) {
                $this->log($current, $by, $enabled ? 'enabled' : 'disabled', $enabled ? 'Enabled by '.$by->name : 'Disabled by '.$by->name.' · signed out of all sessions');
            }

            if ($detailsChanged) {
                $this->log($current, $by, 'updated', 'Details updated by '.$by->name.($emailChanged ? ' · verification sent to the new email' : ''));
            }

            if (($enabledChanged && ! $enabled) || ($roleChanged && $role !== Role::Administrator)) {
                $this->signOut->handle($current);
            }

            return $emailChanged;
        });

        $user->refresh();
        $user->unsetRelation('roles');

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }
    }

    /**
     * Whether saving this role and access would leave no enabled Administrator: for the form, before it asks
     * to confirm anything. handle() checks again under a lock.
     */
    public static function wouldLeaveNoAdministrator(User $user, Role $role, bool $enabled): bool
    {
        return $user->cmsRole() === Role::Administrator && $user->disabled_at === null
            && ($role !== Role::Administrator || ! $enabled)
            && self::otherEnabledAdministrators($user) === 0;
    }

    private static function otherEnabledAdministrators(User $user, bool $lock = false): int
    {
        $query = User::role(Role::Administrator->value)->whereNull('disabled_at')->whereKeyNot($user->getKey());

        return $lock ? $query->lockForUpdate()->count() : $query->count();
    }

    private function log(User $user, User $by, string $event, string $text): void
    {
        activity()->performedOn($user)->causedBy($by)->event($event)->log($text);
    }
}
