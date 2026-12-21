<?php

namespace App\Domain\Content\Models;

use App\Domain\Content\Data\LegalPageData;
use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Publishing\HasDraftAndPublished;
use App\Domain\Publishing\Publishable;
use Database\Factories\LegalPageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A legal page (FR-C04).
 *
 * @property ContentStatus $status
 * @property array<string, mixed> $draft
 * @property array<string, mixed>|null $published
 */
#[Fillable(['slug', 'title', 'status', 'draft', 'published', 'published_at', 'published_by'])]
#[UseFactory(LegalPageFactory::class)]
class LegalPage extends Model implements Publishable
{
    /** @use HasFactory<LegalPageFactory> */
    use HasDraftAndPublished, HasFactory, HasUlids;

    public function payloadClass(): string
    {
        return LegalPageData::class;
    }

    public function websitePath(): string
    {
        return '/'.$this->slug;
    }

    public function cacheTags(): array
    {
        return ['legal:'.$this->slug, 'sitemap'];
    }
}
