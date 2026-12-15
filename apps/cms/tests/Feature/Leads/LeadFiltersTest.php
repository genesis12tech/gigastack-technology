<?php

use App\Domain\Leads\LeadFilters;
use App\Domain\Leads\Models\Lead;

/*
| The inbox filters (FR-C12): status, period, service and search. The same object filters the inbox,
| counts the export and writes the CSV (FR-C13), so an export is always exactly what the inbox shows.
*/

beforeEach(function () {
    $this->travelTo('2026-10-30 12:00:00');
    Lead::factory()->create(['reference' => 'LD-0001', 'name' => 'Alex Morgan', 'company' => 'Harbourline', 'status' => 'new', 'service' => 'web-design', 'created_at' => now()->subDays(2)]);
    Lead::factory()->create(['reference' => 'LD-0002', 'name' => 'Riya Sen', 'company' => 'Cartwheel 100%', 'status' => 'progress', 'service' => 'digital-marketing', 'created_at' => now()->subDays(10)]);
    Lead::factory()->create(['reference' => 'LD-0003', 'name' => 'Arjun Mehta', 'company' => 'Pinecrest', 'status' => 'closed', 'service' => 'web-design', 'created_at' => now()->subDays(60)]);
});

function references(LeadFilters $filters): array
{
    return $filters->apply(Lead::query())->pluck('reference')->all();
}

it('defaults to the last 30 days, newest first', function () {
    expect(references(LeadFilters::fromArray([])))->toBe(['LD-0001', 'LD-0002']);
});

it('filters by each filter and by all of them together', function () {
    expect(references(LeadFilters::fromArray(['status' => 'progress'])))->toBe(['LD-0002'])
        ->and(references(LeadFilters::fromArray(['period' => '7'])))->toBe(['LD-0001'])
        ->and(references(LeadFilters::fromArray(['period' => '0'])))->toBe(['LD-0001', 'LD-0002', 'LD-0003'])
        ->and(references(LeadFilters::fromArray(['period' => '90', 'service' => 'web-design'])))->toBe(['LD-0001', 'LD-0003'])
        ->and(references(LeadFilters::fromArray(['q' => 'harbour'])))->toBe(['LD-0001'])
        ->and(references(LeadFilters::fromArray(['q' => 'ld-0002'])))->toBe(['LD-0002'])
        ->and(references(LeadFilters::fromArray(['period' => '0', 'status' => 'closed', 'service' => 'web-design', 'q' => 'Arjun'])))->toBe(['LD-0003']);
});

it('falls back to the defaults for values it does not know', function () {
    $filters = LeadFilters::fromArray(['status' => 'bogus', 'period' => '45', 'service' => 'plumbing', 'q' => '  ']);

    expect([$filters->status, $filters->period, $filters->service, $filters->q])->toBe(['', '30', '', '']);
});

it('searches for % and _ literally', function () {
    expect(references(LeadFilters::fromArray(['q' => '100%'])))->toBe(['LD-0002'])
        ->and(references(LeadFilters::fromArray(['q' => '%'])))->toBe(['LD-0002'])
        ->and(references(LeadFilters::fromArray(['q' => '_'])))->toBe([]);
});

it('names the filters as the export dialog chips', function () {
    expect(LeadFilters::fromArray([])->chips())->toBe(['Last 30 days'])
        ->and(LeadFilters::fromArray(['status' => 'new', 'period' => '7', 'service' => 'web-design', 'q' => 'acme'])->chips())
        ->toBe(['Status: New', 'Last 7 days', 'Service: Web Design', 'Search: acme'])
        ->and(LeadFilters::fromArray(['period' => '0'])->chips())->toBe(['All time']);
});

it('puts only the non-default filters in the query string', function () {
    expect(LeadFilters::fromArray([])->toQuery())->toBe([])
        ->and(LeadFilters::fromArray(['status' => 'new', 'period' => '0', 'q' => 'acme'])->toQuery())->toBe(['status' => 'new', 'period' => '0', 'q' => 'acme']);
});
