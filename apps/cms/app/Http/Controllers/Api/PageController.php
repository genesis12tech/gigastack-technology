<?php

namespace App\Http\Controllers\Api;

use App\Domain\Content\Models\Page;
use App\Http\Problem;
use App\Http\Resources\Api\PublishedPayloadResource;
use Illuminate\Http\JsonResponse;

final class PageController
{
    public function __invoke(string $key): PublishedPayloadResource|JsonResponse
    {
        $item = Page::query()->publishedOnly()->where('key', $key)->first();

        return $item === null
            ? Problem::response(404, Problem::TYPE_BASE.'not-found', 'Not found', 'No published page has this key.')
            : new PublishedPayloadResource($item);
    }
}
