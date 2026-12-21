<?php

namespace App\Domain\Identity\Notifications;

use App\Domain\Identity\Enums\Role;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The invite email (FR-C14): who added you, as what, and the 48-hour set-password link.
 */
final class InviteNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $url, public readonly string $inviter, public readonly Role $role)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('You’re invited to the Gigastack Technology CMS')
            ->line($this->inviter.' added you as '.$this->role->label().'. Set your password to sign in.')
            ->action('Set password', $this->url)
            ->line('This link expires in 48 hours.');
    }
}
