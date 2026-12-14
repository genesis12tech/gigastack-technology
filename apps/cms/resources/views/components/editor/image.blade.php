{{--
| An image on a page (reference/cms "Featured image" panel): the current image, its alt text, and Change
| image. Choosing an image needs the media library, which arrives in C5; until then the button is disabled
| and says so, and the alt text stays editable. With no image yet (a new item) the panel shows the
| reference's empty drop area and the alt text field, and Publish stays locked: it needs the image.
--}}
@props(['path', 'title' => 'Featured image', 'altRequired' => true])
@php
    /** @var \App\Livewire\Content\ContentEditor $editor */
    $editor = \Livewire\Livewire::current();
    $image = $editor->value($path);
    $hasImage = is_array($image) && ($image['url'] ?? null);
    $hint = \App\Livewire\Content\ContentEditor::fieldId($path).'-picker-hint';
@endphp
<section class="card panel">
<h2 class="h4">{{ $title }}</h2>
@if ($hasImage)
<img class="media media-wide" src="{{ \App\Support\MediaUrl::to((string) $image['url']) }}" alt="">
<x-editor.text :path="$path.'.alt'" label="Alt text" :required="$altRequired" />
@elseif ($editor->isNew())
<div class="dropzone" aria-describedby="{{ $hint }}" data-gate-missing="{{ $title }}"><span class="icon-badge"><x-icon name="image" /></span><strong>No image yet</strong><span class="small muted">JPG, PNG or WebP · up to 5 MB</span></div>
<x-editor.text :path="$path.'.alt'" label="Alt text" :required="$altRequired" placeholder="Describe what the image shows" />
@endif
<x-ui.button variant="secondary" size="sm" icon="image" disabled :aria-describedby="$hint">{{ $hasImage ? 'Change image' : 'Choose image' }}</x-ui.button><span class="hint" id="{{ $hint }}">The media library arrives in a later update.</span>
</section>
