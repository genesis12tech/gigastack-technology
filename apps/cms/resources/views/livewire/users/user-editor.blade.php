{{--
| reference/cms user-edit (FR-C14), and its "#new" Add user mode: the user form with the role-change and disable confirmations, "Confirm it’s
| you" and the Activity panel. Your own account cannot be switched off, and (C6 spec) its role cannot change.
--}}
<div>
  <div class="cms-stack">
    <a class="link back-link" href="{{ route('users.index') }}" wire:navigate><x-icon name="arrow-left" class="icon-sm" /> Users &amp; Roles</a>
    <div class="page-head"><div class="stack"><span class="eyebrow">Administration</span>@if ($new)<h1 class="h2" id="page-title">Add user</h1><p class="muted small" id="page-sub">We’ll email them a link to set their own password. It expires in 48 hours. Pick the smallest role they need.</p>@else<h1 class="h2" id="page-title">Edit user</h1><p class="muted small" id="page-sub">Removing access takes effect immediately. New permissions apply at their next sign-in.</p>@endif</div></div>
    <div class="editor-grid">
      <form class="card card-pad field-group" id="user-form" novalidate wire:submit="save" x-data x-on:user-invalid.window="$nextTick(() => document.getElementById('summary')?.focus())">
        @if ($summary !== null)
          <div class="alert alert-error" id="summary" role="alert" tabindex="-1"><x-icon name="circle-alert" /><div class="alert-body"><strong id="summary-title">{{ $summary['title'] }}</strong><ul id="summary-list">@foreach ($summary['items'] as $item)<li><a href="#{{ $item['id'] }}" x-on:click.prevent="const el = @js($item['id']) === 'role-label' ? document.querySelector('#user-form input[name=role]:not([disabled])') : document.getElementById(@js($item['id'])); if (el) { el.focus(); el.select && el.select() }">{{ $item['text'] }}</a></li>@endforeach</ul></div></div>
        @endif
        <div class="form-grid">
          <x-ui.field for="user-name" label="Name" name="name" required><x-ui.input id="user-name" autocomplete="name" wire:model="name" /></x-ui.field>
          <x-ui.field for="user-email" label="Email" name="email" required><x-ui.input id="user-email" type="email" autocomplete="email" wire:model="email" /></x-ui.field>
        </div>
        <div class="field"><span class="label" id="role-label">Role</span><div class="radio-cards" role="radiogroup" aria-labelledby="role-label"@if ($self) aria-describedby="role-self"@endif>@foreach ($roles as $option)<label class="radio-card"><input type="radio" name="role" value="{{ $option->value }}" wire:model="role"@checked($role === $option->value)@disabled($self)><span class="radio-dot" aria-hidden="true"></span><span><strong>{{ $option->label() }}</strong><br><span class="small muted">{{ $option->description() }}</span></span></label>@endforeach</div>@if ($self)<span class="hint" id="role-self">You can’t change your own role.</span>@endif</div>
        @unless ($new)<div class="switch-row"><button type="button" class="switch{{ $enabled ? ' is-on' : '' }}" role="switch" aria-checked="{{ $enabled ? 'true' : 'false' }}" id="enabled" aria-labelledby="enabled-label"@if ($self) disabled aria-describedby="self-note"@elseif ($enabled) wire:click="switchOff"@else wire:click="$set('enabled', true)"@endif></button><span id="enabled-label" x-on:click="document.getElementById('enabled').click()">{{ $enabled ? 'Enabled' : 'Disabled' }}</span></div>@endunless
        @if ($self)<span class="hint self-note" id="self-note"><x-icon name="lock" class="icon-sm" /> You can’t disable your own account.</span>@endif
        <div class="inline-actions"><button class="btn btn-primary" type="submit" id="save" wire:loading.attr="disabled" wire:target="save,commit,confirmRole,confirmPassword">{{ $new ? 'Send invite' : 'Save' }}</button><a class="btn btn-secondary" href="{{ route('users.index') }}" wire:navigate>Cancel</a></div>
      </form>
      <aside class="card panel" aria-labelledby="activity-title"><h2 class="h4" id="activity-title">Activity</h2><ol class="activity" id="activity">@if ($new)<li><span>Nothing yet — the invite is recorded here once sent.</span><span class="when"></span></li>@endif@foreach ($activity as $entry)<li><span>{{ $entry['text'] }}</span><span class="when">{{ $entry['when'] }}</span></li>@endforeach</ol><p class="hint">Every change to roles and access is recorded with who made it.</p></aside>
    </div>
  </div>
  @unless ($new)
  <x-ui.confirm-modal name="disable" title="Disable this account?" confirm="Disable account" variant="danger" action="disable">They will be signed out.</x-ui.confirm-modal>
  <x-ui.confirm-modal name="role-confirm" :title="$roleDialog['title']" :confirm="$roleDialog['confirm']" :variant="$roleDialog['variant']" action="confirmRole">{{ $roleDialog['text'] }}</x-ui.confirm-modal>
  @endunless
  <x-ui.reauth-dialog />
</div>
