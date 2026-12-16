<?php

namespace App\Domain\Content\Models;

use App\Domain\Content\Data\CaseStudyData;
use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Publishing\HasDraftAndPublished;
use App\Domain\Publishing\Publishable;
use Database\Factories\CaseStudyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A case study (FR-C06), optionally tagged as a sample.
 *
 * @property ContentStatus $status
 * @property array<string, mixed> $draft
 * @property array<string, mixed>|null $published
 * @property array<string, mixed>|null $card The list card's own copy; the detail payload fills what it lacks.
 */
#[Fillable(['slug', 'title', 'is_sample', 'status', 'draft', 'published', 'published_at', 'published_by', 'card'])]
#[UseFactory(CaseStudyFactory::class)]
class CaseStudy extends Model implements Publishable
{
    /** @use HasFactory<CaseStudyFactory> */
    use HasDraftAndPublished, HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'card' => 'array',
            'is_sample' => 'boolean',
        ];
    }

    public function payloadClass(): string
    {
        return CaseStudyData::class;
    }

    public function websitePath(): string
    {
        return '/case-studies/'.$this->slug;
    }

    /**
     * The list title and sample flag follow the payload.
     */
    public function draftColumns(array $payload): array
    {
        return [
            ...(is_string($payload['title'] ?? null) ? ['title' => $payload['title']] : []),
            ...(is_bool($payload['sample'] ?? null) ? ['is_sample' => $payload['sample']] : []),
        ];
    }

    /**
     * Case studies can be featured on the homepage.
     */
    public function cacheTags(): array
    {
        return ['case-study:'.$this->slug, 'case-studies', 'page:home', 'sitemap'];
    }
}
