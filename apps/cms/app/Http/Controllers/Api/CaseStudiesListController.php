<?php

namespace App\Http\Controllers\Api;

use App\Domain\Content\Actions\BuildContentLists;
use App\Http\Problem;
use App\Http\Resources\Api\CaseStudySummaryResource;
use Illuminate\Http\JsonResponse;

final class CaseStudiesListController
{
    public function __invoke(BuildContentLists $lists): CaseStudySummaryResource|JsonResponse
    {
        $list = $lists->caseStudies();

        return $list === null
            ? Problem::response(404, Problem::TYPE_BASE.'not-found', 'Not found', 'This page is not published.')
            : new CaseStudySummaryResource($list);
    }
}
