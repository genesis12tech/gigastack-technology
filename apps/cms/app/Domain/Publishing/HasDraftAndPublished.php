<?php

namespace App\Domain\Publishing;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Publishing\Models\ContentRevision;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Spatie\LaravelData\Data;

/**
 * A publishable model: `draft` and `published` JSON columns holding the contract payload (as plain
 * arrays, never class names), with status, published_at and published_by. Each model names its
 * payload's Data class; only Publishing Actions write `published`.
 *
 * @property ContentStatus $status
 * @property array<string, mixed> $draft
 * @property array<string, mixed>|null $published
 * @property Carbon|null $published_at
 */
trait HasDraftAndPublished
{
    /**
     * The contract payload stored in draft and published.
     *
     * @return class-string<Data>
     */
    abstract public function payloadClass(): string;

    public function initializeHasDraftAndPublished(): void
    {
        $this->mergeCasts([
            'status' => ContentStatus::class,
            'draft' => 'array',
            'published' => 'array',
            'published_at' => 'datetime',
        ]);
    }

    public function draftData(): Data
    {
        return $this->payloadClass()::from($this->draft);
    }

    public function publishedData(): ?Data
    {
        return $this->published === null ? null : $this->payloadClass()::from($this->published);
    }

    /**
     * Store the payload as the draft. It must be this model's payload class.
     */
    public function fillDraft(Data $data): static
    {
        $class = $this->payloadClass();

        if (! $data instanceof $class) {
            throw new InvalidArgumentException(sprintf('%s needs a %s draft, %s given.', static::class, $class, $data::class));
        }

        $this->draft = $data->toArray();

        return $this;
    }

    public function previewType(): string
    {
        return $this->getMorphClass();
    }

    /**
     * The list title follows the payload's title.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function draftColumns(array $payload): array
    {
        return is_string($payload['title'] ?? null) ? ['title' => $payload['title']] : [];
    }

    /**
     * Nothing beyond the slug follows the payload on publish.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function publishColumns(array $payload): array
    {
        return [];
    }

    public function isPublished(): bool
    {
        return $this->status === ContentStatus::Published && $this->published !== null;
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function publishedOnly(Builder $query): void
    {
        $query->where('status', ContentStatus::Published);
    }

    /**
     * What the API may serve: Published with a payload to serve. A Published row with no `published` payload
     * (a data fault) is not live. publishedOnly() stays as C3-C7 use it.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function servable(Builder $query): void
    {
        $query->where('status', ContentStatus::Published)->whereNotNull('published');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * @return MorphMany<ContentRevision, $this>
     */
    public function revisions(): MorphMany
    {
        return $this->morphMany(ContentRevision::class, 'revisionable')->orderBy('revision');
    }
}
