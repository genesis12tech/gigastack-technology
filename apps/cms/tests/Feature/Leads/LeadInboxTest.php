<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Leads\Models\Lead;
use App\Livewire\Leads\LeadInbox;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

/*
| The lead inbox (reference/cms lead-inbox, -empty, -loading; FR-C12): status cards, filters kept in the
| address, 8 leads a page and a dot on leads nobody has opened yet.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->manager = tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::LeadManager->value));
    $this->actingAs($this->manager);
});

it('shows the reference columns and "Showing 1–8 of N leads"', function () {
    Lead::factory()->count(9)->sequence(fn ($s) => ['reference' => sprintf('LD-%04d', $s->index + 1), 'created_at' => now()->subHours($s->index + 1)])->create();
    Lead::factory()->create(['reference' => 'LD-0100', 'name' => 'Alex Morgan', 'company' => 'Harbourline Accounting', 'service' => 'web-design', 'source_page' => '/services/web-design', 'created_at' => now()]);

    $this->get(route('leads.index'))->assertOk()
        ->assertSeeInOrder(['Operations', 'Leads', 'Enquiries from the website. Only Administrators and Lead Managers can see this page.', 'Export CSV'])
        ->assertSeeInOrder(['Lead', 'Name / company', 'Service', 'Status', 'Source page', 'Received'])
        ->assertSeeInOrder(['LD-0100', 'Alex Morgan', 'Harbourline Accounting', 'Web Design', 'New', '/services/web-design'])
        ->assertSee('Showing 1–8 of 10 leads');
});

it('keeps status, period, service and search in the URL', function () {
    Livewire::withQueryParams(['status' => 'progress', 'period' => '7', 'service' => 'web-design', 'q' => 'acme'])
        ->test(LeadInbox::class)
        ->assertSet('status', 'progress')->assertSet('period', '7')->assertSet('service', 'web-design')->assertSet('q', 'acme')
        ->call('clear')
        ->assertSet('status', '')->assertSet('period', '30')->assertSet('service', '')->assertSet('q', '');
});

it('counts New and In Progress overall, and Qualified and Closed this month in India time', function () {
    // 1 Nov 2026, 01:00 IST is still 31 Oct in UTC.
    $this->travelTo(Carbon::parse('2026-11-01 01:00', 'Asia/Kolkata'));
    Lead::factory()->create(['status' => 'new', 'created_at' => now()->subMonths(3)]);
    Lead::factory()->create(['status' => 'progress']);
    Lead::factory()->create(['status' => 'progress']);
    Lead::factory()->create(['status' => 'qualified', 'status_changed_at' => Carbon::parse('2026-10-31 23:30', 'Asia/Kolkata')->utc()]);
    Lead::factory()->create(['status' => 'qualified', 'status_changed_at' => Carbon::parse('2026-11-01 00:30', 'Asia/Kolkata')->utc()]);
    Lead::factory()->create(['status' => 'closed', 'status_changed_at' => Carbon::parse('2026-10-15 10:00', 'Asia/Kolkata')->utc()]);

    Livewire::test(LeadInbox::class)->assertViewHas('cards', ['New' => 1, 'In Progress' => 2, 'Qualified this month' => 1, 'Closed this month' => 0]);
});

it('shows the new dot until the lead is opened', function () {
    Lead::factory()->create(['reference' => 'LD-0001', 'read_at' => null]);
    Lead::factory()->create(['reference' => 'LD-0002', 'read_at' => now()]);

    $html = Livewire::test(LeadInbox::class)->html();

    expect(substr_count($html, 'class="new-dot"'))->toBe(1)
        ->and($html)->toMatch('#<tr class="is-new"[^>]*>.*?LD-0001#s');
});

it('shows "No enquiries yet." with Export disabled when there are no leads', function () {
    Livewire::test(LeadInbox::class)
        ->assertSee('No enquiries yet.')
        ->assertSee('New enquiries from the website appear here as soon as they are saved.')
        ->assertSeeHtml('title="Nothing to export yet"');
});

it('shows "No enquiries match these filters" with Clear filters', function () {
    Lead::factory()->create(['status' => 'new']);

    Livewire::test(LeadInbox::class)->set('status', 'closed')
        ->assertSee('No enquiries match these filters')
        ->assertSee('Clear filters')
        ->assertDontSee('No enquiries yet.');
});

it('refuses Content Editors', function () {
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::ContentEditor->value)));

    $this->get(route('leads.index'))->assertForbidden();
});
