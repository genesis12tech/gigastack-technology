{{--
| reference/cms lead-inbox, lead-inbox-empty and lead-inbox-loading (FR-C12). Filters live in the address;
| the table shows skeleton rows while a filter change loads.
--}}
@php $tz = (string) config('app.display_timezone'); @endphp
<main class="cms-body">
  <div class="page-head">
    <div class="stack">
      <span class="eyebrow">Operations</span>
      <h1 class="h2">Leads</h1>
      <p class="muted small">Enquiries from the website. Only Administrators and Lead Managers can see this page.</p>
    </div>
    <div class="header-actions">@if ($hasLeads)<x-ui.button variant="secondary" icon="download" id="export" x-on:click="$dispatch('open-export')">Export CSV</x-ui.button>@else<x-ui.button variant="secondary" icon="download" id="export" disabled title="Nothing to export yet">Export CSV</x-ui.button>@endif</div>
  </div>
  <div class="kpis">@foreach ($cards as $label => $count)<div class="card kpi"><span class="small muted">{{ $label }}</span><div class="kpi-num">{{ $count }}</div></div>@endforeach</div>
  <div class="card">
    @if (! $hasLeads)
      <x-ui.empty-state icon="inbox" title="No enquiries yet." text="New enquiries from the website appear here as soon as they are saved." />
    @else
      <div class="filters">
        <div class="field search-field"><x-ui.input type="search" id="q" icon="search" class="search" placeholder="Search name, company or lead ID" aria-label="Search name, company or lead ID" autocomplete="off" wire:model.live.debounce.250ms="q" /></div>
        <div class="field"><x-ui.select id="status" aria-label="Status" :options="$statuses" :value="$status" wire:model.live="status" /></div>
        <div class="field"><label class="input select date-select"><x-icon name="calendar" /><select id="range" aria-label="Date range" wire:model.live="period">@foreach ($periods as $value => $label)<option value="{{ $value }}"@selected((string) $value === $period)>{{ $label }}</option>@endforeach</select><x-icon name="chevron-down" /></label></div>
        @if ($status !== '')<span class="chip-filter" id="chip-status">Status: <span id="chip-status-text">{{ \App\Domain\Leads\Enums\LeadStatus::from($status)->label() }}</span><button type="button" class="chip-x" id="chip-status-x" aria-label="Remove status filter" wire:click="$set('status', '')"><x-icon name="x" class="icon-sm" /></button></span>@endif
        <span class="chip-filter chip-select" id="chip-service">Service: <span id="chip-service-text">{{ $service === '' ? 'any' : $services[$service] }}</span><select id="service" aria-label="Service" wire:model.live="service"><option value="">any</option>@foreach ($services as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>@if ($service !== '')<button type="button" class="chip-x" id="chip-service-x" aria-label="Remove service filter" wire:click="$set('service', '')"><x-icon name="x" class="icon-sm" /></button>@endif</span>
        <button class="link link-btn" type="button" id="clear" wire:click="clear">Clear filters</button>
      </div>
      <div wire:loading.flex.remove.delay wire:target="q, status, period, service, clear, gotoPage, nextPage, previousPage" style="display:contents">
        @if ($leads->isEmpty())
          <div class="empty-state" id="zero"><div class="icon-badge"><x-icon name="search" class="icon-xl" /></div><h2 class="h4">No enquiries match these filters</h2><x-ui.button variant="secondary" id="zero-clear" wire:click="clear">Clear filters</x-ui.button></div>
        @else
          <table class="table" id="table">
            <thead><tr><th>Lead</th><th>Name / company</th><th>Service</th><th>Status</th><th>Source page</th><th>Received</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody id="rows">
              @foreach ($leads as $lead)
                <tr{!! $lead->read_at === null ? ' class="is-new"' : '' !!} wire:key="lead-{{ $lead->id }}" data-id="{{ $lead->reference }}"><td>@if ($lead->read_at === null)<span class="new-dot" role="img" aria-label="New"></span>@endif<span class="lead-id">{{ $lead->reference }}</span></td><td>{{ $lead->name }}@if ($lead->company)<br><span class="source">{{ $lead->company }}</span>@endif</td><td>{{ $lead->serviceLabel() }}</td><td><x-ui.status :status="$lead->status" /></td><td class="source">{{ $lead->source_page ?? '—' }}</td><td>{{ $lead->created_at?->copy()->setTimezone($tz)->format('j M Y, H:i') }}</td><td><a class="link" href="{{ url('leads/'.rawurlencode($lead->reference)) }}" wire:navigate>View <x-icon name="chevron-right" class="icon-sm" /></a></td></tr>
              @endforeach
            </tbody>
          </table>
        @endif
        <x-ui.pagination :paginator="$leads" :noun="$leads->total() === 1 ? 'lead' : 'leads'" />
      </div>
      <div wire:loading.delay wire:target="q, status, period, service, clear, gotoPage, nextPage, previousPage" style="display:none">
        <x-ui.table :columns="['Lead', 'Name / company', 'Service', 'Status', 'Source page', 'Received']" actions loading="Loading leads…" skeleton-rows="6" />
      </div>
    @endif
  </div>
  @if ($hasLeads)@include('livewire.leads.export-dialog')@endif
</main>
