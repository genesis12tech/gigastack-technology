<?php

namespace App\Domain\Identity;

use DomainException;

/**
 * An invite link that no longer works: already used, replaced by a newer invite, or for a disabled account.
 */
final class InvalidInvite extends DomainException
{
    public function __construct()
    {
        parent::__construct('This link has expired. Ask an Administrator to send a new invite.');
    }
}
