<?php

namespace App\Domain\Leads\Actions;

use App\Domain\Leads\Enums\LeadStatus;
use App\Domain\Leads\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * "Save changes" on a lead (reference/cms lead-detail, FR-C12): the status, and a note appended to the
 * lead's notes, which are never changed or deleted. The note carries the key of the save that wrote it, so
 * "Retry safely" after a lost answer adds it once.
 */
final class UpdateLead
{
    public function handle(Lead $lead, LeadStatus $status, string $note, string $clientKey, User $by): void
    {
        DB::transaction(function () use ($lead, $status, $note, $clientKey, $by): void {
            $from = $lead->status;
            if ($from !== $status) {
                $lead->forceFill(['status' => $status, 'status_changed_at' => now()])->save();
                activity()->performedOn($lead)->causedBy($by)->event('status changed')
                    ->withProperties(['from' => $from->value, 'to' => $status->value])
                    ->log('Status changed from '.$from->label().' to '.$status->label());
            }

            $body = trim($note);
            if ($body !== '' && ! $lead->notes()->where('client_key', $clientKey)->exists()) {
                $lead->notes()->create(['user_id' => $by->getKey(), 'body' => $body, 'client_key' => $clientKey]);
            }
        });
    }
}
