<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Models\LeadNote;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;

/**
 * C6 in a real browser: reference/cms lead-detail, lead-detail-saved and lead-detail-email-notice at 1440
 * in both themes, with no JavaScript errors or accessibility issues.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->travelTo(Carbon::parse('2026-10-30 15:10', 'Asia/Kolkata'));
    $this->manager = tap(User::factory()->create(['name' => 'Neha Das']), fn (User $user) => $user->assignRole(Role::LeadManager->value));
    $this->actingAs($this->manager);
    referenceLeads(8);
    $this->lead = Lead::query()->where('reference', 'LD-0148')->firstOrFail();
    $this->lead->forceFill(['email' => 'alex@harbourline.in', 'message' => 'We need a clearer website for our accounting practice — service pages clients understand and an enquiry form that works.', 'city' => 'Kolkata', 'budget' => 'not-sure'])->save();
    LeadNote::factory()->create(['lead_id' => $this->lead->id, 'user_id' => $this->manager->id, 'body' => 'Read. Matches Launch offer; reply with discovery questions.', 'created_at' => Carbon::parse('2026-10-30 11:05', 'Asia/Kolkata')->utc()]);
});

function openLead(User $user, ThemePreference $theme): mixed
{
    $user->forceFill(['theme' => $theme])->save();

    return visit('/leads/LD-0148')->resize(1440, 1024)->assertScript('document.documentElement.dataset.theme', $theme->value);
}

it('shows the lead', function (ThemePreference $theme) {
    openLead($this->manager, $theme)
        ->assertSee('LD-0148 · Alex Morgan')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'lead-detail-'.$theme->value);
})->with(ThemePreference::cases());

it('saves the status and a note', function (ThemePreference $theme) {
    openLead($this->manager, $theme)
        ->select('#lead-status', 'progress')
        ->type('#note', 'Called back — wants a scope call next week.')
        ->click('#save')
        ->assertSee('Lead updated')
        ->assertSeeIn('#badge', 'In Progress')
        ->assertSeeIn('#notes', 'Called back — wants a scope call next week.')
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: 'lead-detail-saved-'.$theme->value);
})->with(ThemePreference::cases());

it('shows the email notice', function (ThemePreference $theme) {
    $this->lead->forceFill(['notification_failed_at' => now()])->save();

    openLead($this->manager, $theme)
        ->assertSee('Notification email not delivered — retrying.')
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'lead-detail-email-notice-'.$theme->value);
})->with(ThemePreference::cases());
