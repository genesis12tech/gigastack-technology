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
 * @property-read Service $service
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

    public function websitePath(): string
    {
        return '/services/'.$this->service->slug.'/'.$this->slug;
    }

    /**
     * A sub-service also shows on its pillar page and in the navigation.
     */
    public function cacheTags(): array
    {
        return ['sub-service:'.$this->slug, 'service:'.$this->service->slug, 'services', 'navigation', 'sitemap'];
    }

    /**
     * The list title follows the payload's name.
     */
    public function draftColumns(array $payload): array
    {
        return is_string($payload['name'] ?? null) ? ['title' => $payload['name']] : [];
    }

    /**
     * The parent (`pillar`) and layout change the live page, so they move with publishing, not saving.
     */
    public function publishColumns(array $payload): array
    {
        $parent = is_string($payload['pillar'] ?? null) ? Service::query()->where('slug', $payload['pillar'])->value('id') : null;
        $layout = is_string($payload['layout'] ?? null) ? SubServiceLayout::tryFrom($payload['layout']) : null;

        return [
            ...($parent !== null ? ['service_id' => $parent] : []),
            ...($layout !== null ? ['layout' => $layout] : []),
        ];
    }
}
