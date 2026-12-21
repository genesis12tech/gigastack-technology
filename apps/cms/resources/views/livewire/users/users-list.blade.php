{{-- reference/cms users-list (FR-C14). --}}
<div>
  <div class="page-head">
    <div class="stack">
      <span class="eyebrow">Administration</span>
      <h1 class="h2">Users &amp; Roles</h1>
      <p class="muted small">Who can sign in, and what each person can do. Administrators only.</p>
    </div>
    <div class="header-actions"><a class="btn btn-primary" href="{{ url('users/new') }}" wire:navigate><x-icon name="plus" class="icon-sm" /> Add user</a></div>
  </div>
  <div class="card">
    <div class="filters">
      <div class="field search-field"><x-ui.input type="search" id="uq" icon="search" class="search" placeholder="Search name or email" aria-label="Search name or email" autocomplete="off" wire:model.live.debounce.250ms="q" /></div>
      <div class="field"><x-ui.select id="ustatus" aria-label="Status" :options="['' => 'All statuses', 'enabled' => 'Enabled', 'disabled' => 'Disabled']" :value="$status" wire:model.live="status" /></div>
      <button class="link link-btn" type="button" id="uclear" wire:click="clear">Clear</button>
    </div>
    @if ($users->isEmpty())
      <div class="empty-state" id="uempty"><h2 class="h4" id="uempty-title">No users match these filters</h2><x-ui.button variant="secondary" id="uempty-clear" wire:click="clear">Clear filters</x-ui.button></div>
    @else
      <table class="table" id="utable">
        <thead><tr><th>User</th><th>Email</th><th>Role</th><th>Status</th><th>Last sign-in</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
          @foreach ($users as $user)
            <tr wire:key="user-{{ $user->id }}"><td><span class="user-cell"><span class="avatar" aria-hidden="true">{{ $user->initials() }}</span><strong>{{ $user->name }}</strong></span></td><td class="source">{{ $user->email }}</td><td>{{ $user->cmsRole()?->label() ?? '—' }}</td><td><x-ui.status :status="$user->disabled_at !== null ? 'disabled' : ($user->invitePending() ? 'invited' : 'enabled')" /></td><td class="muted">{{ \App\Livewire\Users\UsersList::lastSignIn($user->last_sign_in_at) }}</td><td><a class="link" href="{{ url('users/'.$user->id) }}" aria-label="Edit {{ $user->name }}" wire:navigate><x-icon name="pencil" class="icon-sm" /> Edit</a></td></tr>
          @endforeach
        </tbody>
      </table>
    @endif
    <x-ui.pagination :paginator="$users" :noun="$users->total() === 1 ? 'user' : 'users'" />
  </div>
</div>
