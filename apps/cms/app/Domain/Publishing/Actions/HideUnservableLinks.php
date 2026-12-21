<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;

/**
 * Leaves out of a served payload every list entry that links to a page the API would answer 404 for
 * (FR-A01): a service, sub-service, case study or insight that is not servable, and a sub-service whose
 * service is not. Payloads are frozen when they are published, so without this a parent, a sibling or the
 * mega menu keeps linking to a page after it is unpublished. Only entries inside lists are dropped; a
 * payload's own address and single link fields stay as published.
 */
final class HideUnservableLinks
{
    /** @var array<string, true>|null */
    private ?array $hidden = null;

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    public function handle(array $payload): array
    {
        $hidden = $this->hidden ??= $this->hiddenPaths();

        return $hidden === [] ? $payload : $this->filter($payload, $hidden);
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @param  array<string, true>  $hidden
     * @return array<array-key, mixed>
     */
    private function filter(array $value, array $hidden): array
    {
        $isList = array_is_list($value);
        $kept = [];
        foreach ($value as $key => $item) {
            if ($isList && is_array($item) && is_string($item['href'] ?? null) && isset($hidden[$item['href']])) {
                continue;
            }
            $kept[$key] = is_array($item) ? $this->filter($item, $hidden) : $item;
        }

        return $isList ? array_values($kept) : $kept;
    }

    /**
     * The website addresses of every page the API does not serve, as keys.
     *
     * @return array<string, true>
     */
    private function hiddenPaths(): array
    {
        $servableServices = Service::query()->servable()->pluck('id')->flip();
        $paths = [];
        foreach (Service::query()->whereNotIn('id', $servableServices->keys())->pluck('slug') as $slug) {
            $paths['/services/'.$slug] = true;
        }

        $servableSubServices = SubService::query()->servable()->pluck('id')->flip();
        $subServices = SubService::query()->with('service:id,slug')->get(['id', 'slug', 'service_id'])
            ->reject(fn (SubService $sub): bool => $servableSubServices->has($sub->id) && $servableServices->has($sub->service_id));
        foreach ($subServices as $sub) {
            $paths[$sub->websitePath()] = true;
        }

        foreach ([CaseStudy::class => '/case-studies/', Insight::class => '/insights/'] as $model => $prefix) {
            $servable = $model::query()->servable()->pluck('id');
            foreach ($model::query()->whereNotIn('id', $servable)->pluck('slug') as $slug) {
                $paths[$prefix.$slug] = true;
            }
        }

        return $paths;
    }
}
