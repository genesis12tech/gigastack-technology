{{-- A list of steps (Contact next steps): "Step N" with Title and Text. --}}
@props(['path', 'title', 'items' => []])
<x-ui.repeater :title="$title" :count="count($items)" :min="1" :add="'addTo(\''.$path.'\', \'step\')'" add-label="Add step" :sort="'reorder(\''.$path.'\')'">
@foreach ($items as $index => $item)
<x-ui.repeater-item :name="'Step '.($index + 1)" :index="$index" :remove="'removeItem(\''.$path.'\', '.$index.')'" wire:key="{{ $path }}-{{ $index }}"><div class="form-grid">
<x-editor.text :path="$path.'.'.$index.'.title'" label="Title" required full />
<x-editor.text :path="$path.'.'.$index.'.text'" label="Text" :rows="3" full />
</div></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
