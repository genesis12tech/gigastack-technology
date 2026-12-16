<?php

namespace App\Domain\Settings\Exceptions;

use RuntimeException;

/**
 * Someone saved the draft after this person opened it; their save would overwrite it.
 */
final class StaleSettings extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Someone else changed these settings. Reload to see their changes.');
    }
}
