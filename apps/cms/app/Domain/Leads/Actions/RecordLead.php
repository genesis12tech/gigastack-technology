<?php

namespace App\Domain\Leads\Actions;

use App\Domain\Leads\Enums\LeadStatus;
use App\Domain\Leads\Jobs\SendLeadNotification;
use App\Domain\Leads\Models\Lead;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Records an enquiry from the website as a lead (FR-C12; C8's createEnquiry calls this). The same
 * idempotency key returns the lead it already made, without a new reference or a second email. The team
 * is emailed from the queue once the lead is saved.
 */
final class RecordLead
{
    public function __construct(private readonly NextLeadReference $references) {}

    /**
     * @param  array{name: string, email: string, company: ?string, phone: ?string, city: ?string, budget: ?string, service: string, message: string, sourcePage: ?string}  $enquiry
     */
    public function handle(array $enquiry, string $idempotencyKey): Lead
    {
        $existing = Lead::query()->where('idempotency_key', $idempotencyKey)->first();
        if ($existing !== null) {
            return $existing;
        }

        try {
            $lead = DB::transaction(fn (): Lead => Lead::query()->create([
                'reference' => $this->references->handle(),
                'status' => LeadStatus::New,
                'status_changed_at' => now(),
                'name' => $enquiry['name'],
                'email' => $enquiry['email'],
                'company' => $enquiry['company'],
                'phone' => $enquiry['phone'],
                'city' => $enquiry['city'],
                'budget' => $enquiry['budget'],
                'service' => $enquiry['service'],
                'message' => $enquiry['message'],
                'source_page' => $enquiry['sourcePage'],
                'idempotency_key' => $idempotencyKey,
            ]));
        } catch (UniqueConstraintViolationException $e) {
            // A concurrent request with the same key saved the lead between our check and our insert: it is
            // the one that notifies the team, so return its lead and send nothing.
            return Lead::query()->where('idempotency_key', $idempotencyKey)->first() ?? throw $e;
        }

        SendLeadNotification::dispatch($lead)->afterCommit();

        return $lead;
    }
}
