<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Publishing\Actions\RevalidateFrontend;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * "Clear cache now" (FR-C15, FR-A05): the website refreshes every page once the response has gone. Logged.
 */
final class ClearSiteCache
{
    public function __construct(private readonly RevalidateFrontend $revalidate) {}

    public function handle(User $by): void
    {
        Gate::forUser($by)->authorize('publish', SiteSettingsVersion::class);

        $this->revalidate->afterResponse(['all']);
        activity('settings')->causedBy($by)->event('cache-cleared')->log('Cache cleared by '.$by->name);
    }
}
