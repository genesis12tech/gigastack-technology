<?php

namespace App\Http\Controllers\Api;

use App\Domain\Content\Actions\BuildContentLists;
use App\Http\Problem;
use App\Http\Resources\Api\ServiceSummaryResource;
use Illuminate\Http\JsonResponse;

final class ServicesListController
{
    public function __invoke(BuildContentLists $lists): ServiceSummaryResource|JsonResponse
    {
        $list = $lists->services();

        return $list === null
            ? Problem::response(404, Problem::TYPE_BASE.'not-found', 'Not found', 'This page is not published.')
            : new ServiceSummaryResource($list);
    }
}
