{{--
| The editor screen (reference/cms page-editor-* and legal-editor-*): the sticky head with Back, title,
| status and save note, Preview, Unpublish (while published), Save draft and Publish; then the form, its
| main column (the slot) and side panel (`side`). While a save runs the note says "Saving changes…" and
| the buttons wait; a failed check shows the summary and moves focus to it; a server failure keeps the input
| and offers Retry. Publish and Unpublish ask first (S29).
--}}
@props(['summary' => [], 'preview' => null, 'notice' => null])
@php
    /** @var \App\Livewire\Content\ContentEditor $editor */
    $editor = \Livewire\Livewire::current();
    $back = $editor->back();
    $published = $editor->isPublished();
    $busy = 'save,retry,publish,requestPublish,unpublish';
    $note = $editor->savedLabel.' '.$editor->savedAt;
    $new = $editor->isNew();
    $intro = $new ? $editor->newNotice() : null;
    $nameId = \App\Livewire\Content\ContentEditor::fieldId($editor->namePath());
    $gate = $new ? [
        'nameId' => $nameId,
        'slugId' => \App\Livewire\Content\ContentEditor::fieldId('slug'),
        'canonicalId' => \App\Livewire\Content\ContentEditor::fieldId('seo.canonicalUrl'),
        'canonicalBase' => rtrim((string) config('cms.website_url'), '/').$editor->addressBase(),
        'ready' => $intro['ready'],
    ] : null;
@endphp
<div @if ($gate) x-data="cmsNewItem(@js($gate))"@else x-data="{ dirty: false }"@endif x-on:editor-saved.window="dirty = false" x-on:media-chosen.window="dirty = true" x-on:editor-invalid.window="$nextTick(() => { const summary = document.getElementById('error-summary'); if (summary) { summary.scrollIntoView({ block: 'center', behavior: 'smooth' }); summary.focus({ preventScroll: true }) } })">
    <div class="editor-head">
      <a class="link" href="{{ $back['href'] }}"><x-icon name="arrow-left" class="icon-sm" /> {{ $back['label'] }}</a>
      <div class="editor-title"><div class="editor-title-row">@if ($new)<h1 class="h4" id="doc-title" x-text="$wire.form[@js($editor->namePath())]?.trim() || @js($editor->newHeading())">{{ $editor->newHeading() }}</h1><x-ui.status status="draft" /><span class="save-meta" id="save-meta" role="status" aria-live="polite" wire:loading.remove wire:target="{{ $busy }}"><x-icon name="info" class="icon-sm" /> <span id="save-text">Not saved yet</span></span><span class="save-meta" role="status" aria-live="polite" wire:loading.inline-flex wire:target="{{ $busy }}"><x-icon name="loader-circle" class="icon-sm spinner" /> <span>Saving changes…</span></span>@else<h1 class="h4">{{ $editor->heading() }}</h1><x-ui.status :status="$published ? 'published' : 'draft'" /><span class="save-meta" id="save-meta" x-bind:class="{ 'is-dirty': dirty }" wire:loading.remove wire:target="{{ $busy }}"><x-icon name="clock" class="icon-sm" /> <span id="save-text" x-text="dirty ? 'Unsaved changes' : @js($note)">{{ $note }}</span></span><span class="save-meta" role="status" aria-live="polite" wire:loading.inline-flex wire:target="{{ $busy }}"><x-icon name="loader-circle" class="icon-sm spinner" /> <span>Saving changes…</span></span>@endif</div></div>
      @if ($preview && ! $new)<x-ui.button variant="secondary" icon="external-link" :href="$preview" target="_blank" rel="noopener">Preview</x-ui.button>@endif
      @if ($published)<x-ui.button variant="danger" id="unpublish" x-on:click="$dispatch('open-confirm', { name: 'unpublish' })" wire:loading.attr="disabled" wire:target="{{ $busy }}">Unpublish</x-ui.button>@endif
      <x-ui.button variant="secondary" id="save" wire:click="save" wire:loading.attr="disabled" wire:target="{{ $busy }}">Save draft</x-ui.button>
      @if ($new)
      <x-ui.button id="publish" wire:click="requestPublish" wire:ignore.self disabled aria-disabled="true">Publish</x-ui.button>
      @else
      <x-ui.button id="publish" wire:click="requestPublish" wire:loading.attr="disabled" wire:target="{{ $busy }}">Publish</x-ui.button>
      @endif
    </div>
    <main class="cms-body">
      <form class="editor-grid" id="editor" novalidate x-on:submit.prevent x-on:input="dirty = true">
        <div class="editor-main">
@if ($intro)
<div class="alert alert-info" role="status"><x-icon name="info" /><div class="alert-body"><strong>{{ $intro['title'] }}</strong><span id="publish-hint">{{ $intro['hint'] }}</span></div></div>
@endif
@if ($editor->failed)
<div class="alert alert-error" id="save-error" role="alert"><x-icon name="circle-alert" /><div class="alert-body"><strong>Could not save. Retry safely — nothing was published.</strong><x-ui.button variant="secondary" size="sm" icon="refresh-cw" id="retry" wire:click="retry" wire:loading.attr="disabled" wire:target="{{ $busy }}">Retry</x-ui.button></div></div>
@endif
@if ($summary !== [])
<div class="alert alert-error" id="error-summary" role="alert" tabindex="-1"><x-icon name="circle-alert" /><div class="alert-body"><strong id="error-title">{{ $editor->summaryTitle(count($summary)) }}</strong><ul id="error-list">@foreach ($summary as $error)<li><a href="#{{ $error['id'] }}" x-on:click.prevent="const field = document.getElementById(@js($error['id'])); if (field) { field.scrollIntoView({ block: 'center', behavior: 'smooth' }); field.focus({ preventScroll: true }) }">{{ $error['text'] }}</a></li>@endforeach</ul></div></div>
@endif
{{ $notice ?? '' }}
{{ $slot }}
        </div>
        <div class="side-panel">
{{ $side ?? '' }}
        </div>
      </form>
    </main>
    <livewire:media.media-dialog />
    <x-ui.confirm-modal name="publish" :title="'Publish this '.$editor->noun().'?'" confirm="Publish" action="publish">It will appear on the website within a minute.</x-ui.confirm-modal>
    <x-ui.confirm-modal name="unpublish" :title="'Unpublish this '.$editor->noun().'?'" confirm="Unpublish" variant="danger" action="unpublish">It will stop appearing on the website and its link will show ‘page not found’.</x-ui.confirm-modal>
</div>
