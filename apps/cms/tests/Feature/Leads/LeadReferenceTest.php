<?php

use App\Domain\Leads\Actions\NextLeadReference;
use Illuminate\Support\Facades\DB;

/*
| Lead references (FR-C12): LD-0001 upwards from the `leads` row of the sequences table.
*/

it('starts at LD-0001 and counts up', function () {
    $next = app(NextLeadReference::class);

    expect([$next->handle(), $next->handle(), $next->handle()])->toBe(['LD-0001', 'LD-0002', 'LD-0003']);
});

it('grows past four digits', function () {
    DB::table('sequences')->where('name', 'leads')->update(['value' => 9999]);

    expect(app(NextLeadReference::class)->handle())->toBe('LD-10000');
});
