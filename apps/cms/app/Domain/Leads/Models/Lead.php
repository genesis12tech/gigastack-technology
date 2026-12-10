<?php

namespace App\Domain\Leads\Models;

use App\Domain\Leads\Enums\LeadStatus;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A lead (FR-C12) from an enquiry; fields as EnquiryRequest in the contract.
 *
 * @property string $reference
 * @property LeadStatus $status
 */
#[Fillable([
    'reference', 'status', 'name', 'email', 'company', 'phone', 'city', 'budget', 'service', 'message',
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
        ];
    }

    /**
     * @return HasMany<LeadNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(LeadNote::class)->orderBy('created_at');
    }
}
