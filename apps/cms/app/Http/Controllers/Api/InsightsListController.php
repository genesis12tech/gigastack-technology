<?php

namespace App\Http\Controllers\Api;

use App\Domain\Content\Actions\BuildContentLists;
use App\Http\Problem;
use App\Http\Resources\Api\InsightSummaryResource;
use Illuminate\Http\JsonResponse;

final class InsightsListController
{
    public function __invoke(BuildContentLists $lists): InsightSummaryResource|JsonResponse
    {
        $list = $lists->insights();

        return $list === null
            ? Problem::response(404, Problem::TYPE_BASE.'not-found', 'Not found', 'This page is not published.')
            : new InsightSummaryResource($list);
    }
}
