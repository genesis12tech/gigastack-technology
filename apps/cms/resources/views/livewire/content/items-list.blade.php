{{-- reference/cms case-studies-list and insights-list: search by title, status filter, Clear, then the table. --}}
<div>
      <div class="page-head">
        <div class="stack">
          <span class="eyebrow">Content</span>
          <h1 class="h2">{{ $heading }}</h1>
          <p class="muted small">{{ $intro }}</p>
        </div>
@if ($add)
        <div class="header-actions"><x-ui.button icon="plus" :href="$add['href']">{{ $add['label'] }}</x-ui.button></div>
@endif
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
          <x-ui.table :columns="['Title', 'Type', 'Status', 'Last updated']" actions :is-empty="$rows === []" :empty="$empty">
@foreach ($rows as $row)
            <tr wire:key="{{ $row['href'] }}"><td><span class="title-cell"><strong>{{ $row['title'] }}</strong></span></td><td>{{ $row['type'] }}</td><td><x-ui.status :status="$row['status']" /></td><td>{{ $row['updated'] }}</td><td><a class="link" href="{{ $row['href'] }}"><x-icon name="pencil" class="icon-sm" /> Edit</a></td></tr>
@endforeach
          </x-ui.table>
          <div class="table-foot"><span id="showing">{{ $rows === [] ? 'Showing 0 of '.$total : 'Showing 1–'.count($rows).' of '.count($rows) }}</span><div class="pager"><button class="btn btn-icon" type="button" aria-label="Previous page" disabled><x-icon name="chevrons-left" class="icon-sm" /></button><button class="btn btn-icon is-current" type="button" aria-current="page">1</button><button class="btn btn-icon" type="button" aria-label="Next page" disabled><x-icon name="chevrons-right" class="icon-sm" /></button></div></div>
@endif
        </div>
      </div>
</div>
