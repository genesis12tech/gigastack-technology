<?php

namespace App\Livewire\Users;

use App\Domain\Identity\Actions\UpdateUser;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\LastAdministrator;
use App\Livewire\Concerns\ConfirmsPassword;
use App\Models\User;
use App\Support\UserActivity;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Edit user (reference/cms user-edit, FR-C14). Name and email save at once; a role change is confirmed in a
 * dialog, switching access off is confirmed when the switch is turned off, and both then need the password
 * again (at most every 15 minutes). The form keeps what was typed when a check fails.
 */
#[Layout('components.layouts.admin')]
class UserEditor extends Component
{
    use ConfirmsPassword;

    /** Role scopes in the role-change dialog (reference SCOPE). */
    private const array SCOPE = [
        'administrator' => 'everything, including Users & Roles',
        'lead_manager' => 'Leads',
        'content_editor' => 'Pages, Services, Case Studies, Insights and Media',
    ];

    #[Locked]
    public User $user;

    public string $name = '';

    public string $email = '';

    public string $role = '';

    public bool $enabled = true;

    /**
     * Problems that are not about one input: the last-Administrator guard on the role or the switch.
     *
     * @var list<array{id: string, text: string, msg: string}>
     */
    public array $problems = [];

    public function mount(User $user): void
    {
        $this->authorize('update', $user);
        $this->user = $user;
        $this->fillFromUser();
    }

