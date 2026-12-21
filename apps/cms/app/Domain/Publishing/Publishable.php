<?php

namespace App\Domain\Publishing;

use App\Domain\Publishing\Models\ContentRevision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\LaravelData\Data;

/**
 * A model with draft and published payloads; implemented through HasDraftAndPublished.
 *
 * @phpstan-require-extends Model
 */
interface Publishable
{
    /**
     * @return class-string<Data>
     */
    public function payloadClass(): string;

    /**
     * @return MorphMany<ContentRevision, covariant Model>
     */
    public function revisions(): MorphMany;

    public function isPublished(): bool;

    /**
     * The type in Preview links and cache tags (the morph alias: page, legal, service, …).
     */
    public function previewType(): string;

    /**
     * The item's address on the website, e.g. /insights/writing-service-pages.
     */
    public function websitePath(): string;

    /**
     * The website cache tags to refresh when this item is published or unpublished (contract: x-cache-tags).
     *
     * @return list<string>
     */
    public function cacheTags(): array;

    /**
     * Columns that follow the payload (list titles), set on every save.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function draftColumns(array $payload): array;

    /**
     * Columns that follow the payload only once it is published, because they change the live address
     * or page (a sub-service's parent and layout).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function publishColumns(array $payload): array;
}
