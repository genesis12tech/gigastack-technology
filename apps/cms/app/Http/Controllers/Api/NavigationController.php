<?php

namespace App\Http\Controllers\Api;

use App\Domain\Settings\Actions\PublicSettings;
use App\Http\Resources\Api\NavigationResource;
use Illuminate\Http\JsonResponse;

final class NavigationController
{
    public function __invoke(PublicSettings $public): NavigationResource|JsonResponse
    {
        $payload = $public->handle();

        return $payload === null ? NotPublished::problem() : new NavigationResource($payload['navigation']);
    }
}
