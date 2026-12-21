<?php

use App\Domain\Identity\Actions\UpdateUser;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\LastAdministrator;
use App\Livewire\Users\UserEditor;
use App\Models\User;
use App\Support\UserActivity;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

/**
 * Edit user (reference/cms user-edit, FR-C14): role and access changes need the password again, nobody
 * disables or demotes themselves, one Administrator always stays enabled, and every change is recorded.
 */
function cmsUser(string $name, Role $role, array $attributes = []): User
{
    return tap(User::factory()->create(['name' => $name, 'email' => str($name)->before(' ')->lower().'@gigastacktechnology.in', ...$attributes]), fn (User $user) => $user->assignRole($role->value));
}

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = cmsUser('Stephanie', Role::Administrator, ['password' => 'correct-horse-battery']);
    $this->neha = cmsUser('Neha Das', Role::LeadManager);
    $this->actingAs($this->admin);
});

it('opens with the user’s details, role and access', function () {
    Livewire::test(UserEditor::class, ['user' => $this->neha])
        ->assertSet('name', 'Neha Das')
        ->assertSet('email', 'neha@gigastacktechnology.in')
        ->assertSet('role', 'lead_manager')
        ->assertSet('enabled', true)
        ->assertSee('Edit user')
        ->assertSee('Removing access takes effect immediately. New permissions apply at their next sign-in.')
        ->assertSee('Every change to roles and access is recorded with who made it.');
});

it('is for Administrators only', function () {
    $this->actingAs($this->neha);

    $this->get('/users/'.$this->admin->id)->assertForbidden();
});

it('changes the role after confirming the password, and logs it', function () {
    $editor = Livewire::test(UserEditor::class, ['user' => $this->neha])
        ->set('role', 'content_editor')
        ->call('save')
        ->assertDispatched('open-confirm', name: 'role-confirm')
        ->assertSee('Change Neha’s role?')
        ->assertSee('Neha Das will lose access to Leads immediately and be signed out. Access to Pages, Services, Case Studies, Insights and Media starts at their next sign-in.');

    expect($this->neha->fresh()->cmsRole())->toBe(Role::LeadManager);

    $editor->call('confirmRole')->assertDispatched('open-reauth');
    expect($this->neha->fresh()->cmsRole())->toBe(Role::LeadManager);

    $editor->set('confirmablePassword', 'correct-horse-battery')
        ->call('confirmPassword')
        ->assertHasNoErrors()
        ->assertDispatched('toast', message: 'Saved — removed access applies now; new access at next sign-in');

    expect($this->neha->fresh()->cmsRole())->toBe(Role::ContentEditor)
        ->and(UserActivity::for($this->neha)[0]['text'])->toBe('Role changed from Lead Manager to Content Editor by Stephanie · signed out of all sessions');
});

it('asks before making someone an Administrator, and does not sign them out', function () {
    session()->passwordConfirmed();
    DB::table('sessions')->insert(['id' => 'neha-1', 'user_id' => $this->neha->id, 'payload' => '', 'last_activity' => time()]);

    Livewire::test(UserEditor::class, ['user' => $this->neha])
        ->set('role', 'administrator')
        ->call('save')
        ->assertSee('Make Neha an Administrator?')
        ->assertSee('Neha Das will be able to manage everything, including Users &amp; Roles. This applies at their next sign-in.', false)
        ->assertSee('Make Administrator')
        ->call('confirmRole')
        ->assertNotDispatched('open-reauth')
        ->assertDispatched('toast', message: 'Saved — Administrator access applies at their next sign-in');

    expect($this->neha->fresh()->cmsRole())->toBe(Role::Administrator)
        ->and(DB::table('sessions')->where('user_id', $this->neha->id)->count())->toBe(1)
        ->and(UserActivity::for($this->neha)[0]['text'])->toBe('Role changed from Lead Manager to Administrator by Stephanie');
});

it('asks for the password once per 15 minutes', function () {
    $priya = cmsUser('Priya Ghosh', Role::ContentEditor);

    Livewire::test(UserEditor::class, ['user' => $this->neha])
        ->set('role', 'content_editor')->call('save')->call('confirmRole')
        ->assertDispatched('open-reauth')
        ->set('confirmablePassword', 'correct-horse-battery')->call('confirmPassword');

    $this->travel(14)->minutes();

    Livewire::test(UserEditor::class, ['user' => $priya])
        ->set('role', 'lead_manager')->call('save')->call('confirmRole')
        ->assertNotDispatched('open-reauth');

    expect($priya->fresh()->cmsRole())->toBe(Role::LeadManager);

    $this->travel(2)->minutes();

    Livewire::test(UserEditor::class, ['user' => $priya])
        ->set('role', 'content_editor')->call('save')->call('confirmRole')
        ->assertDispatched('open-reauth');

    expect($priya->fresh()->cmsRole())->toBe(Role::LeadManager);
});

