{{--
| reference/cms repeater (service editor "What you get (4–6)", homepage Buttons, legal Numbered sections):
| an editor section with numbered items and an Add button, disabled at the maximum. Items are
| <x-ui.repeater-item>, whose Remove is disabled at the minimum. Livewire owns the list.
| `sort` is the Livewire call that moves an item (wire:sort); items drag by their heading.
| `collapse` shows only that many items with "+ N more {noun}" for the rest (service editors); adding or
| removing shows them all. `hint` is the line under the heading ("Shown as letter tiles…"); `note` replaces the count note built from min/max ("(6 steps)", "(8)").
--}}
@props(['title', 'count', 'note' => null, 'hint' => null, 'min' => null, 'max' => null, 'add' => null, 'addLabel' => 'Add item', 'sort' => null, 'collapse' => null, 'more' => 'items', 'required' => false])
@php
    $note ??= match (true) {
        $min !== null && $max !== null && (int) $min === (int) $max => '('.$min.')',
        $min !== null && $max !== null => '('.$min.'–'.$max.')',
        $max !== null => '(up to '.$max.')',
        $min !== null => '(at least '.$min.')',
        default => null,
    };
    $full = $max !== null && (int) $count >= (int) $max;
    $hidden = $collapse !== null ? max(0, (int) $count - (int) $collapse) : 0;
@endphp
<x-ui.card :title="$title" :note="$note" :required="$required" :x-data="$collapse !== null ? '{ expanded: false }' : null" :wire:sort="$sort" {{ $attributes }}><x-slot:actions>@if ($hint !== null)<p class="small muted">{{ $hint }}</p>@endif</x-slot:actions>{{ $slot }}@if ($hidden > 0)<button class="more-toggle small muted" type="button" data-more x-show="! expanded" x-on:click="expanded = true; $nextTick(() => $root.querySelector('.repeat-item[data-extra] input, .repeat-item[data-extra] textarea')?.focus())">+ {{ $hidden }} more {{ $more }}</button>@endif{{ '' }}@if ($add)<x-ui.button variant="secondary" size="sm" icon="plus" wire:click="{{ $add }}" :x-on:click="$collapse !== null ? 'expanded = true' : null" :disabled="$full" :aria-disabled="$full ? 'true' : null">{{ $addLabel }}</x-ui.button>@endif</x-ui.card>
