<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;

/**
 * Saves the admin light/dark choice to the user's account, so it follows them to any device.
 */
final class SaveThemePreference
{
    public function handle(User $user, ThemePreference $theme): void
    {
        $user->theme = $theme;
        $user->save();
    }
}
