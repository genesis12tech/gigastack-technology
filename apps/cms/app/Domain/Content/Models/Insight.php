<?php

namespace App\Domain\Content\Models;

use App\Domain\Content\Data\InsightData;
use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Enums\InsightTopic;
use App\Domain\Publishing\HasDraftAndPublished;
use App\Domain\Publishing\Publishable;
use Database\Factories\InsightFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An insight article (FR-C07).
 *
 * @property ContentStatus $status
 * @property array<string, mixed> $draft
 * @property array<string, mixed>|null $published
 */
#[Fillable(['slug', 'title', 'topic', 'status', 'draft', 'published', 'published_at', 'published_by'])]
#[UseFactory(InsightFactory::class)]
class Insight extends Model implements Publishable
{
    /** @use HasFactory<InsightFactory> */
    use HasDraftAndPublished, HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'topic' => InsightTopic::class,
        ];
    }

    public function payloadClass(): string
    {
        return InsightData::class;
    }

    public function websitePath(): string
    {
        return '/insights/'.$this->slug;
    }

    /**
     * Insights can be featured on the homepage.
     */
    public function cacheTags(): array
    {
        return ['insight:'.$this->slug, 'insights', 'page:home', 'sitemap'];
    }
}
