<?php

namespace App\Domain\Leads\Models;

use App\Domain\Leads\Enums\LeadBudget;
use App\Domain\Leads\Enums\LeadService;
use App\Domain\Leads\Enums\LeadStatus;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A lead (FR-C12) from an enquiry; fields as EnquiryRequest in the contract.
 *
 * @property string $reference
 * @property LeadStatus $status
 * @property string $service
 * @property ?string $budget
 * @property ?string $company
 * @property ?string $source_page
 * @property string $message
 * @property string $name
 * @property ?Carbon $notification_failed_at
 */
#[Fillable([
    'reference', 'status', 'status_changed_at', 'name', 'email', 'company', 'phone', 'city', 'budget', 'service', 'message',
    'source_page', 'idempotency_key', 'read_at',
])]
#[UseFactory(LeadFactory::class)]
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LeadStatus::class,
            'read_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'notification_failed_at' => 'datetime',
        ];
    }

    /**
     * Whether the notification email is failing (the queue is retrying it): the email-notice state.
     */
    public function notificationFailed(): bool
    {
        return $this->notification_failed_at !== null;
    }

    public function serviceLabel(): string
    {
        return LeadService::tryFrom($this->service)?->label() ?? $this->service;
    }

    public function budgetLabel(): ?string
    {
        return $this->budget === null || $this->budget === '' ? null : (LeadBudget::tryFrom($this->budget)?->label() ?? $this->budget);
    }

    /**
     * @return HasMany<LeadNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(LeadNote::class)->orderBy('created_at');
    }
}
