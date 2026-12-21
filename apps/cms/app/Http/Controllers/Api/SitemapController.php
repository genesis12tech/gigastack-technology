<?php

namespace App\Http\Controllers\Api;

use App\Domain\Publishing\Actions\BuildSitemap;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Http\Resources\Api\SitemapEntryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class SitemapController
{
    public function __invoke(BuildSitemap $sitemap): AnonymousResourceCollection|JsonResponse
    {
        if (SiteSettingsVersion::currentPublished() === null) {
            return NotPublished::problem();
        }

        return SitemapEntryResource::collection($sitemap->handle());
    }
}