it('confirms before disabling, then disables and deletes the user’s sessions', function () {
    session()->passwordConfirmed();
    DB::table('sessions')->insert([
        ['id' => 'neha-1', 'user_id' => $this->neha->id, 'payload' => '', 'last_activity' => time()],
        ['id' => 'neha-2', 'user_id' => $this->neha->id, 'payload' => '', 'last_activity' => time()],
        ['id' => 'admin-1', 'user_id' => $this->admin->id, 'payload' => '', 'last_activity' => time()],
    ]);
    $this->neha->forceFill(['remember_token' => 'remember-me'])->save();

    Livewire::test(UserEditor::class, ['user' => $this->neha])
        ->call('switchOff')
        ->assertDispatched('open-confirm', name: 'disable')
        ->assertSet('enabled', true)
        ->call('disable')
        ->assertSet('enabled', false)
        ->call('save')
        ->assertDispatched('toast', message: 'Saved — removed access applies now; new access at next sign-in');

    $neha = $this->neha->fresh();
    expect($neha->disabled_at)->not->toBeNull()
        ->and($neha->remember_token)->not->toBe('remember-me')
        ->and(DB::table('sessions')->where('user_id', $this->neha->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $this->admin->id)->count())->toBe(1)
        ->and(UserActivity::for($this->neha)[0]['text'])->toBe('Disabled by Stephanie · signed out of all sessions');
});

it('enables without a confirmation dialog', function () {
    session()->passwordConfirmed();
    $this->neha->forceFill(['disabled_at' => now()])->save();

    Livewire::test(UserEditor::class, ['user' => $this->neha])
        ->assertSet('enabled', false)
        ->set('enabled', true)
        ->call('save')
        ->assertNotDispatched('open-confirm')
        ->assertDispatched('toast', message: 'Saved — they can sign in again');

    expect($this->neha->fresh()->disabled_at)->toBeNull()
        ->and(UserActivity::for($this->neha)[0]['text'])->toBe('Enabled by Stephanie');
});

it('refuses to disable yourself', function () {
    session()->passwordConfirmed();

    Livewire::test(UserEditor::class, ['user' => $this->admin])
        ->assertSee('You can’t disable your own account.')
        ->assertSeeHtml('disabled')
        ->set('enabled', false)
        ->call('save')
        ->assertForbidden();

    expect($this->admin->fresh()->disabled_at)->toBeNull();
    expect(fn () => app(UpdateUser::class)->handle($this->admin, 'Stephanie', $this->admin->email, Role::Administrator, false, $this->admin))
        ->toThrow(DomainException::class, 'You can’t disable your own account.');
});

it('refuses to demote yourself', function () {
    session()->passwordConfirmed();
    cmsUser('Arjun Rao', Role::Administrator);

    Livewire::test(UserEditor::class, ['user' => $this->admin])
        ->assertSee('You can’t change your own role.')
        ->set('role', 'lead_manager')
        ->call('save')
        ->assertForbidden();

    expect($this->admin->fresh()->cmsRole())->toBe(Role::Administrator);
    expect(fn () => app(UpdateUser::class)->handle($this->admin, 'Stephanie', $this->admin->email, Role::LeadManager, true, $this->admin))
        ->toThrow(DomainException::class, 'You can’t change your own role.');
});

it('keeps the last enabled Administrator, whether disabled or demoted', function () {
    $arjun = cmsUser('Arjun Rao', Role::Administrator);
    $meera = cmsUser('Meera Iyer', Role::Administrator);
    $update = app(UpdateUser::class);

    $update->handle($arjun, $arjun->name, $arjun->email, Role::Administrator, false, $meera);
    expect(fn () => $update->handle($this->admin, 'Stephanie', $this->admin->email, Role::Administrator, false, $meera))->not->toThrow(LastAdministrator::class);
    expect(fn () => $update->handle($meera, $meera->name, $meera->email, Role::ContentEditor, true, $this->neha))
        ->toThrow(LastAdministrator::class, 'At least one Administrator must stay enabled.');

    expect($meera->fresh()->cmsRole())->toBe(Role::Administrator)
        ->and(User::role(Role::Administrator->value)->whereNull('disabled_at')->count())->toBe(1);
});

