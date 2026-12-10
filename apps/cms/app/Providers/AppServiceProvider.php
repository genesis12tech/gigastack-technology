<?php

namespace App\Providers;

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Http\Middleware\EnsureUserIsEnabled;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Livewire update requests run these again, so a user disabled mid-session is signed out there too.
        Livewire::addPersistentMiddleware([EnsureUserIsEnabled::class]);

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
        ]);
    }
}
