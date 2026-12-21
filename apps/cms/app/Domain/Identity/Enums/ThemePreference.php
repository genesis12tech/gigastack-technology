<?php

namespace App\Domain\Identity\Enums;

/**
 * The admin light/dark choice a user saves with the top-bar toggle. No saved value means the CMS
 * follows the device's setting (prefers-color-scheme), as the reference does.
 */
enum ThemePreference: string
{
    case Light = 'light';
    case Dark = 'dark';
}
