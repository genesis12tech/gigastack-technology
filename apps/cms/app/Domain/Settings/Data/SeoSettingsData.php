<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * SEO & metadata (reference data-k seo.*). The 404 buttons and link have no field on the screen; they
 * are kept for the website's 404 page.
 */
final class SeoSettingsData extends Data
{
    /**
     * @param  list<LinkData>  $notFoundButtons
     * @param  list<RedirectRowData>  $redirects
     */
    public function __construct(
        #[RequiredKey]
        public string $pattern,
        #[RequiredKey]
        public string $title,
        #[RequiredKey]
        public string $desc,
        public bool $og,
        #[V\In(['summary_large_image', 'summary'])]
        public string $card,
        public bool $index,
        public bool $sitemap,
        #[V\In(['Organization', 'ProfessionalService', 'LocalBusiness'])]
        public string $orgType,
        #[RequiredKey]
        public string $legal,
        #[RequiredKey]
        public string $h404,
        #[RequiredKey]
        public string $t404,
        #[RequiredKey, DataCollectionOf(LinkData::class)]
        public array $notFoundButtons,
        public ?LinkData $notFoundLink,
        #[RequiredKey, DataCollectionOf(RedirectRowData::class)]
        public array $redirects,
    ) {}
}
