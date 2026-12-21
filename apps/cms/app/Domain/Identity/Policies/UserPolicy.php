<?php

namespace App\Domain\Identity\Policies;

use App\Domain\Identity\Enums\Area;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Users & Roles: Administrators only, and nobody disables their own account or changes their own role.
 */
final class UserPolicy
{
    public function viewAny(User $user): Response
    {
        return Area::Administration->authorize($user);
    }

    public function view(User $user, User $other): Response
    {
        return Area::Administration->authorize($user);
    }

    public function create(User $user): Response
    {
        return Area::Administration->authorize($user);
    }

    public function update(User $user, User $other): Response
    {
        return Area::Administration->authorize($user);
    }

    public function changeRole(User $user, User $other): Response
    {
        return $user->is($other) ? Response::deny('You can’t change your own role.') : Area::Administration->authorize($user);
    }

    public function disable(User $user, User $other): Response
    {
        return $user->is($other) ? Response::deny('You can’t disable your own account.') : Area::Administration->authorize($user);
    }

    public function enable(User $user, User $other): Response
    {
        return Area::Administration->authorize($user);
    }
}
