{{--
| reference/cms media-library and media-library-empty (FR-C08): Upload file, search, type filter, the
| selection bar with Remove, the tile grid, then "Showing 1–12 of 24 files" and the pager. Upload
| progress uses the reference's file row from the Add media dialog.
--}}
<div>
      <div class="page-head">
        <div class="stack">
          <span class="eyebrow">Content</span>
          <h1 class="h2">Media</h1>
          <p class="muted small">Images used across the website. Alt text is required for every file.</p>
        </div>
        <div class="header-actions"><x-ui.button icon="upload" id="upload" x-on:click="document.getElementById('upload-file').click()">Upload file</x-ui.button></div>
      </div>

      <div class="card" x-data="{ uploading: false, progress: 0, name: '' }">
        <input type="file" id="upload-file" accept="image/jpeg,image/png,image/webp" multiple hidden wire:model="uploads"
            x-on:change="name = $event.target.files.length === 1 ? $event.target.files[0].name : $event.target.files.length + ' files'"
            x-on:livewire-upload-start="uploading = true; progress = 0"
            x-on:livewire-upload-progress="progress = $event.detail.progress"
            x-on:livewire-upload-finish="uploading = false; $event.target.value = ''"
            x-on:livewire-upload-error="uploading = false; $event.target.value = ''; $dispatch('toast', { message: name + ' was not uploaded. Use JPG, PNG or WebP up to 5 MB.', error: true })"
            x-on:livewire-upload-cancel="uploading = false">
        <div class="filters">
          <div class="field search-field"><x-ui.input type="search" id="q" icon="search" class="search" placeholder="Search files" aria-label="Search files" autocomplete="off" wire:model.live.debounce.250ms="q" /></div>
          <div class="field"><x-ui.select id="type" aria-label="File type" :options="['' => 'All types', 'png' => 'PNG', 'jpg' => 'JPG', 'webp' => 'WebP']" :value="$type" wire:model.live="type" /></div>
@if ($selectedAsset)
          <div class="selection-bar" id="selection-bar"><span class="selection-name" id="selection-name"><strong>{{ $selectedAsset->original_name }}</strong> selected</span><x-ui.button variant="danger" size="sm" icon="trash-2" id="remove" wire:click="confirmRemove">Remove</x-ui.button></div>
@endif
        </div>
        <div class="file-row" hidden x-bind:hidden="! uploading"><span class="file-icon"><x-icon name="image" /></span><span class="file-name" x-text="name"></span><span class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="progress" aria-label="Upload progress"><span class="progress-bar" x-bind:style="'width:' + progress + '%'"></span></span><span class="small muted" x-text="progress + '%'">0%</span></div>
@if ($all === 0)
        <x-ui.empty-state icon="image" title="No media yet. Upload your first image."><x-ui.button icon="upload" x-on:click="document.getElementById('upload-file').click()">Upload file</x-ui.button></x-ui.empty-state>
@else
@if ($assets->isNotEmpty())
        <div class="media-grid" id="grid">
@foreach ($assets as $asset)
          <button type="button" class="card media-tile{{ $selected === $asset->id ? ' is-selected' : '' }}" aria-pressed="{{ $selected === $asset->id ? 'true' : 'false' }}" wire:key="tile-{{ $asset->id }}" wire:click="select('{{ $asset->id }}')"><span class="tile-check" aria-hidden="true"><span class="checkbox"><x-icon name="check" class="icon-sm" /></span></span><img class="media" src="{{ $asset->original()?->getUrl(\App\Domain\Media\Models\MediaAsset::WIDTHS[0] < $asset->width && $asset->original()?->hasGeneratedConversion('w480') ? 'w480' : '') }}" alt="" loading="lazy"><span class="media-tile-body"><span class="media-name">{{ $asset->original_name }}</span><span>{{ \App\Livewire\Media\MediaLibrary::size($asset->size_bytes) }} · {{ \App\Livewire\Media\MediaLibrary::use($asset) }}</span></span></button>
@endforeach
        </div>
@else
        <p class="media-empty muted" id="no-match">No files match these filters.</p>
@endif
        <x-ui.pagination :paginator="$assets" :noun="$assets->total() === 1 ? 'file' : 'files'" />
@endif
      </div>
@php
    $name = $selectedAsset?->original_name ?? '';
    $text = $selectedPages > 0
        ? $name.' is used in '.$selectedPages.' '.($selectedPages > 1 ? 'pages' : 'page').'. '.($selectedPages > 1 ? 'Those pages' : 'That page').' will show no image until you choose a new one.'
        : $name.' will be deleted from the media library.';
@endphp
      <x-ui.confirm-modal name="remove-media" title="Remove this image?" confirm="Remove" variant="danger" action="remove">{{ $text }}</x-ui.confirm-modal>
</div>
