{{--
| An image on a page (reference/cms "Featured image" panel): the current image, its alt text, and Change
| image. Choosing an image needs the media library, which arrives in C5; until then the button is disabled
| and says so, and the alt text stays editable.
--}}
@props(['path', 'title' => 'Featured image', 'altRequired' => true])
@php
    /** @var \App\Livewire\Content\ContentEditor $editor */
    $editor = \Livewire\Livewire::current();
    $image = $editor->value($path);
    $hint = \App\Livewire\Content\ContentEditor::fieldId($path).'-picker-hint';
@endphp
<section class="card panel">
<h2 class="h4">{{ $title }}</h2>
@if (is_array($image) && ($image['url'] ?? null))
<img class="media media-wide" src="{{ \App\Support\MediaUrl::to((string) $image['url']) }}" alt="">
<x-editor.text :path="$path.'.alt'" label="Alt text" :required="$altRequired" />
@endif
<x-ui.button variant="secondary" size="sm" icon="image" disabled :aria-describedby="$hint">{{ is_array($image) ? 'Change image' : 'Choose image' }}</x-ui.button><span class="hint" id="{{ $hint }}">The media library arrives in a later update.</span>
</section>
