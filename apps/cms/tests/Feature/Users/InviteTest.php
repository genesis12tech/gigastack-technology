<?php

use App\Domain\Identity\Actions\AcceptInvite;
use App\Domain\Identity\Actions\InviteUser;
use App\Domain\Identity\Actions\UpdateUser;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\InvalidInvite;
use App\Domain\Identity\LastAdministrator;
use App\Domain\Identity\Notifications\InviteNotification;
use App\Livewire\Auth\SetPassword;
use App\Livewire\Users\UserEditor;
use App\Livewire\Users\UsersList;
use App\Models\User;
use App\Support\UserActivity;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/**
 * Add user (reference/cms user-edit "#new", FR-C14): an invite with a signed set-password link that lasts
 * 48 hours. A used link, or one replaced by a re-invite, no longer works.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = tap(User::factory()->create(['name' => 'Stephanie', 'email' => 'stephanie@gigastacktechnology.in', 'password' => 'correct-horse-battery']), fn (User $user) => $user->assignRole(Role::Administrator->value));
    $this->actingAs($this->admin);
    Notification::fake();
});

/**
 * The set-password link in the last invite sent to this user.
 */
function inviteLink(User $user): string
{
    $link = null;
    Notification::assertSentTo($user, InviteNotification::class, function (InviteNotification $notification) use (&$link): bool {
        $link = $notification->url;

        return true;
    });

    return (string) $link;
}

it('shows the Add user form', function () {
    Livewire::test(UserEditor::class)
        ->assertSee('Add user')
        ->assertSee('We’ll email them a link to set their own password. It expires in 48 hours. Pick the smallest role they need.')
        ->assertSee('Send invite')
        ->assertSee('Nothing yet — the invite is recorded here once sent.')
        ->assertSet('role', 'content_editor')
        ->assertDontSeeHtml('id="enabled"');
});

it('is for Administrators only', function () {
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::LeadManager->value)));

    $this->get('/users/new')->assertForbidden();
});

it('Add user sends a signed 48-hour invite after the password confirm, with the toast', function () {
    $this->freezeSecond();

    $editor = Livewire::test(UserEditor::class)
        ->set('name', 'Arjun Rao')
        ->set('email', 'Arjun@Example.com')
        ->set('role', 'lead_manager')
        ->call('save')
        ->assertDispatched('open-reauth');

    expect(User::where('email', 'arjun@example.com')->exists())->toBeFalse();

    $editor->set('confirmablePassword', 'correct-horse-battery')->call('confirmPassword')->assertHasNoErrors();

    $arjun = User::where('email', 'arjun@example.com')->firstOrFail();
    $editor->assertRedirect(route('users.edit', $arjun));
    expect(session('toast'))->toBe(['message' => 'Invite sent to arjun@example.com'])
        ->and($arjun->cmsRole())->toBe(Role::LeadManager)
        ->and($arjun->invited_at)->not->toBeNull()
        ->and($arjun->invited_by)->toBe($this->admin->id)
        ->and($arjun->invite_accepted_at)->toBeNull()
        ->and(UserActivity::for($arjun)[0]['text'])->toBe('Invited as Lead Manager by Stephanie');

    $link = inviteLink($arjun);
    parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
    expect((int) $query['expires'])->toBe(now()->addHours(48)->getTimestamp())
        ->and($link)->toContain('/invite/'.$arjun->id);

    $mail = (new InviteNotification($link, 'Stephanie', Role::LeadManager))->toMail($arjun);
    expect($mail->subject)->toBe('You’re invited to the Gigastack Technology CMS')
        ->and($mail->introLines)->toContain('Stephanie added you as Lead Manager. Set your password to sign in.')
        ->and($mail->actionText)->toBe('Set password')
        ->and($mail->outroLines)->toContain('This link expires in 48 hours.');
});

it('lists a pending invite as Invited', function () {
    app(InviteUser::class)->handle('Arjun Rao', 'arjun@example.com', Role::ContentEditor, $this->admin);

    Livewire::test(UsersList::class)->assertSeeHtml('Invited');
});

