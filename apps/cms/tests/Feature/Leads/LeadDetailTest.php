<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Leads\Actions\UpdateLead;
use App\Domain\Leads\Enums\LeadStatus;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Models\LeadNote;
use App\Livewire\Leads\LeadDetail;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

/*
| Lead detail (reference/cms lead-detail and its saving, saved, error and email-notice states; FR-C12):
| the contact and enquiry, then the status and append-only notes.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->manager = tap(User::factory()->create(['name' => 'Neha Das']), fn (User $user) => $user->assignRole(Role::LeadManager->value));
    $this->actingAs($this->manager);
    $this->lead = Lead::factory()->create([
        'reference' => 'LD-0148', 'name' => 'Alex Morgan', 'email' => 'alex@harbourline.in', 'phone' => null,
        'company' => 'Harbourline Accounting', 'city' => 'Kolkata', 'budget' => '1.5l-5l', 'service' => 'web-design',
        'message' => 'We need a clearer website.', 'source_page' => '/services/web-design',
        'created_at' => Carbon::parse('2026-10-30 10:42', 'Asia/Kolkata')->utc(),
    ]);
});

it('shows the reference cards with City and Budget, and a dash for blanks', function () {
    $this->get('/leads/LD-0148')->assertOk()
        ->assertSee('LD-0148 · Alex Morgan')
        ->assertSeeInOrder(['Contact', 'Name', 'Alex Morgan', 'Email', 'alex@harbourline.in', 'Phone', '—', 'Company', 'Harbourline Accounting', 'City', 'Kolkata'])
        ->assertSeeInOrder(['Enquiry', 'Service', 'Web Design', 'Budget', '₹1.5 lakh – ₹5 lakh', 'Message', 'We need a clearer website.', 'Source page', '/services/web-design', 'Received', '30 Oct 2026, 10:42'])
        ->assertSeeInOrder(['Work on this lead', 'Status', 'New · In Progress · Qualified · Closed', 'Internal notes', 'Save changes']);
});

it('marks the lead read when it is opened', function () {
    $this->get('/leads/LD-0148')->assertOk();

    expect($this->lead->fresh()->read_at)->not->toBeNull();
});

it('saves the status and a note, newest note first, with "Lead updated"', function () {
    LeadNote::factory()->create(['lead_id' => $this->lead->id, 'user_id' => $this->manager->id, 'body' => 'Read. Matches Launch offer.', 'created_at' => now()->subHour()]);

    Livewire::test(LeadDetail::class, ['lead' => $this->lead])
        ->set('status', 'progress')
        ->set('note', 'Called back, wants a scope call next week.')
        ->call('save')
        ->assertDispatched('toast', message: 'Lead updated')
        ->assertSet('note', '')
        ->assertSeeInOrder(['In Progress', 'Called back, wants a scope call next week.', 'Read. Matches Launch offer.']);

    $lead = $this->lead->fresh();
    expect($lead->status)->toBe(LeadStatus::InProgress)
        ->and($lead->status_changed_at)->not->toBeNull()
        ->and($lead->notes()->count())->toBe(2);
});

it('adds the note once when a save is retried with the same key', function () {
    $component = Livewire::test(LeadDetail::class, ['lead' => $this->lead])->set('note', 'Sent the proposal.');
    $key = $component->get('clientKey');

    // The first save reached the server but the answer was lost; Retry sends the same note and key.
    app(UpdateLead::class)->handle($this->lead, LeadStatus::New, 'Sent the proposal.', $key, $this->manager);
    $component->call('save')->assertSet('saveFailed', false)->assertDispatched('toast', message: 'Lead updated');

    expect($this->lead->notes()->count())->toBe(1);
});

it('ignores a blank note', function () {
    Livewire::test(LeadDetail::class, ['lead' => $this->lead])->set('note', "  \n ")->call('save');

    expect($this->lead->notes()->count())->toBe(0);
});

it('shows the email notice while the notification email fails', function () {
    $this->lead->forceFill(['notification_failed_at' => now()])->save();

    $this->get('/leads/LD-0148')
        ->assertSee('Notification email not delivered — retrying.')
        ->assertSee('The lead is saved. You can work on it as normal.');
});

it('shows "Could not save. Retry safely." when the save fails, and keeps what was typed', function () {
    LeadNote::creating(fn () => throw new RuntimeException('database went away'));

    Livewire::test(LeadDetail::class, ['lead' => $this->lead])
        ->set('note', 'Called back.')
        ->call('save')
        ->assertSet('saveFailed', true)
        ->assertSet('note', 'Called back.')
        ->assertSee('Could not save. Retry safely.')
        ->assertNotDispatched('toast');
});

it('refuses Content Editors', function () {
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::ContentEditor->value)));

    $this->get('/leads/LD-0148')->assertForbidden();
});
