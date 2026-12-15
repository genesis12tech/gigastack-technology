<?php

namespace Database\Seeders;

use App\Domain\Settings\Actions\BuildPublicSettings;
use App\Domain\Settings\Enums\SettingsStatus;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsDefaults;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The live site settings (the defaults: tokens and the getSettings/getNavigation fixtures) as
 * published version 1, when no version exists yet.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        if (SiteSettingsVersion::query()->exists()) {
            return;
        }

        $settings = SettingsDefaults::draft();
        $public = app(BuildPublicSettings::class)->handle($settings);
        // The legal pages are seeded after the settings, so none is Published yet and the build leaves the
        // legal links out. Store every enabled link; the API drops one while its page is not Published.
        $public['navigation']['legal'] = collect(BuildPublicSettings::LEGAL)
            ->filter(fn (array $page, string $switch): bool => (bool) $settings->footer->{$switch})
            ->map(fn (array $page): array => ['label' => $page[1], 'href' => '/'.$page[0]])
            ->values()->all();

        SiteSettingsVersion::create([
            'version' => 1,
            'status' => SettingsStatus::Published,
            'data' => $settings->toArray(),
            'public' => $public,
            'published_at' => now(),
            'created_by' => User::where('email', UserSeeder::ADMINISTRATOR)->value('id'),
        ]);
    }
}
