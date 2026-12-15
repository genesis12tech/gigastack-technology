<?php

use App\Domain\Identity\Enums\ApiAbility;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\NavigationController;
use App\Http\Controllers\Api\RedirectsController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\SitemapController;
use Illuminate\Support\Facades\Route;

/*
| /api/v1 routes (prefix set in bootstrap/app.php), exactly as packages/contracts/openapi defines them.
| Reads need a token with content:read; the enquiry POST needs enquiries:create (FR-A03).
*/

Route::get('health', HealthController::class);

Route::middleware(['auth:sanctum', 'abilities:'.ApiAbility::ContentRead->value])->group(function () {
    Route::middleware('cache.read')->group(function () {
        Route::get('settings', SettingsController::class);
        Route::get('navigation', NavigationController::class);
        Route::get('redirects', RedirectsController::class);
        Route::get('sitemap', SitemapController::class);
        // The content reads are added here by the later C8 tasks.
    });
});

Route::middleware(['auth:sanctum', 'abilities:'.ApiAbility::EnquiriesCreate->value, 'throttle:enquiries'])->group(function () {
    // POST /enquiries is added here by the enquiries task.
});
