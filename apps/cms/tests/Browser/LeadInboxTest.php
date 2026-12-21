<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;

/**
 * C6 in a real browser: reference/cms lead-inbox and lead-inbox-empty at 1440 in both themes, with no
 * JavaScript errors or accessibility issues. Screenshots are compared by eye with the reference files.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->travelTo(Carbon::parse('2026-10-30 12:00', 'Asia/Kolkata'));
    $this->manager = tap(User::factory()->create(['name' => 'Neha Das']), fn (User $user) => $user->assignRole(Role::LeadManager->value));
    $this->actingAs($this->manager);
});

function openInbox(User $user, ThemePreference $theme, string $query = ''): mixed
{
    $user->forceFill(['theme' => $theme])->save();

    return visit('/leads'.$query)->resize(1440, 1024)->assertScript('document.documentElement.dataset.theme', $theme->value);
}

it('shows the inbox', function (ThemePreference $theme) {
    referenceLeads();

    openInbox($this->manager, $theme)
        ->assertTitle('Leads · Gigastack Technology CMS')
        ->assertSee('Showing 1–8 of 48 leads')
        ->assertSee('LD-0148')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'lead-inbox-'.$theme->value);
})->with(ThemePreference::cases());

it('shows the empty inbox', function (ThemePreference $theme) {
    openInbox($this->manager, $theme)
        ->assertSee('No enquiries yet.')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'lead-inbox-empty-'.$theme->value);
})->with(ThemePreference::cases());

it('filters from the address and clears back to the defaults', function () {
    referenceLeads();

    openInbox($this->manager, ThemePreference::Light, '?status=qualified')
        ->assertSee('LD-0145')
        ->assertDontSee('LD-0148')
        ->click('#clear')
        ->assertSee('LD-0148')
        ->assertNoJavaScriptErrors();
});
