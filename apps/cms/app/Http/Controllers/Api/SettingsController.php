<?php

namespace App\Http\Controllers\Api;

use App\Domain\Settings\Actions\PublicSettings;
use App\Http\Resources\Api\SettingsResource;
use Illuminate\Http\JsonResponse;

final class SettingsController
{
    public function __invoke(PublicSettings $public): SettingsResource|JsonResponse
    {
        $payload = $public->handle();

        return $payload === null ? NotPublished::problem() : new SettingsResource($payload['settings']);
    }
}
