<?php

namespace App\Http\Controllers\Api;

use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Http\Problem;
use App\Http\Resources\Api\PublishedPayloadResource;
use Illuminate\Http\JsonResponse;

final class SubServiceController
{
    public function __invoke(string $pillar, string $slug): PublishedPayloadResource|JsonResponse
    {
        $service = Service::query()->publishedOnly()->where('slug', $pillar)->first();
        $item = $service === null
            ? null
            : SubService::query()->publishedOnly()->where('service_id', $service->id)->where('slug', $slug)->first();

        return $item === null
            ? Problem::response(404, Problem::TYPE_BASE.'not-found', 'Not found', 'No published sub-service page has this slug under this service.')
            : new PublishedPayloadResource($item);
    }
}
