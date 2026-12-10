<?php

namespace App\Domain\Content\Models;

use App\Domain\Content\Data\SubServiceData;
use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Enums\SubServiceLayout;
use App\Domain\Publishing\HasDraftAndPublished;
use App\Domain\Publishing\Publishable;
use Database\Factories\SubServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A sub-service (FR-C05) under its pillar service.
 *
 * @property ContentStatus $status
 * @property array<string, mixed> $draft
 * @property array<string, mixed>|null $published
 */
#[Fillable(['service_id', 'slug', 'title', 'layout', 'position', 'status', 'draft', 'published', 'published_at', 'published_by'])]
#[UseFactory(SubServiceFactory::class)]
class SubService extends Model implements Publishable
{
    /** @use HasFactory<SubServiceFactory> */
    use HasDraftAndPublished, HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'layout' => SubServiceLayout::class,
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function payloadClass(): string
    {
        return SubServiceData::class;
    }
}
