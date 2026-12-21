<?php

namespace App\Domain\Settings\Exceptions;

use RuntimeException;

/**
 * The draft can't be published yet: failing contrast, a custom CSS problem or a field problem (FR-C15, FR-C16).
 * Nothing was changed.
 */
final class SettingsPublishBlocked extends RuntimeException
{
    /**
     * @param  list<array{tab: string, field: ?string, message: string}>  $problems
     */
    public function __construct(public readonly array $problems)
    {
        parent::__construct(count($problems) === 1 ? 'Fix 1 problem before publishing.' : 'Fix '.count($problems).' problems before publishing.');
    }
}
