{{-- reference/cms services-list: search by title, status filter, Clear, then each service with its sub-services under it. --}}
<div>
      <div class="page-head">
        <div class="stack">
          <span class="eyebrow">Content</span>
          <h1 class="h2">Services</h1>
          <p class="muted small">Service pages shown on the website. Add a new service when you launch one.</p>
        </div>
        <div class="header-actions"><x-ui.button icon="plus" :href="route('services.create')">Add new service</x-ui.button></div>
      </div>

      <div class="cms-stack">
        <div class="card">
@if ($total === 0)
          <x-ui.empty-state title="No published items." text="Start by creating approved content." />
@else
          <div class="filters">
            <div class="field search-field"><x-ui.input type="search" id="q" icon="search" class="search" placeholder="Search by title" aria-label="Search by title" autocomplete="off" wire:model.live.debounce.250ms="search" /></div>
            <div class="field"><x-ui.select id="status" aria-label="Status" :options="['' => 'All statuses', 'published' => 'Published', 'draft' => 'Draft']" :value="$status" wire:model.live="status" /></div>
            <button class="link" type="button" id="clear" wire:click="clear" x-on:click="$nextTick(() => document.getElementById('q').focus())">Clear</button>
          </div>
          <x-ui.table :columns="['Title', 'Type', 'Status', 'Last updated']" actions :is-empty="$rows === []" empty="No services match these filters.">
@foreach ($rows as $row)
            <tr @if ($row['child']) class="child-row" @endif wire:key="{{ $row['source'] }}"><td><span class="title-cell"><strong>@if ($row['child'])<span class="child-mark" aria-hidden="true">↳</span>@endif{{ $row['title'] }}</strong><span class="source">{{ $row['source'] }}</span></span></td><td>{{ $row['type'] }}</td><td><x-ui.status :status="$row['status']" /></td><td>{{ $row['updated'] }}</td><td><a class="link" href="{{ $row['href'] }}"><x-icon name="pencil" class="icon-sm" /> Edit</a></td></tr>
@endforeach
          </x-ui.table>
          <div class="table-foot"><span id="showing">{{ $shown === 0 ? 'Showing 0 of '.$total : 'Showing 1–'.$shown.' of '.$shown }}</span><div class="pager"><button class="btn btn-icon" type="button" aria-label="Previous page" disabled><x-icon name="chevrons-left" class="icon-sm" /></button><button class="btn btn-icon is-current" type="button" aria-current="page">1</button><button class="btn btn-icon" type="button" aria-label="Next page" disabled><x-icon name="chevrons-right" class="icon-sm" /></button></div></div>
@endif
        </div>
      </div>
</div>
