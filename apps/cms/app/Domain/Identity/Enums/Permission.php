<?php

namespace App\Domain\Identity\Enums;

/**
 * Permissions given on top of a role. `manage code` opens the Integrations scripts and Advanced CSS tabs
 * of Site Settings (PRD: Administrator, "with manage code, also custom scripts and CSS").
 */
enum Permission: string
{
    case ManageCode = 'manage code';
}
