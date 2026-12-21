{{--
| An image on a page (reference/cms "Featured image" panel): the current image, its alt text, and Change
| image, which opens the Add media dialog for this field (FR-C08). With no image yet (a new item) the panel
| shows the reference's empty drop area, which opens the dialog too, and Publish stays locked: it needs the image.
--}}
@props(['path', 'title' => 'Featured image', 'altRequired' => true])
@php
    /** @var \App\Livewire\Content\ContentEditor $editor */
    $editor = \Livewire\Livewire::current();
    $image = $editor->value($path);
    $hasImage = is_array($image) && ($image['url'] ?? null);
    $open = '$dispatch(\'media-dialog-open\', { path: \''.$path.'\' })';
@endphp
<section class="card panel">
<h2 class="h4">{{ $title }}</h2>
@if ($hasImage)
<img class="media media-wide" src="{{ \App\Support\MediaUrl::to((string) $image['url']) }}" alt="">
<x-editor.text :path="$path.'.alt'" label="Alt text" :required="$altRequired" />
@elseif ($editor->isNew())
<div class="dropzone" data-gate-missing="{{ $title }}" x-on:click="{{ $open }}"><span class="icon-badge"><x-icon name="image" /></span><strong>No image yet</strong><span class="small muted">JPG, PNG or WebP · up to 5 MB</span></div>
<x-editor.text :path="$path.'.alt'" label="Alt text" :required="$altRequired" placeholder="Describe what the image shows" />
@endif
<x-ui.button variant="secondary" size="sm" icon="image" x-on:click="{{ $open }}">{{ $hasImage ? 'Change image' : 'Choose image' }}</x-ui.button>
</section>