it('the link sets a password and signs in', function () {
    $arjun = app(InviteUser::class)->handle('Arjun Rao', 'arjun@example.com', Role::ContentEditor, $this->admin);
    $link = inviteLink($arjun);
    auth()->logout();

    $this->get($link)->assertOk()->assertSee('Set your password')->assertSee('New password')->assertSee('Confirm password');

    parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
    Livewire::withQueryParams($query)->test(SetPassword::class, ['user' => $arjun])
        ->set('password', 'a-long-new-password')
        ->set('password_confirmation', 'a-long-new-password')
        ->call('save')
        ->assertRedirect(route('dashboard'));

    $arjun->refresh();
    expect(Hash::check('a-long-new-password', $arjun->password))->toBeTrue()
        ->and($arjun->invite_accepted_at)->not->toBeNull()
        ->and($arjun->email_verified_at)->not->toBeNull()
        ->and(auth()->id())->toBe($arjun->id)
        ->and(UserActivity::for($arjun)[0]['text'])->toBe('Accepted invite and set password');
});

it('a link older than 48 hours shows the expired message', function () {
    $arjun = app(InviteUser::class)->handle('Arjun Rao', 'arjun@example.com', Role::ContentEditor, $this->admin);
    $link = inviteLink($arjun);
    auth()->logout();

    $this->travel(48)->hours();
    $this->travel(1)->minutes();

    $this->get($link)->assertOk()
        ->assertSee('This link has expired. Ask an Administrator to send a new invite.')
        ->assertDontSee('New password');
});

it('a tampered link shows the expired message', function () {
    $arjun = app(InviteUser::class)->handle('Arjun Rao', 'arjun@example.com', Role::ContentEditor, $this->admin);
    auth()->logout();

    $this->get(str_replace('signature=', 'signature=0', inviteLink($arjun)))
        ->assertSee('This link has expired. Ask an Administrator to send a new invite.');
});

it('a used link, or one replaced by a re-invite, shows the expired message and changes nothing', function () {
    $arjun = app(InviteUser::class)->handle('Arjun Rao', 'arjun@example.com', Role::ContentEditor, $this->admin);
    $first = inviteLink($arjun);
    parse_str((string) parse_url($first, PHP_URL_QUERY), $firstQuery);

    $this->travel(5)->minutes();
    Notification::fake();
    $again = app(InviteUser::class)->handle('Arjun Rao', 'arjun@example.com', Role::LeadManager, $this->admin);
    expect($again->id)->toBe($arjun->id)
        ->and($again->cmsRole())->toBe(Role::LeadManager);
    $second = inviteLink($arjun);
    auth()->logout();

    $this->get($first)->assertSee('This link has expired. Ask an Administrator to send a new invite.');
    expect(fn () => app(AcceptInvite::class)->handle($arjun->fresh(), (int) $firstQuery['v'], 'a-long-new-password'))->toThrow(InvalidInvite::class);

    parse_str((string) parse_url($second, PHP_URL_QUERY), $query);
    app(AcceptInvite::class)->handle($arjun->fresh(), (int) $query['v'], 'the-first-password');
    $hash = $arjun->fresh()->password;

    $this->get($second)->assertSee('This link has expired. Ask an Administrator to send a new invite.');
    expect(fn () => app(AcceptInvite::class)->handle($arjun->fresh(), (int) $query['v'], 'a-second-password'))->toThrow(InvalidInvite::class)
        ->and($arjun->fresh()->password)->toBe($hash);
});

it('refuses a disabled user’s link', function () {
    $arjun = app(InviteUser::class)->handle('Arjun Rao', 'arjun@example.com', Role::ContentEditor, $this->admin);
    parse_str((string) parse_url(inviteLink($arjun), PHP_URL_QUERY), $query);
    $arjun->forceFill(['disabled_at' => now()])->save();

    expect(fn () => app(AcceptInvite::class)->handle($arjun->fresh(), (int) $query['v'], 'a-long-new-password'))->toThrow(InvalidInvite::class);
});

it('adding an accepted user’s email says "This email is already used."', function () {
    User::factory()->create(['email' => 'priya@gigastacktechnology.in']);

    Livewire::test(UserEditor::class)
        ->set('name', 'Priya')
        ->set('email', 'PRIYA@gigastacktechnology.in')
        ->call('save')
        ->assertHasErrors(['email'])
        ->assertSee('This email is already used.')
        ->assertNotDispatched('open-reauth');
});

