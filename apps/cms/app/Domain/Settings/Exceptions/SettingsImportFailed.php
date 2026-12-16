<?php

namespace App\Domain\Settings\Exceptions;

use RuntimeException;

/**
 * A settings file that can't be imported (FR-C15), with every reason; nothing was changed.
 */
final class SettingsImportFailed extends RuntimeException
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('This file can’t be imported');
    }
}
