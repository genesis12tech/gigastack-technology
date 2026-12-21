<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Roles, the three users (passwords printed once) and the live content from
     * packages/contracts/fixtures, with its images in the media library. Safe to run again: nothing that
     * exists is changed.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            ContentSeeder::class,
            MediaLibrarySeeder::class,
            RedirectSeeder::class,
            SettingsSeeder::class,
        ]);
    }
}
