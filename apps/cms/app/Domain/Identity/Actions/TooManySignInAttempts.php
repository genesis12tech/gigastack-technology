<?php

namespace App\Domain\Identity\Actions;

use RuntimeException;

/**
 * Five failed sign-ins in a minute for this email and IP: refused until the minute is over.
 */
final class TooManySignInAttempts extends RuntimeException
{
    public function __construct(public readonly int $seconds)
    {
        parent::__construct("Too many sign-in attempts. Try again in {$seconds} seconds.");
    }
}
