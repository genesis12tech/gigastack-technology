{{-- A list of titled cards (About values, commitments, process steps): "{noun} N" with Title and Text. --}}
@props(['path', 'title', 'noun', 'items' => [], 'kind' => 'card', 'add'])
<x-ui.repeater :title="$title" :count="count($items)" :min="1" :add="'addTo(\''.$path.'\', \''.$kind.'\')'" :add-label="$add" :sort="'reorder(\''.$path.'\')'">
@foreach ($items as $index => $item)
<x-ui.repeater-item :name="$noun.' '.($index + 1)" :index="$index" :remove="'removeItem(\''.$path.'\', '.$index.')'" wire:key="{{ $path }}-{{ $index }}"><div class="form-grid">
<x-editor.text :path="$path.'.'.$index.'.title'" label="Title" required full />
<x-editor.text :path="$path.'.'.$index.'.text'" label="Text" :rows="3" required full />
</div></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
