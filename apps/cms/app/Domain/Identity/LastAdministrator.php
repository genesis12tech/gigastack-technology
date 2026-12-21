<?php

namespace App\Domain\Identity;

use DomainException;

/**
 * A change that would leave no enabled Administrator (reference/cms user-edit last-admin guard).
 */
final class LastAdministrator extends DomainException
{
    public function __construct()
    {
        parent::__construct('At least one Administrator must stay enabled.');
    }
}
