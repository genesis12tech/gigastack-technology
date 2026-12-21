{{--
| One editor field bound to the payload: <x-editor.text path="hero.headline" label="Hero headline" required />.
| The input is wire:model="form.{path}", its id comes from the path (the summary links to it) and its error
| comes from the bag under form.{path}. `rows` makes it a textarea; `max` adds the reference character
| counter and `limit` the message shown as soon as the text goes over it.
--}}
@props(['path', 'label', 'required' => false, 'full' => false, 'hint' => null, 'max' => null, 'limit' => null, 'rows' => null, 'icon' => null, 'readonly' => false])
@php
    $id = \App\Livewire\Content\ContentEditor::fieldId($path);
    $editor = \Livewire\Livewire::current();
    $value = $editor instanceof \App\Livewire\Content\ContentEditor ? $editor->value($path) : null;
    $value = is_scalar($value) ? (string) $value : null;
@endphp
<x-ui.field :for="$id" :label="$label" :name="'form.'.$path" :required="$required" :full="$full" :hint="$hint" :max="$max" :value="$value" :limit="$limit">@if ($rows)<x-ui.textarea :rows="$rows" :value="$value" wire:model="form.{{ $path }}" {{ $attributes }} />@else<x-ui.input :icon="$icon" :value="$value" :readonly="$readonly ?: null" wire:model="form.{{ $path }}" {{ $attributes }} />@endif</x-ui.field>
