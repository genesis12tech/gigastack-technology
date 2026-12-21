<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;

/**
 * The website cache tags of every served page whose published payload links to an item (FR-A01, FR-A05).
 * Served payloads leave out links to pages that are not served (HideUnservableLinks), so when an item goes
 * off the website or comes back, the pages that link to it must be refreshed too, not only its own tags.
 * A service's address takes its sub-services' addresses with it.
 */
final class LinkingPageTags
{
    /** @var list<class-string<Model&Publishable>> */
    private const array LINKING_MODELS = [Page::class, Service::class, SubService::class, CaseStudy::class, Insight::class];

    /**
     * @param  list<string>  $paths
     * @return list<string>
     */
    public function handle(Model&Publishable $item, array $paths = []): array
    {
        $paths = array_flip([...$paths, ...$this->addresses($item)]);
        $tags = [];

        foreach (self::LINKING_MODELS as $model) {
            $model::query()->servable()->get()->each(function (Model&Publishable $page) use ($paths, &$tags): void {
                if ($this->linksTo((array) $page->getAttribute('published'), $paths)) {
                    array_push($tags, ...$page->cacheTags());
                }
            });
        }

        return array_values(array_unique($tags));
    }

    /**
     * @return list<string>
     */
    private function addresses(Model&Publishable $item): array
    {
        $paths = [$item->websitePath()];
        if ($item instanceof Service) {
            $item->subServices()->with('service:id,slug')->get()->each(function (SubService $sub) use (&$paths): void {
                $paths[] = $sub->websitePath();
            });
        }

        return $paths;
    }

    /**
     * @param  array<array-key, mixed>  $payload
     * @param  array<string, int>  $paths
     */
    private function linksTo(array $payload, array $paths): bool
    {
        $found = false;
        array_walk_recursive($payload, function (mixed $value, string|int $key) use ($paths, &$found): void {
            $found = $found || ($key === 'href' && is_string($value) && isset($paths[$value]));
        });

        return $found;
    }
}
