<?php

namespace App\Http\Controllers\Api;

use App\Domain\Publishing\Models\Redirect;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Http\Resources\Api\RedirectResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class RedirectsController
{
    public function __invoke(): AnonymousResourceCollection|JsonResponse
    {
        if (SiteSettingsVersion::currentPublished() === null) {
            return NotPublished::problem();
        }

        return RedirectResource::collection(Redirect::query()->orderBy('id')->get());
    }
}