    public function save(): void
    {
        $this->authorize('update', $this->user);
        $this->problems = [];
        $this->resetErrorBag();

        $data = Validator::make(
            ['name' => trim($this->name), 'email' => mb_strtolower(trim($this->email)), 'role' => $this->role],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'max:255', 'email', Rule::unique('users', 'email')->ignore($this->user->getKey())],
                'role' => ['required', Rule::enum(Role::class)],
            ],
            [
                'name.required' => 'Add a name.',
                'email.required' => 'Add an email address.',
                'email.email' => 'Enter a valid email address.',
                'email.unique' => 'This email is already used.',
            ],
        );

        if ($data->fails()) {
            $this->setErrorBag($data->errors());
            $this->dispatch('user-invalid');

            return;
        }

        $role = Role::from($this->role);
        $roleChanged = $role !== $this->user->cmsRole();
        $disabling = ! $this->enabled && $this->user->disabled_at === null;

        if ($roleChanged) {
            $this->authorize('changeRole', $this->user);
        }

        if ($disabling) {
            $this->authorize('disable', $this->user);
        }

        if (UpdateUser::wouldLeaveNoAdministrator($this->user, $role, $this->enabled)) {
            $this->lastAdministrator($roleChanged ? 'role-label' : 'enabled');

            return;
        }

        if ($roleChanged) {
            $this->dispatch('open-confirm', name: 'role-confirm');

            return;
        }

        if ($this->enabled !== ($this->user->disabled_at === null)) {
            $this->withPasswordConfirmed('commit');

            return;
        }

        $this->commit();
    }

    /**
     * "Change role" / "Make Administrator" in the role-change dialog.
     */
    public function confirmRole(): void
    {
        $this->authorize('changeRole', $this->user);
        $this->withPasswordConfirmed('commit');
    }

    /**
     * Turning the switch off asks first ("Disable this account?"), unless it would leave no Administrator.
     */
    public function switchOff(): void
    {
        $this->authorize('disable', $this->user);
        $this->problems = [];

        $role = Role::tryFrom($this->role) ?? $this->user->cmsRole() ?? Role::ContentEditor;

        if (UpdateUser::wouldLeaveNoAdministrator($this->user, $role, false)) {
            $this->lastAdministrator('enabled');

            return;
        }

        $this->dispatch('open-confirm', name: 'disable');
    }

    /**
     * "Disable account" in the confirm dialog: the switch goes off; Save applies it.
     */
    public function disable(): void
    {
        $this->authorize('disable', $this->user);
        $this->enabled = false;
    }

    public function render(): View
    {
        $role = Role::tryFrom($this->role);
        $first = $this->user->firstName() ?: 'this user';
        $saved = $this->user->cmsRole();

        return view('livewire.users.user-editor', [
            'self' => $this->user->is(auth()->user()),
            'roles' => Role::cases(),
            'summary' => $this->summary(),
            'activity' => UserActivity::for($this->user),
            'roleDialog' => $role === Role::Administrator
                ? ['title' => 'Make '.$first.' an Administrator?', 'text' => $this->user->name.' will be able to manage everything, including Users & Roles. This applies at their next sign-in.', 'confirm' => 'Make Administrator', 'variant' => 'primary']
                : ['title' => 'Change '.$first.'’s role?', 'text' => $this->user->name.' will lose access to '.(self::SCOPE[$saved->value ?? ''] ?? 'their current areas').' immediately and be signed out. Access to '.(self::SCOPE[$this->role] ?? 'the new areas').' starts at their next sign-in.', 'confirm' => 'Change role', 'variant' => 'danger'],
        ])->title('Edit user · Users & Roles · Gigastack Technology CMS');
    }

    /**
     * Saves after any confirmation, then says what changed (reference commit()).
     */
    protected function commit(): void
    {
        $this->authorize('update', $this->user);

        $role = Role::from($this->role);
        $roleChanged = $role !== $this->user->cmsRole();
        $enabledChanged = $this->enabled !== ($this->user->disabled_at === null);

        if ($roleChanged) {
            $this->authorize('changeRole', $this->user);
        }

        if ($enabledChanged && ! $this->enabled) {
            $this->authorize('disable', $this->user);
        }

        $message = match (true) {
            ! $roleChanged && ! $enabledChanged => 'User saved',
            $roleChanged && ! $enabledChanged && $role === Role::Administrator && $this->enabled => 'Saved — Administrator access applies at their next sign-in',
            ! $roleChanged && $this->enabled => 'Saved — they can sign in again',
            default => 'Saved — removed access applies now; new access at next sign-in',
        };

        /** @var User $by */
        $by = auth()->user();

        try {
            app(UpdateUser::class)->handle($this->user, $this->name, $this->email, $role, $this->enabled, $by);
        } catch (LastAdministrator) {
            $this->lastAdministrator($roleChanged ? 'role-label' : 'enabled');

            return;
        }

        $this->fillFromUser();

        $this->dispatch('toast', message: $message);
    }

    private function fillFromUser(): void
    {
        $this->name = $this->user->name;
        $this->email = $this->user->email;
        $this->role = $this->user->cmsRole()->value ?? Role::ContentEditor->value;
        $this->enabled = $this->user->disabled_at === null;
    }

    private function lastAdministrator(string $id): void
    {
        $this->problems = [[
            'id' => $id,
            'text' => ($id === 'enabled' ? 'Access' : 'Role').' — make someone else an Administrator first',
            'msg' => 'At least one Administrator must stay enabled.',
        ]];
        $this->dispatch('user-invalid');
    }

    /**
     * The summary at the top of the form: each problem, linked to its input. One problem is named in the
     * heading when it has its own message (reference showErrors()).
     *
     * @return array{title: string, items: list<array{id: string, text: string}>}|null
     */
    private function summary(): ?array
    {
        $errors = $this->getErrorBag();
        $items = [];

        if ($errors->has('name')) {
            $items[] = ['id' => 'user-name', 'text' => 'Name — add a name', 'msg' => null];
        }

        if ($errors->has('email')) {
            $message = (string) $errors->first('email');
            $items[] = ['id' => 'user-email', 'msg' => $message, 'text' => match ($message) {
                'Add an email address.' => 'Email — add an email address',
                'This email is already used.' => 'Email — use a different address',
                default => 'Email — check the address',
            }];
        }

        if ($errors->has('role')) {
            $items[] = ['id' => 'role-label', 'text' => 'Role — choose a role', 'msg' => null];
        }

        $items = [...$items, ...$this->problems];

        if ($items === []) {
            return null;
        }

        return [
            'title' => count($items) === 1 ? ($items[0]['msg'] ?? 'Check 1 field before saving.') : 'Check '.count($items).' fields before saving.',
            'items' => array_map(fn (array $item): array => ['id' => $item['id'], 'text' => $item['text']], $items),
        ];
    }
}
