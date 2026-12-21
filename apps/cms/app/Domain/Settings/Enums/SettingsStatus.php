<?php

namespace App\Domain\Settings\Enums;

/**
 * A site settings version (FR-C15): the one draft, the one published, or an earlier published one.
 */
enum SettingsStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
