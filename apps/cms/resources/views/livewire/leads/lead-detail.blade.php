{{--
| reference/cms lead-detail with its saving, saved, error and email-notice states (FR-C12). City and Budget
| are added to the reference cards (product owner, 2026-12-15).
--}}
@php
    $tz = (string) config('app.display_timezone');
    $when = fn ($time) => $time?->copy()->setTimezone($tz)->format('j M Y, H:i');
    $orDash = fn (?string $value) => $value === null || trim($value) === '' ? '—' : $value;
@endphp
<main class="cms-body">
  <div class="cms-stack">
    <a class="link back-link" href="{{ route('leads.index') }}" wire:navigate><x-icon name="arrow-left" class="icon-sm" /> Leads</a>
    <div class="page-head"><div class="stack"><span class="eyebrow">Operations</span><div class="inline-actions"><h1 class="h2">{{ $lead->reference }} · {{ $lead->name }}</h1><span id="badge"><x-ui.status :status="$lead->status" /></span></div></div></div>
    @if ($saveFailed)
      <div class="alert alert-error" id="err" role="alert"><x-icon name="circle-alert" /><div class="alert-body"><strong>Could not save. Retry safely.</strong><button class="btn btn-secondary btn-sm" type="button" id="retry" wire:click="save"><x-icon name="refresh-cw" class="icon-sm" /> Retry</button></div></div>
    @endif
    @if ($lead->notificationFailed())
      <div class="alert alert-info" role="status"><x-icon name="info" /><div class="alert-body"><strong>Notification email not delivered — retrying.</strong><span>The lead is saved. You can work on it as normal.</span></div></div>
    @endif
    <div class="lead-grid">
      <div class="cms-stack">
        <section class="card card-pad field-group"><h2 class="h4">Contact</h2><dl class="kv"><dt>Name</dt><dd>{{ $lead->name }}</dd><dt>Email</dt><dd><a class="link" href="mailto:{{ $lead->email }}">{{ $lead->email }}</a></dd><dt>Phone</dt><dd>{{ $orDash($lead->phone) }}</dd><dt>Company</dt><dd>{{ $orDash($lead->company) }}</dd><dt>City</dt><dd>{{ $orDash($lead->city) }}</dd></dl></section>
        <section class="card card-pad field-group"><h2 class="h4">Enquiry</h2><dl class="kv"><dt>Service</dt><dd>{{ $lead->serviceLabel() }}</dd><dt>Budget</dt><dd>{{ $orDash($lead->budgetLabel()) }}</dd><dt>Message</dt><dd class="is-plain">{{ $lead->message }}</dd><dt>Source page</dt><dd class="source">{{ $orDash($lead->source_page) }}</dd><dt>Received</dt><dd>{{ $when($lead->created_at) }}</dd></dl></section>
      </div>
      <section class="card card-pad field-group" aria-labelledby="work-title">
        <h2 class="h4" id="work-title">Work on this lead</h2>
        <div class="field"><label class="label" for="lead-status">Status</label><label class="input select" wire:loading.class="is-readonly" wire:target="save"><select id="lead-status" aria-describedby="status-hint" wire:model="status" wire:loading.attr="disabled" wire:target="save">@foreach ($statuses as $value => $label)<option value="{{ $value }}"@selected($value === $status)>{{ $label }}</option>@endforeach</select><x-icon name="chevron-down" /></label><span class="hint" id="status-hint">New · In Progress · Qualified · Closed</span></div>
        <div class="field"><label class="label" for="note">Internal notes</label><label class="input textarea" wire:loading.class="is-readonly" wire:target="save"><textarea id="note" rows="4" placeholder="Add a note for the team" wire:model="note" wire:loading.attr="readonly" wire:target="save"></textarea></label></div>
        <div class="note-list" id="notes">@foreach ($notes as $entry)<div class="note" wire:key="note-{{ $entry->id }}"><strong>{{ $entry->author?->name ?? 'Former user' }} · {{ $when($entry->created_at) }}</strong><span>{{ $entry->body }}</span></div>@endforeach</div>
        <button class="btn btn-primary btn-block" type="button" id="save" wire:click="save" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save">Save changes</span><span wire:loading wire:target="save" style="display:none"><x-icon name="loader-circle" class="icon-sm spinner" /> Saving…</span></button>
      </section>
    </div>
  </div>
</main>
