<?php

namespace App\Providers;

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Content\Policies\CaseStudyPolicy;
use App\Domain\Content\Policies\InsightPolicy;
use App\Domain\Content\Policies\LegalPagePolicy;
use App\Domain\Content\Policies\PagePolicy;
use App\Domain\Content\Policies\ServicePolicy;
use App\Domain\Content\Policies\SubServicePolicy;
use App\Domain\Identity\Models\ApiClient;
use App\Domain\Identity\Policies\UserPolicy;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Models\LeadNote;
use App\Domain\Leads\Policies\LeadNotePolicy;
use App\Domain\Leads\Policies\LeadPolicy;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Media\Policies\MediaAssetPolicy;
use App\Domain\Publishing\Actions\RevalidateFrontend;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\Policies\SiteSettingsPolicy;
use App\Http\Middleware\EnsureUserIsEnabled;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One per request, so everything published in it goes to the website in one call after the response.
        $this->app->singleton(RevalidateFrontend::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Livewire update requests run these again, so a user disabled mid-session is signed out there too.
        Livewire::addPersistentMiddleware([EnsureUserIsEnabled::class]);

        // The API returns the contract's bare arrays and objects, never a `data` envelope.
        JsonResource::withoutWrapping();

        // 10 enquiries a minute per visitor. Only the website's token reaches the route, so its forwarded header is trusted.
        RateLimiter::for('enquiries', fn (Request $request) => Limit::perMinute(10)->by(
            trim(explode(',', (string) $request->header('X-Forwarded-For'))[0]) ?: (string) $request->ip(),
        ));

        // Policies live in their domain areas, where Laravel does not look for them.
        foreach ([
            Page::class => PagePolicy::class,
            LegalPage::class => LegalPagePolicy::class,
            Service::class => ServicePolicy::class,
            SubService::class => SubServicePolicy::class,
            CaseStudy::class => CaseStudyPolicy::class,
            Insight::class => InsightPolicy::class,
            MediaAsset::class => MediaAssetPolicy::class,
            Lead::class => LeadPolicy::class,
            LeadNote::class => LeadNotePolicy::class,
            User::class => UserPolicy::class,
            SiteSettingsVersion::class => SiteSettingsPolicy::class,
        ] as $model => $policy) {
            Gate::policy($model, $policy);
        }

        /*
         * Polymorphic columns (content_revisions, media_usages, Sanctum tokens) store these aliases, not
         * class names. The content aliases are the website's preview types.
         */
        Relation::enforceMorphMap([
            'user' => User::class,
            'page' => Page::class,
            'legal' => LegalPage::class,
            'service' => Service::class,
            'sub-service' => SubService::class,
            'case-study' => CaseStudy::class,
            'insight' => Insight::class,
            'media-asset' => MediaAsset::class,
            'lead' => Lead::class,
            'site-settings' => SiteSettingsVersion::class,
            'api-client' => ApiClient::class,
        ]);
    }
}
