<?php

namespace App\Http\Controllers\Api;

use App\Domain\Content\Models\Service;
use App\Http\Problem;
use App\Http\Resources\Api\PublishedPayloadResource;
use Illuminate\Http\JsonResponse;

final class ServiceController
{
    public function __invoke(string $pillar): PublishedPayloadResource|JsonResponse
    {
        $item = Service::query()->publishedOnly()->where('slug', $pillar)->first();

        return $item === null
            ? Problem::response(404, Problem::TYPE_BASE.'not-found', 'Not found', 'No published service has this slug.')
            : new PublishedPayloadResource($item);
    }
}