it('re-invites a user who has not accepted yet', function () {
    session()->passwordConfirmed();
    $arjun = app(InviteUser::class)->handle('Arjun Rao', 'arjun@example.com', Role::ContentEditor, $this->admin);

    Livewire::test(UserEditor::class)
        ->set('name', 'Arjun Rao')
        ->set('email', 'arjun@example.com')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('users.edit', $arjun));

    expect(User::where('email', 'arjun@example.com')->count())->toBe(1)
        ->and(session('toast'))->toBe(['message' => 'Invite sent to arjun@example.com']);
});

it('short or mismatched passwords show the new errors', function () {
    $arjun = app(InviteUser::class)->handle('Arjun Rao', 'arjun@example.com', Role::ContentEditor, $this->admin);
    parse_str((string) parse_url(inviteLink($arjun), PHP_URL_QUERY), $query);
    auth()->logout();

    Livewire::withQueryParams($query)->test(SetPassword::class, ['user' => $arjun])
        ->set('password', 'short')
        ->set('password_confirmation', 'short')
        ->call('save')
        ->assertHasErrors(['password'])
        ->assertSee('Use at least 12 characters.')
        ->set('password', 'a-long-new-password')
        ->set('password_confirmation', 'a-different-password')
        ->call('save')
        ->assertSee('The passwords don’t match.');

    expect($arjun->fresh()->invite_accepted_at)->toBeNull();
});

it('records "Account created" for seeded users', function () {
    $this->seed(UserSeeder::class);

    $neha = User::where('email', 'neha@gigastacktechnology.in')->firstOrFail();
    expect(UserActivity::for($neha))->toHaveCount(1)
        ->and(UserActivity::for($neha)[0]['text'])->toBe('Account created');
});

it('signs the path, so the link works on whichever host serves the CMS', function () {
    $arjun = app(InviteUser::class)->handle('Arjun Rao', 'arjun@example.com', Role::ContentEditor, $this->admin);
    $path = str_replace(url('/'), '', inviteLink($arjun));
    auth()->logout();

    $this->get('http://cms.example.test'.$path)->assertOk()->assertSee('New password');
});

it('voids the old link and invites the new address when a pending invitee’s email changes', function () {
    $arjun = app(InviteUser::class)->handle('Arjun Rao', 'arjun@gmial.com', Role::Administrator, $this->admin);
    $old = inviteLink($arjun);
    Notification::fake();

    app(UpdateUser::class)->handle($arjun->fresh(), 'Arjun Rao', 'arjun@gmail.com', Role::Administrator, true, $this->admin);

    auth()->logout();
    $this->get(str_replace(url('/'), '', $old))->assertSee('This link has expired. Ask an Administrator to send a new invite.');
    Notification::assertNotSentTo($arjun->fresh(), VerifyEmail::class);
    $this->get(str_replace(url('/'), '', inviteLink($arjun->fresh())))->assertSee('New password');
    expect(UserActivity::for($arjun)[0]['text'])->toBe('Details updated by Stephanie · invite sent to the new email');
});

it('does not count a pending invitee as an enabled Administrator', function () {
    $pending = app(InviteUser::class)->handle('Arjun Rao', 'arjun@example.com', Role::Administrator, $this->admin);
    $neha = tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::LeadManager->value));

    expect(UpdateUser::wouldLeaveNoAdministrator($this->admin, Role::Administrator, false))->toBeTrue()
        ->and(fn () => app(UpdateUser::class)->handle($this->admin, 'Stephanie', $this->admin->email, Role::Administrator, false, $neha))
        ->toThrow(LastAdministrator::class);
    expect($pending->fresh()->cmsRole())->toBe(Role::Administrator);
});

it('checks the form again when the invite is sent after the password', function () {
    User::factory()->create(['email' => 'priya@gigastacktechnology.in']);

    Livewire::test(UserEditor::class)
        ->set('name', 'Arjun Rao')->set('email', 'arjun@example.com')
        ->call('save')->assertDispatched('open-reauth')
        ->set('email', 'priya@gigastacktechnology.in')->set('role', 'superuser')
        ->set('confirmablePassword', 'correct-horse-battery')->call('confirmPassword')
        ->assertHasErrors(['email', 'role'])
        ->assertNoRedirect();

    expect(User::where('email', 'arjun@example.com')->exists())->toBeFalse();
});
