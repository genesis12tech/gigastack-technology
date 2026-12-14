{{--
| reference/cms media-dialog-empty: Add media with Upload and Library tabs, the alt text field, Cancel and
| Use media. A file is checked in the browser first (JPG, PNG or WebP up to 5 MB) and again on the server;
| the progress row shows the upload, then "Uploaded". Use media waits for an image and its alt text.
--}}
<div>
@if ($open)
<div class="dialog-layer" id="media-dialog" x-data="{ alt: $wire.entangle('alt'), chosen: $wire.entangle('chosen'), over: false, progress: 0, name: '', busy: false, refused: '', size(b) { return b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB' }, take(file) { if (! file) return; this.refused = ''; if (! /^image\/(jpeg|png|webp)$/.test(file.type) || file.size > 5 * 1024 * 1024) { this.refused = file.name + ' · ' + this.size(file.size); return } this.name = file.name; this.progress = 0; this.busy = true; $wire.upload('upload', file, () => { this.busy = false }, () => { this.busy = false; this.refused = file.name + ' · ' + this.size(file.size) }, (e) => { this.progress = e.detail.progress }) } }" x-on:keydown.escape.prevent.stop="$wire.close()" x-on:mousedown.self="$wire.close()">
<div class="dialog" role="dialog" aria-modal="true" aria-labelledby="md-title" x-trap.noscroll="true">
  <div class="dialog-head"><h2 class="h3" id="md-title">Add media</h2><button class="btn btn-icon" type="button" aria-label="Close" id="md-close" wire:click="close"><x-icon name="x" /></button></div>
  <x-ui.tabs id="md" :tabs="['upload' => 'Upload', 'library' => 'Library']">
    <x-ui.tab-panel name="upload">
@php($error = $refused !== null ? 'true' : 'false')
      <div class="dropzone" id="md-drop" x-bind:class="{ 'is-over': over, 'is-error': refused !== '' || {{ $error }} }" x-on:click="$refs.file.click()" x-on:dragenter.prevent="over = true" x-on:dragover.prevent="over = true" x-on:dragleave.prevent="over = false" x-on:drop.prevent="over = false; take($event.dataTransfer.files[0])"><span class="icon-badge"><x-icon name="upload" class="icon-lg" x-show="refused === '' && ! {{ $error }}" /><x-icon name="circle-alert" class="icon-lg" x-show="refused !== '' || {{ $error }}" style="display:none" /></span><strong>Drag a file here or <button type="button" class="link link-btn" id="md-browse" x-on:click.stop="$refs.file.click()">browse</button></strong><span class="small muted">JPG, PNG or WebP · up to 5 MB</span></div>
      <input type="file" id="md-file" accept="image/jpeg,image/png,image/webp" hidden x-ref="file" x-on:change="take($event.target.files[0]); $event.target.value = ''">
      <div class="alert alert-error" id="md-error" role="alert" @if ($refused === null) hidden @endif x-bind:hidden="refused === '' && ! {{ $error }}"><x-icon name="circle-alert" /><div class="alert-body"><strong>This file type or size isn’t allowed.</strong><span id="md-error-file" x-text="refused || @js((string) $refused)">{{ $refused }}</span></div></div>
@if ($uploadedAsset)
      <div class="file-row is-done" id="md-row"><span class="file-icon"><img class="file-thumb" src="{{ $uploadedAsset->thumbnailUrl() }}" alt=""></span><span class="file-name">{{ $uploadedAsset->original_name }}</span><span class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="100" aria-label="Upload progress"><span class="progress-bar" style="width:100%"></span></span><span class="small muted">Uploaded</span></div>
@endif
      <div class="file-row" hidden x-bind:hidden="! busy"><span class="file-icon"><x-icon name="image" /></span><span class="file-name" x-text="name"></span><span class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="progress" aria-label="Upload progress"><span class="progress-bar" x-bind:style="'width:' + progress + '%'"></span></span><span class="small muted" x-text="progress + '%'">0%</span></div>
    </x-ui.tab-panel>
    <x-ui.tab-panel name="library">
      <div class="media-grid" role="listbox" aria-label="Media library" id="md-grid">
@foreach ($library as $asset)
        <button type="button" class="card media-tile{{ $chosen === $asset->id ? ' is-selected' : '' }}" role="option" aria-selected="{{ $chosen === $asset->id ? 'true' : 'false' }}" wire:key="md-{{ $asset->id }}" wire:click="choose('{{ $asset->id }}')"><span class="tile-check" aria-hidden="true"><span class="checkbox"><x-icon name="check" class="icon-sm" /></span></span><img class="media" src="{{ $asset->thumbnailUrl() }}" alt="" loading="lazy"><span class="media-tile-body"><span class="media-name">{{ $asset->original_name }}</span><span>{{ \App\Livewire\Media\MediaLibrary::size($asset->size_bytes) }} · {{ \App\Livewire\Media\MediaLibrary::use($asset) }}</span></span></button>
@endforeach
      </div>
    </x-ui.tab-panel>
  </x-ui.tabs>
  <x-ui.field for="md-alt" label="Alt text" required hint="Describe what the image shows." name="alt"><x-ui.input id="md-alt" placeholder="Describe what the image shows." x-model="alt" /></x-ui.field>
  <div class="dialog-actions"><x-ui.button variant="secondary" id="md-cancel" wire:click="close">Cancel</x-ui.button><x-ui.button id="md-use" wire:click="use" x-bind:disabled="! chosen || ! (alt ?? '').trim()" x-bind:aria-disabled="(! chosen || ! (alt ?? '').trim()) ? 'true' : 'false'" disabled aria-disabled="true">Use media</x-ui.button></div>
</div>
</div>
@endif
</div>
