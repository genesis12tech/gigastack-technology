<?php

namespace App\Domain\Identity\Actions;

use RuntimeException;

/**
 * Five wrong passwords in a minute while confirming: the next try waits.
 */
final class TooManyPasswordConfirmations extends RuntimeException
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct('Too many password confirmations.');
    }
}
