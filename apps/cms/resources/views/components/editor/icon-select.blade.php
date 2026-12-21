{{--
| The Icon select of an icon item (sub-service What we build / What's included / What every … includes):
| <x-editor.icon-select path="sections.features.items.0.icon" :options="IconVocabulary::options()" />.
| A blank choice is stored as null (no icon).
--}}
@props(['path', 'options', 'label' => 'Icon'])
@php
    $id = \App\Livewire\Content\ContentEditor::fieldId($path);
    $editor = \Livewire\Livewire::current();
    $value = $editor instanceof \App\Livewire\Content\ContentEditor ? $editor->value($path) : null;
@endphp
<x-ui.field :for="$id" :label="$label" :name="'form.'.$path"><x-ui.select :options="$options" :value="is_scalar($value) ? (string) $value : ''" wire:model="form.{{ $path }}" /></x-ui.field>
