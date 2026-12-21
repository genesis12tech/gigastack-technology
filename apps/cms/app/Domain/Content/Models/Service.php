<?php

namespace App\Domain\Content\Models;

use App\Domain\Content\Data\ServiceData;
use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Publishing\HasDraftAndPublished;
use App\Domain\Publishing\Publishable;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A pillar service (FR-C05) and its sub-services, in menu order.
 *
 * @property ContentStatus $status
 * @property array<string, mixed> $draft
 * @property array<string, mixed>|null $published
 */
#[Fillable(['slug', 'title', 'position', 'status', 'draft', 'published', 'published_at', 'published_by'])]
#[UseFactory(ServiceFactory::class)]
class Service extends Model implements Publishable
{
    /** @use HasFactory<ServiceFactory> */
    use HasDraftAndPublished, HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    /**
     * @return HasMany<SubService, $this>
     */
    public function subServices(): HasMany
    {
        return $this->hasMany(SubService::class)->orderBy('position');
    }

    public function payloadClass(): string
    {
        return ServiceData::class;
    }

    public function websitePath(): string
    {
        return '/services/'.$this->slug;
    }

    /**
     * Services appear in the hub list and the header navigation.
     */
    public function cacheTags(): array
    {
        return ['service:'.$this->slug, 'services', 'navigation', 'sitemap'];
    }

    /**
     * The list title follows the payload's name.
     */
    public function draftColumns(array $payload): array
    {
        return is_string($payload['name'] ?? null) ? ['title' => $payload['name']] : [];
    }
}
