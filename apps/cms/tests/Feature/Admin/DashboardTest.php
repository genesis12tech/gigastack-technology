<?php

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Identity\Enums\Role;
use App\Domain\Leads\Enums\LeadStatus;
use App\Domain\Leads\Models\Lead;
use App\Domain\Media\Models\MediaAsset;
use App\Models\User;
use Database\Seeders\RoleSeeder;

/**
 * FR-C02: one card per permitted area with live counts (reference/cms dashboard and
 * dashboard-content-editor). A Lead Manager has the Leads card only.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function dashboardUser(Role $role): User
{
    return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role->value));
}

/**
 * The start of a reference card, up to its icon.
 */
function cardStart(string $icon): string
{
    return '<article class="card task-card"><div class="task-head"><span class="icon-badge"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"  aria-hidden="true"  class="icon lucide lucide-'.$icon.'">';
}

it('shows an Administrator a card for every area, in the reference order', function () {
    $this->actingAs(dashboardUser(Role::Administrator))->get('/')
        ->assertOk()
        ->assertSee('<div class="grid-4">', false)
        ->assertSeeInOrder(['<h2 class="h4">Pages</h2>', '<h2 class="h4">Services</h2>', '<h2 class="h4">Case Studies</h2>', '<h2 class="h4">Insights</h2>', '<h2 class="h4">Media</h2>', '<h2 class="h4">Leads</h2>', '<h2 class="h4">Users &amp; Roles</h2>'], false)
        ->assertDontSee('<h2 class="h4">Site Settings</h2>', false);
});

it('shows a Content Editor the five content cards, as dashboard-content-editor does', function () {
    $this->actingAs(dashboardUser(Role::ContentEditor))->get('/')
        ->assertSeeInOrder(['<h2 class="h4">Pages</h2>', '<h2 class="h4">Services</h2>', '<h2 class="h4">Case Studies</h2>', '<h2 class="h4">Insights</h2>', '<h2 class="h4">Media</h2>'], false)
        ->assertDontSee('<h2 class="h4">Leads</h2>', false)
        ->assertDontSee('<h2 class="h4">Users &amp; Roles</h2>', false);
});

it('shows a Lead Manager the Leads card only', function () {
    $this->actingAs(dashboardUser(Role::LeadManager))->get('/')
        ->assertSee('<h2 class="h4">Leads</h2>', false)
        ->assertDontSee('<h2 class="h4">Pages</h2>', false)
        ->assertDontSee('<h2 class="h4">Users &amp; Roles</h2>', false);
});

it('renders each card as the reference does', function () {
    $this->actingAs(dashboardUser(Role::Administrator))->get('/')
        ->assertSee(cardStart('file-text'), false)
        ->assertSee('</svg></span></div><h2 class="h4">Pages</h2><p><span class="kpi-num">0</span> <span class="small muted">pages</span></p><a class="link" href="'.route('pages.index').'">Open <svg', false)
        ->assertSee('class="icon-sm arrow lucide lucide-arrow-right"', false);
});

it('counts what each area holds, live', function () {
    foreach (['home', 'about', 'contact', 'services-hub'] as $key) {
        Page::factory()->create(['key' => $key]);
    }
    LegalPage::factory()->count(2)->create();
    Service::factory()->count(5)->create();
    CaseStudy::factory()->published()->count(2)->create();
    CaseStudy::factory()->create();
    Insight::factory()->published()->count(3)->create();
    MediaAsset::factory()->count(24)->create();
    Lead::factory()->count(2)->create(['status' => LeadStatus::New]);
    Lead::factory()->create(['status' => LeadStatus::Closed]);
    $admin = dashboardUser(Role::Administrator);
    User::factory()->count(2)->create();

    $this->actingAs($admin)->get('/')
        ->assertSee('<h2 class="h4">Pages</h2><p><span class="kpi-num">5</span> <span class="small muted">pages</span></p>', false)
        ->assertSee('<h2 class="h4">Services</h2><p><span class="kpi-num">5</span> <span class="small muted">services</span></p>', false)
        ->assertSee('<h2 class="h4">Case Studies</h2><p><span class="kpi-num">2 of 3</span> <span class="small muted">published</span></p>', false)
        ->assertSee('<h2 class="h4">Insights</h2><p><span class="kpi-num">3 of 3</span> <span class="small muted">published</span></p>', false)
        ->assertSee('<h2 class="h4">Media</h2><p><span class="kpi-num">24</span> <span class="small muted">files</span></p>', false)
        ->assertSee('<span class="count" aria-label="2 new leads">2</span></div><h2 class="h4">Leads</h2><p><span class="kpi-num">2</span> <span class="small muted">new</span></p>', false)
        ->assertSee('<h2 class="h4">Users &amp; Roles</h2><p><span class="kpi-num">'.User::query()->count().'</span> <span class="small muted">users</span></p>', false);
});

it('uses the singular for one, and shows no lead badge when nothing is new', function () {
    Page::factory()->create(['key' => 'home']);
    Lead::factory()->create(['status' => LeadStatus::InProgress]);

    $this->actingAs(dashboardUser(Role::Administrator))->get('/')
        ->assertSee('<span class="kpi-num">1</span> <span class="small muted">page</span>', false)
        ->assertSee('<span class="kpi-num">1</span> <span class="small muted">user</span>', false)
        ->assertSee('<span class="icon-badge"><svg', false)
        ->assertDontSee('class="count"', false)
        ->assertSee('<h2 class="h4">Leads</h2><p><span class="kpi-num">0</span> <span class="small muted">new</span></p>', false);
});

it('names one new lead in the singular for screen readers', function () {
    Lead::factory()->create(['status' => LeadStatus::New]);

    $this->actingAs(dashboardUser(Role::LeadManager))->get('/')
        ->assertSee('<span class="count" aria-label="1 new lead">1</span>', false);
});

it('marks new leads on the sidebar Leads item, as the reference does', function () {
    Lead::factory()->count(2)->create(['status' => LeadStatus::New]);

    $this->actingAs(dashboardUser(Role::LeadManager))->get('/')
        ->assertSee('Leads<span class="count" aria-label="2 new leads">2</span></a>', false);
});

it('shows no sidebar mark when nothing is new', function () {
    $this->actingAs(dashboardUser(Role::Administrator))->get('/')
        ->assertSee('Leads</a>', false);
});
