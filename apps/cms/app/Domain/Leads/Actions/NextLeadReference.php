<?php

namespace App\Domain\Leads\Actions;

use Illuminate\Support\Facades\DB;

/**
 * The next lead reference, LD-0001 upwards (FR-C12; contract EnquiryResponse ^LD-\d{4,}$). The `leads`
 * row of the sequences table is locked while it is counted up, so two enquiries at once never share a
 * reference. Portable SQL: a row lock and an update, on MySQL and MariaDB alike.
 */
final class NextLeadReference
{
    public function handle(): string
    {
        $value = DB::transaction(function (): int {
            $current = (int) DB::table('sequences')->where('name', 'leads')->lockForUpdate()->value('value');
            DB::table('sequences')->where('name', 'leads')->update(['value' => $current + 1, 'updated_at' => now()]);

            return $current + 1;
        });

        return sprintf('LD-%04d', $value);
    }

    /**
     * The reference the next lead would get, without reserving it.
     */
    public function peek(): string
    {
        return sprintf('LD-%04d', (int) DB::table('sequences')->where('name', 'leads')->value('value') + 1);
    }
}
