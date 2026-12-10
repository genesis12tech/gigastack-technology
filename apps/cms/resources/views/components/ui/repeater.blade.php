{{--
| reference/cms repeater (service editor "What you get (4–6)"): an editor section with numbered items and an
| Add button, disabled at the maximum. Items are <x-ui.repeater-item>, whose Remove is disabled at the
| minimum. Livewire owns the list; drag-to-reorder arrives with the editor framework (C3).
--}}
@props(['title', 'count', 'min' => null, 'max' => null, 'add' => null, 'addLabel' => 'Add item'])
@php
    $note = match (true) {
        $min !== null && $max !== null && (int) $min === (int) $max => '('.$min.')',
        $min !== null && $max !== null => '('.$min.'–'.$max.')',
        $max !== null => '(up to '.$max.')',
        $min !== null => '(at least '.$min.')',
        default => null,
    };
    $full = $max !== null && (int) $count >= (int) $max;
@endphp
<x-ui.card :title="$title" :note="$note" {{ $attributes }}>{{ $slot }}@if ($add)<x-ui.button variant="secondary" size="sm" icon="plus" wire:click="{{ $add }}" :disabled="$full" :aria-disabled="$full ? 'true' : null">{{ $addLabel }}</x-ui.button>@endif</x-ui.card>
