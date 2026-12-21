<?php

namespace App\Domain\Content\Models;

use App\Domain\Content\Data\AboutPageData;
use App\Domain\Content\Data\CaseStudiesHubData;
use App\Domain\Content\Data\ContactPageData;
use App\Domain\Content\Data\HomePageData;
use App\Domain\Content\Data\InsightsHubData;
use App\Domain\Content\Data\ServicesHubData;
use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Publishing\HasDraftAndPublished;
use App\Domain\Publishing\Publishable;
use Database\Factories\PageFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Data;

/**
 * Homepage, About or Contact (FR-C03), keyed home, about or contact, and the hub pages
 * (services-hub, case-studies-hub, insights-hub) whose copy the list endpoints return as `hub`.
 *
 * @property ContentStatus $status
 * @property array<string, mixed> $draft
 * @property array<string, mixed>|null $published
 * @property string $key
 */
#[Fillable(['key', 'status', 'draft', 'published', 'published_at', 'published_by'])]
#[UseFactory(PageFactory::class)]
class Page extends Model implements Publishable
{
    /** @use HasFactory<PageFactory> */
    use HasDraftAndPublished, HasFactory, HasUlids;

    /**
     * The payload for this page's key.
     *
     * @return class-string<Data>
     */
    public function payloadClass(): string
    {
        return match ($this->key) {
            'home' => HomePageData::class,
            'about' => AboutPageData::class,
            'contact' => ContactPageData::class,
            'services-hub' => ServicesHubData::class,
            'case-studies-hub' => CaseStudiesHubData::class,
            'insights-hub' => InsightsHubData::class,
            default => throw new DomainException("No payload for the page key {$this->key}."),
        };
    }

    public function websitePath(): string
    {
        return match ($this->key) {
            'home' => '/',
            'services-hub' => '/services',
            'case-studies-hub' => '/case-studies',
            'insights-hub' => '/insights',
            default => '/'.$this->key,
        };
    }

    public function cacheTags(): array
    {
        return ['page:'.$this->key, 'sitemap'];
    }

    /**
     * Pages have no list title column.
     */
    public function draftColumns(array $payload): array
    {
        return [];
    }
}
