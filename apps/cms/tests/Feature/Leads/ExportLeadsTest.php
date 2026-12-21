<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Leads\LeadFilters;
use App\Domain\Leads\Models\Lead;
use App\Livewire\Leads\LeadInbox;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

/*
| Export CSV (reference/cms export-csv and its preparing, error and no-rows states; FR-C13): exactly the
| leads the inbox filters show, as UTF-8 with a BOM so Excel reads it, named gigastack-leads-YYYY-MM-DD.csv.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->travelTo(Carbon::parse('2026-10-30 12:00', 'Asia/Kolkata'));
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::LeadManager->value)));
});

function csvRows(string $content): array
{
    $stream = fopen('php://memory', 'r+');
    fwrite($stream, substr($content, 3));
    rewind($stream);
    $rows = [];
    while (($row = fgetcsv($stream, null, ',', '"', '')) !== false) {
        $rows[] = $row;
    }

    return $rows;
}

it('exports exactly the inbox\'s filtered leads', function (array $filters) {
    referenceLeads(20);

    $expected = LeadFilters::fromArray($filters)->apply(Lead::query())->pluck('reference')->all();
    $rows = csvRows($this->get(route('leads.export', $filters))->assertOk()->streamedContent());

    expect(array_column(array_slice($rows, 1), 0))->toBe($expected);
})->with([
    'defaults' => [[]],
    'status' => [['status' => 'progress']],
    'period' => [['period' => '7']],
    'service' => [['service' => 'web-design', 'period' => '0']],
    'search' => [['q' => 'Harbour']],
    'everything' => [['status' => 'closed', 'period' => '90', 'service' => 'web-design', 'q' => 'Saltwater']],
]);

it('writes the reference columns, then the contact fields', function () {
    Lead::factory()->create([
        'reference' => 'LD-0001', 'name' => 'Alex Morgan', 'company' => 'Harbourline', 'service' => 'web-design', 'status' => 'progress',
        'source_page' => '/contact', 'email' => 'alex@harbourline.in', 'phone' => null, 'city' => 'Kolkata', 'budget' => '5l-plus',
        'message' => "Line one,\nline \"two\"", 'created_at' => Carbon::parse('2026-10-30 10:42', 'Asia/Kolkata')->utc(),
    ]);

    $rows = csvRows($this->get(route('leads.export'))->streamedContent());

    expect($rows[0])->toBe(['Lead ID', 'Name', 'Company', 'Service', 'Status', 'Source page', 'Received', 'Email', 'Phone', 'City', 'Budget', 'Message'])
        ->and($rows[1])->toBe(['LD-0001', 'Alex Morgan', 'Harbourline', 'Web Design', 'In Progress', '/contact', '2026-10-30 10:42', 'alex@harbourline.in', '', 'Kolkata', 'Above ₹5 lakh', "Line one,\nline \"two\""]);
});

it('starts with the UTF-8 BOM and is named gigastack-leads-YYYY-MM-DD.csv', function () {
    Lead::factory()->create(['name' => 'Zoë Fernández']);

    $response = $this->get(route('leads.export'));

    expect(substr($response->streamedContent(), 0, 3))->toBe("\xEF\xBB\xBF")
        ->and($response->streamedContent())->toContain('Zoë Fernández')
        ->and($response->headers->get('content-disposition'))->toContain('gigastack-leads-2026-10-30.csv')
        ->and($response->headers->get('content-type'))->toContain('text/csv');
});

it('writes spreadsheet formulas as text', function () {
    Lead::factory()->create(['name' => '=HYPERLINK("http://x","click")', 'company' => '@SUM(A1)', 'phone' => '+91 98300 00000', 'city' => '-2+3']);

    $row = csvRows($this->get(route('leads.export'))->streamedContent())[1];

    expect($row[1])->toBe('\'=HYPERLINK("http://x","click")')
        ->and($row[2])->toBe("'@SUM(A1)")
        ->and($row[8])->toBe("'+91 98300 00000")
        ->and($row[9])->toBe("'-2+3");
});

it('refuses Content Editors', function () {
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::ContentEditor->value)));

    $this->get(route('leads.export'))->assertForbidden();
});

it('names the count and the filters in the dialog, and says when nothing matches', function () {
    referenceLeads(8);

    Livewire::withQueryParams(['status' => 'new'])->test(LeadInbox::class)
        ->assertSee('Export 2 leads')
        ->assertSeeInOrder(['Filters applied', 'Status: New', 'Last 30 days'])
        ->assertSee('UTF-8 CSV, safe to open in Excel')
        ->set('status', 'qualified')->set('q', 'Sneha')
        ->assertSee('Export 1 lead')
        ->set('q', 'nobody')
        ->assertSee('Export 0 leads')
        ->assertSee('No leads match these filters');
});
