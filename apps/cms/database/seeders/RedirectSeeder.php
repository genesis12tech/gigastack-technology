<?php

namespace Database\Seeders;

use App\Domain\Publishing\Models\Redirect;
use Database\Seeders\Concerns\ReadsFixtures;
use Illuminate\Database\Seeder;

/**
 * The website's redirects (listRedirects fixture). Existing redirects are left alone.
 */
class RedirectSeeder extends Seeder
{
    use ReadsFixtures;

    public function run(): void
    {
        /** @var list<array{from: string, to: string, type: int}> $redirects */
        $redirects = $this->fixture('listRedirects/default.json');

        foreach ($redirects as $redirect) {
            Redirect::firstOrCreate(['from_path' => $redirect['from']], ['to_path' => $redirect['to'], 'type' => $redirect['type']]);
        }
    }
}
