<?php

namespace App\Domain\Identity\Enums;

/**
 * What an API token may do (FR-A03). Checked by the `abilities` route middleware.
 */
enum ApiAbility: string
{
    case ContentRead = 'content:read';
    case EnquiriesCreate = 'enquiries:create';
}
