<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Leads\Actions\RecordLead;
use App\Domain\Leads\Enums\LeadStatus;
use App\Domain\Leads\Jobs\SendLeadNotification;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Notifications\NewLeadNotification;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Testing\Fakes\NotificationFake;

/*
| An enquiry becomes a lead with the next reference, and the team is told by a queued email (FR-C12).
| While the email fails, the lead shows the email notice.
*/

beforeEach(fn () => $this->seed(RoleSeeder::class));

function enquiry(array $overrides = []): array
{
    return [
        'name' => 'Alex Morgan', 'email' => 'alex@harbourline.in', 'company' => 'Harbourline Accounting',
        'phone' => null, 'city' => 'Kolkata', 'budget' => 'not-sure', 'service' => 'web-design',
        'message' => 'We need a clearer website for our accounting practice.', 'sourcePage' => '/services/web-design',
        ...$overrides,
    ];
}

function staff(Role $role, bool $enabled = true): User
{
    return tap(User::factory()->create(['disabled_at' => $enabled ? null : now()]), fn (User $user) => $user->assignRole($role->value));
}

it('records a lead with the next reference and status New', function () {
    Queue::fake();

    $lead = app(RecordLead::class)->handle(enquiry(), 'key-1');

    expect($lead->reference)->toBe('LD-0001')
        ->and($lead->status)->toBe(LeadStatus::New)
        ->and($lead->source_page)->toBe('/services/web-design')
        ->and($lead->company)->toBe('Harbourline Accounting');
    Queue::assertPushed(SendLeadNotification::class, 1);
});

it('returns the same lead for a repeated idempotency key, without a second reference or mail', function () {
    Queue::fake();

    $first = app(RecordLead::class)->handle(enquiry(), 'key-1');
    $again = app(RecordLead::class)->handle(enquiry(), 'key-1');

    expect($again->id)->toBe($first->id)
        ->and(Lead::query()->count())->toBe(1)
        ->and(app(RecordLead::class)->handle(enquiry(), 'key-2')->reference)->toBe('LD-0002');
    Queue::assertPushed(SendLeadNotification::class, 2);
});

it('queues one notification mail to enabled Administrators and Lead Managers only', function () {
    Notification::fake();
    $admin = staff(Role::Administrator);
    $manager = staff(Role::LeadManager);
    $editor = staff(Role::ContentEditor);
    $disabled = staff(Role::Administrator, enabled: false);

    app(RecordLead::class)->handle(enquiry(), 'key-1'); // the sync queue runs the job now

    Notification::assertSentTo([$admin, $manager], NewLeadNotification::class);
    Notification::assertNotSentTo([$editor, $disabled], NewLeadNotification::class);
    Notification::assertCount(2);
});

it('writes the new-lead email with the lead, as the PR lists it', function () {
    $lead = Lead::factory()->create(['reference' => 'LD-0007', 'name' => 'Alex Morgan', 'company' => 'Harbourline', 'service' => 'web-design', 'source_page' => '/contact']);

    $mail = (new NewLeadNotification($lead))->toMail(staff(Role::Administrator));

    expect($mail->subject)->toBe('New lead LD-0007 · Web Design')
        ->and($mail->introLines[0])->toBe('Alex Morgan (Harbourline) sent an enquiry from /contact.')
        ->and($mail->actionText)->toBe('Open lead');
});

it('marks the lead while the mail fails and clears it once sent', function () {
    staff(Role::Administrator);
    $lead = Lead::factory()->create();

    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('SMTP down'));
    expect(fn () => (new SendLeadNotification($lead))->handle())->toThrow(RuntimeException::class);
    expect($lead->fresh()->notificationFailed())->toBeTrue();

    Notification::swap(new NotificationFake);
    (new SendLeadNotification($lead))->handle();
    expect($lead->fresh()->notificationFailed())->toBeFalse();
});

it('returns the lead a racing duplicate saved first, without a second mail', function () {
    Queue::fake();
    $winner = Lead::factory()->create(['idempotency_key' => 'race-key']);
    // The racing request's existence check ran before the winner committed: its first lookup finds nothing.
    $misses = 1;
    Lead::addGlobalScope('race', function ($query) use (&$misses): void {
        if ($misses-- > 0) {
            $query->whereRaw('1 = 0');
        }
    });

    try {
        $lead = app(RecordLead::class)->handle(enquiry(), 'race-key');
    } finally {
        Lead::clearBootedModels();
    }

    expect($lead->id)->toBe($winner->id)
        ->and(Lead::query()->count())->toBe(1);
    Queue::assertNothingPushed();
});
