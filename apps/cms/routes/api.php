<?php

use App\Domain\Identity\Enums\ApiAbility;
use App\Http\Controllers\Api\CaseStudiesListController;
use App\Http\Controllers\Api\CaseStudyController;
use App\Http\Controllers\Api\EnquiryController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\InsightController;
use App\Http\Controllers\Api\InsightsListController;
use App\Http\Controllers\Api\LegalPageController;
use App\Http\Controllers\Api\NavigationController;
use App\Http\Controllers\Api\PageController;
use App\Http\Controllers\Api\PreviewController;
use App\Http\Controllers\Api\RedirectsController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\ServicesListController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\SitemapController;
use App\Http\Controllers\Api\SubServiceController;
use Illuminate\Support\Facades\Route;

/*
| /api/v1 routes (prefix set in bootstrap/app.php), exactly as packages/contracts/openapi defines them.
| Reads need a token with content:read; the enquiry POST needs enquiries:create (FR-A03).
*/

$slug = '[a-z0-9]+(?:-[a-z0-9]+)*';

Route::get('health', HealthController::class);

Route::middleware(['auth:sanctum', 'abilities:'.ApiAbility::ContentRead->value])->group(function () use ($slug) {
    Route::middleware('cache.read')->group(function () use ($slug) {
        Route::get('settings', SettingsController::class);
        Route::get('navigation', NavigationController::class);
        Route::get('redirects', RedirectsController::class);
        Route::get('sitemap', SitemapController::class);
        Route::get('pages/{key}', PageController::class)->whereIn('key', ['home', 'about', 'contact']);
        Route::get('legal/{slug}', LegalPageController::class)->where('slug', $slug);
        Route::get('services/{pillar}', ServiceController::class)->where('pillar', $slug);
        Route::get('services/{pillar}/{slug}', SubServiceController::class)->where(['pillar' => $slug, 'slug' => $slug]);
        Route::get('case-studies/{slug}', CaseStudyController::class)->where('slug', $slug);
        Route::get('insights/{slug}', InsightController::class)->where('slug', $slug);
        Route::get('services', ServicesListController::class);
        Route::get('case-studies', CaseStudiesListController::class);
        Route::get('insights', InsightsListController::class);
    });

    // Signed draft preview: never cached, so outside cache.read.
    Route::get('preview/{type}/{id}', PreviewController::class)
        ->whereIn('type', ['page', 'legal', 'service', 'sub-service', 'case-study', 'insight'])
        // The CMS stores ULIDs in lower case; the spec pattern lists upper case only.
        ->where('id', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
});

Route::middleware(['auth:sanctum', 'abilities:'.ApiAbility::EnquiriesCreate->value, 'throttle:enquiries'])->group(function () {
    Route::post('enquiries', EnquiryController::class);
});
