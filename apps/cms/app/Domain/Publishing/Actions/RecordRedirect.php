<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Publishing\Models\Redirect;

/**
 * A 301 from an item's old website address to its new one. Redirects that pointed at the old address now
 * point at the new one (no chains), and one from the new address is dropped (no loops).
 */
final class RecordRedirect
{
    public function handle(string $from, string $to): void
    {
        Redirect::query()->where('to_path', $from)->update(['to_path' => $to]);
        Redirect::query()->where('from_path', $to)->delete();
        Redirect::query()->updateOrCreate(['from_path' => $from], ['to_path' => $to, 'type' => 301, 'source' => 'content']);
    }
}
