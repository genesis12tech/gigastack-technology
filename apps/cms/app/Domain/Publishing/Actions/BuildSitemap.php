<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * The website's published addresses (FR-A01 getSitemap): published pages, legal pages, services, their
 * published sub-services (only under a published service), case studies and insights, sorted by path.
 */
final class BuildSitemap
{
    /**
     * @return list<array{path: string, lastModified: string, indexable: bool}>
     */
    public function handle(): array
    {
        $entries = [];
        $add = function (string $path, Model $item, bool $indexable) use (&$entries): void {
            $entries[$path] = [
                'path' => $path,
                'lastModified' => self::date($item->getAttribute('published_at')) ?: self::date($item->getAttribute('updated_at')),
                'indexable' => $indexable,
            ];
        };
        $indexable = fn (Model $item): bool => ! (bool) data_get($item->getAttribute('published'), 'seo.noindex', false);

        foreach (Page::query()->publishedOnly()->get() as $page) {
            $add($page->websitePath(), $page, $indexable($page));
            if ($page->key === 'contact') {
                $add('/contact/thank-you', $page, false);
            }
        }
        foreach ([LegalPage::class, Service::class, CaseStudy::class, Insight::class] as $class) {
            foreach ($class::query()->publishedOnly()->get() as $item) {
                $add($item->websitePath(), $item, $indexable($item));
            }
        }
        $services = Service::query()->publishedOnly()->pluck('id')->all();
        foreach (SubService::query()->publishedOnly()->whereIn('service_id', $services)->with('service')->get() as $sub) {
            $add($sub->websitePath(), $sub, $indexable($sub));
        }

        $paths = array_keys($entries);
        usort($paths, 'strcmp');

        return array_map(fn (string $path): array => $entries[$path], $paths);
    }

    private static function date(mixed $value): string
    {
        return $value instanceof CarbonInterface ? $value->toDateString() : '';
    }
}
