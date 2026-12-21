{{--
| reference/cms chip picker (homepage Featured content): one chip per item, pressed when selected. At the
| maximum, choosing another says "You can feature up to N. Deselect one first." instead.
--}}
@props(['path', 'label', 'note' => null, 'max', 'options' => []])
@php
    /** @var \App\Livewire\Content\ContentEditor $editor */
    $editor = \Livewire\Livewire::current();
    $selected = array_values((array) $editor->value($path));
    $id = \App\Livewire\Content\ContentEditor::fieldId($path);
    $full = count($selected) >= (int) $max;
@endphp
<div class="field" x-data="{ hint: false }"><span class="label" id="{{ $id }}">{{ $label }}@if ($note) <span class="optional">{{ $note }}</span>@endif</span><div class="chips" role="group" aria-labelledby="{{ $id }}" data-max="{{ $max }}">@foreach ($options as $value => $name)@php($on = in_array((string) $value, $selected, true))<button type="button" class="chip{{ $on ? ' is-selected' : '' }}" aria-pressed="{{ $on ? 'true' : 'false' }}" x-on:click="@if (! $on && $full) hint = true @else hint = false; dirty = true; $wire.toggleChip(@js($path), @js((string) $value), {{ (int) $max }}) @endif"><x-icon name="check" class="icon-sm" />{{ $name }}</button>@endforeach</div><span class="chips-hint" role="status" hidden x-bind:hidden="! hint">You can feature up to {{ $max }}. Deselect one first.</span></div>
