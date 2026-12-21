<?php

namespace App\Domain\Leads\Actions;

use App\Domain\Leads\Models\Lead;

/**
 * Opening a lead takes its "new" dot off in the inbox (FR-C12). Its status stays as it is.
 */
final class MarkLeadRead
{
    public function handle(Lead $lead): void
    {
        if ($lead->read_at === null) {
            $lead->forceFill(['read_at' => now()])->save();
        }
    }
}
