<?php

namespace App\Domain\Settings\Policies;

use App\Domain\Identity\Enums\Area;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Site Settings: Administrators. The Integrations scripts and Advanced CSS also need `manage code`.
 */
final class SiteSettingsPolicy
{
    public function viewAny(User $user): Response
    {
        return Area::Administration->authorize($user);
    }

    public function update(User $user): Response
    {
        return Area::Administration->authorize($user);
    }

    public function publish(User $user): Response
    {
        return Area::Administration->authorize($user);
    }

    public function restore(User $user): Response
    {
        return Area::Administration->authorize($user);
    }

    public function export(User $user): Response
    {
        return Area::Administration->authorize($user);
    }

    public function import(User $user): Response
    {
        return Area::Administration->authorize($user);
    }

    public function manageCode(User $user): Response
    {
        // Both: an Administrator, and the permission. Either way the refusal names scripts and CSS.
        return Area::Administration->allows($user) ? Area::Code->authorize($user) : Response::deny(Area::Code->restrictedMessage(), Area::Code->value);
    }
}
