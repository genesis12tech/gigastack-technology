<?php

namespace App\Http\Controllers\Api;

use App\Domain\Content\Models\Insight;
use App\Http\Problem;
use App\Http\Resources\Api\PublishedPayloadResource;
use Illuminate\Http\JsonResponse;

final class InsightController
{
    public function __invoke(string $slug): PublishedPayloadResource|JsonResponse
    {
        $item = Insight::query()->publishedOnly()->where('slug', $slug)->first();

        return $item === null
            ? Problem::response(404, Problem::TYPE_BASE.'not-found', 'Not found', 'No published insight has this slug.')
            : new PublishedPayloadResource($item);
    }
}
