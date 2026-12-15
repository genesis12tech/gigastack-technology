<?php

namespace App\Domain\Settings;

use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Custom scripts, custom CSS and the component overrides need `manage code` (FR-C15), on every path that
 * writes the draft: save, reset, restore and import. What decides is whether one of these values would
 * change, not which tab the browser shows, so a crafted request is refused like a visible one.
 */
final class SettingsCodeGuard
{
    /** The reference puts these on the code tabs (Integrations › Custom scripts, Advanced). */
    public const array KEYS = ['integr.head', 'integr.body', 'adv.css', 'adv.oHeader', 'adv.oFooter', 'adv.oLink', 'adv.oCard'];

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     *
     * @throws AuthorizationException
     */
    public static function assertMayChange(User $user, array $before, array $after): void
    {
        foreach (self::KEYS as $key) {
            if (data_get($before, $key) !== data_get($after, $key)) {
                Gate::forUser($user)->authorize('manageCode', SiteSettingsVersion::class);

                return;
            }
        }
    }

    /**
     * For restore and import: someone without `manage code` gets the draft's own code values back in $after,
     * so the rest of the version or file still applies. Returns the result and whether any were kept.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array{0: array<string, mixed>, 1: bool}
     */
    public static function keepUnlessAllowed(User $user, array $before, array $after): array
    {
        if (Gate::forUser($user)->allows('manageCode', SiteSettingsVersion::class)) {
            return [$after, false];
        }

        $kept = false;
        foreach (self::KEYS as $key) {
            if (data_get($before, $key) !== data_get($after, $key)) {
                data_set($after, $key, data_get($before, $key));
                $kept = true;
            }
        }

        return [$after, $kept];
    }
}
