<?php

namespace App\Domain\Leads\Notifications;

use App\Domain\Leads\Models\Lead;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The email a new lead sends the team (FR-C12). New copy, listed in the C6 PR.
 */
final class NewLeadNotification extends Notification
{
    public function __construct(public Lead $lead) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $from = $this->lead->company !== null && $this->lead->company !== '' ? "{$this->lead->name} ({$this->lead->company})" : $this->lead->name;

        return (new MailMessage)
            ->subject("New lead {$this->lead->reference} · {$this->lead->serviceLabel()}")
            ->line("{$from} sent an enquiry from ".($this->lead->source_page ?? '/').'.')
            ->line($this->lead->message)
            ->action('Open lead', url('leads/'.rawurlencode($this->lead->reference)));
    }
}
