<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    /**
     * Contract: GET /api/v1/health (packages/contracts/openapi/paths/health.yaml).
     */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'apiVersion' => 'v1',
        ]);
    }
}
