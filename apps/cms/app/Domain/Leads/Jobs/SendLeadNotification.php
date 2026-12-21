<?php

namespace App\Domain\Leads\Jobs;

use App\Domain\Identity\Enums\Role;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Notifications\NewLeadNotification;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Emails a new lead to the enabled Administrators and Lead Managers (FR-C12). While sending fails the
 * lead is marked, so its detail shows "Notification email not delivered — retrying."; the queue
 * retries with backoff, and a delivery clears the mark.
 */
final class SendLeadNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [60, 300, 900, 3600];

    public function __construct(public Lead $lead) {}

    public function handle(): void
    {
        $recipients = User::query()
            ->role([Role::Administrator->value, Role::LeadManager->value])
            ->whereNull('disabled_at')
            ->get();

        try {
            Notification::send($recipients, new NewLeadNotification($this->lead));
        } catch (Throwable $e) {
            $this->lead->forceFill(['notification_failed_at' => $this->lead->notification_failed_at ?? now()])->save();

            throw $e;
        }

        if ($this->lead->notification_failed_at !== null) {
            $this->lead->forceFill(['notification_failed_at' => null])->save();
        }
    }
}
