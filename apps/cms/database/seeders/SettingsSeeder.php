<?php

namespace Database\Seeders;

use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Models\User;
use Database\Seeders\Concerns\ReadsFixtures;
use Illuminate\Database\Seeder;

/**
 * The live site settings (getSettings fixture) as version 1, when no version exists yet.
 */
class SettingsSeeder extends Seeder
{
    use ReadsFixtures;

    public function run(): void
    {
        if (SiteSettingsVersion::query()->exists()) {
            return;
        }

        SiteSettingsVersion::create([
            'version' => 1,
            'data' => $this->fixture('getSettings/default.json'),
            'published_at' => now(),
            'created_by' => User::where('email', UserSeeder::ADMINISTRATOR)->value('id'),
        ]);
    }
}
