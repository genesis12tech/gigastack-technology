{{--
| One item of <x-ui.repeater>: its name ("Item 2") and Remove, then its fields. `index` places it for
| wire:sort (dragged by its heading) and for the repeater's "+ N more" collapse.
--}}
@aware(['count' => null, 'min' => null, 'sort' => null, 'collapse' => null])
@props(['name', 'remove' => null, 'index' => null])
@php
    $extra = $collapse !== null && $index !== null && (int) $index >= (int) $collapse;
    $own = array_filter([
        'wire:sort:item' => $sort !== null && $index !== null ? (string) $index : null,
        'data-extra' => $extra ? true : null,
        'hidden' => $extra ? true : null,
        'x-bind:hidden' => $extra ? '! expanded' : null,
    ], fn ($value) => $value !== null);
    $rest = \App\View\Ui\Attributes::render($own + $attributes->getAttributes());
@endphp
<div class="repeat-item"{{ $rest->isNotEmpty() ? ' ' : '' }}{{ $rest }}><div class="repeat-head"@if ($sort !== null) wire:sort:handle{{ '' }}@endif><span class="repeat-name">{{ $name }}</span>@if ($remove)<x-ui.button variant="ghost" icon="trash-2" :label="'Remove '.$name" wire:click="{{ $remove }}" :wire:sort:ignore="$sort !== null ? true : null" :disabled="$min !== null && $count !== null && (int) $count <= (int) $min" />@endif</div>{{ $slot }}</div>