it('shows the last-Administrator error in the form', function () {
    session()->passwordConfirmed();
    $arjun = cmsUser('Arjun Rao', Role::Administrator);
    $this->admin->forceFill(['disabled_at' => now()])->save();
    $this->actingAs($other = cmsUser('Meera Iyer', Role::Administrator));
    $other->forceFill(['disabled_at' => now()])->save();

    Livewire::test(UserEditor::class, ['user' => $arjun])
        ->call('switchOff')
        ->assertNotDispatched('open-confirm')
        ->assertSee('At least one Administrator must stay enabled.')
        ->assertSee('Access — make someone else an Administrator first');

    Livewire::test(UserEditor::class, ['user' => $arjun])
        ->set('role', 'lead_manager')
        ->call('save')
        ->assertNotDispatched('open-confirm')
        ->assertSee('At least one Administrator must stay enabled.')
        ->assertSee('Role — make someone else an Administrator first');

    expect($arjun->fresh()->cmsRole())->toBe(Role::Administrator);
});

it('an email change resets verification and sends the link', function () {
    Notification::fake();

    Livewire::test(UserEditor::class, ['user' => $this->neha])
        ->set('email', 'Neha.Das@Example.com ')
        ->call('save')
        ->assertNotDispatched('open-reauth')
        ->assertDispatched('toast', message: 'User saved');

    $neha = $this->neha->fresh();
    expect($neha->email)->toBe('neha.das@example.com')
        ->and($neha->email_verified_at)->toBeNull()
        ->and(UserActivity::for($neha)[0]['text'])->toBe('Details updated by Stephanie · verification sent to the new email');
    Notification::assertSentTo($neha, VerifyEmail::class);
});

it('verifies the new email from the signed link', function () {
    $this->neha->forceFill(['email_verified_at' => null])->save();
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $this->neha->id, 'hash' => sha1($this->neha->email)]);

    auth()->logout();
    $this->get($url)->assertRedirect();

    expect($this->neha->fresh()->email_verified_at)->not->toBeNull();
    $this->get(str_replace('signature=', 'signature=x', $url))->assertForbidden();
});

it('name-only changes save without the password', function () {
    Notification::fake();

    Livewire::test(UserEditor::class, ['user' => $this->neha])
        ->set('name', 'Neha Das Gupta')
        ->call('save')
        ->assertNotDispatched('open-reauth')
        ->assertNotDispatched('open-confirm')
        ->assertDispatched('toast', message: 'User saved');

    expect($this->neha->fresh()->name)->toBe('Neha Das Gupta')
        ->and(UserActivity::for($this->neha)[0]['text'])->toBe('Details updated by Stephanie');
    Notification::assertNothingSent();
});

it('shows the validation summary and field errors', function () {
    cmsUser('Priya Ghosh', Role::ContentEditor);

    Livewire::test(UserEditor::class, ['user' => $this->neha])
        ->set('name', ' ')
        ->set('email', '')
        ->call('save')
        ->assertHasErrors(['name', 'email'])
        ->assertSee('Check 2 fields before saving.')
        ->assertSee('Add a name.')
        ->assertSee('Add an email address.')
        ->assertSee('Name — add a name')
        ->assertSee('Email — add an email address')
        ->set('name', 'Neha Das')
        ->set('email', 'neha@')
        ->call('save')
        ->assertSee('Enter a valid email address.')
        ->assertSee('Email — check the address')
        ->set('email', 'PRIYA@gigastacktechnology.in')
        ->call('save')
        ->assertSee('This email is already used.')
        ->assertSee('Email — use a different address');

    expect($this->neha->fresh()->email)->toBe('neha@gigastacktechnology.in');
});

it('lists the activity newest first', function () {
    activity()->performedOn($this->neha)->causedBy($this->admin)->createdAt(now()->subDays(2))->log('Invited as Lead Manager by Stephanie');
    activity()->performedOn($this->neha)->causedBy($this->neha)->createdAt(now()->subDay())->log('Accepted invite and set password');

    expect(UserActivity::for($this->neha))->sequence(
        fn ($entry) => $entry->text->toBe('Accepted invite and set password'),
        fn ($entry) => $entry->text->toBe('Invited as Lead Manager by Stephanie'),
    );

    Livewire::test(UserEditor::class, ['user' => $this->neha])
        ->assertSeeInOrder(['Accepted invite and set password', 'Invited as Lead Manager by Stephanie']);
});

it('checks the form again when a held change runs after the password', function () {
    cmsUser('Priya Ghosh', Role::ContentEditor);

    Livewire::test(UserEditor::class, ['user' => $this->neha])
        ->set('role', 'content_editor')->call('save')
        ->set('email', 'priya@gigastacktechnology.in')->set('name', '')
        ->call('confirmRole')->assertDispatched('open-reauth')
        ->set('confirmablePassword', 'correct-horse-battery')->call('confirmPassword')
        ->assertHasErrors(['email', 'name']);

    $neha = $this->neha->fresh();
    expect($neha->email)->toBe('neha@gigastacktechnology.in')
        ->and($neha->name)->toBe('Neha Das')
        ->and($neha->cmsRole())->toBe(Role::LeadManager);
});
