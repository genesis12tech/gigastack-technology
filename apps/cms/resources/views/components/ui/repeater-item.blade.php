{{-- One item of <x-ui.repeater>: its name ("Item 2") and Remove, then its fields. --}}
@aware(['count' => null, 'min' => null])
@props(['name', 'remove' => null])
@php($rest = \App\View\Ui\Attributes::render($attributes->getAttributes()))
<div class="repeat-item"{{ $rest->isNotEmpty() ? ' ' : '' }}{{ $rest }}><div class="repeat-head"><span class="repeat-name">{{ $name }}</span>@if ($remove)<x-ui.button variant="ghost" icon="trash-2" :label="'Remove '.$name" wire:click="{{ $remove }}" :disabled="$min !== null && $count !== null && (int) $count <= (int) $min" />@endif</div>{{ $slot }}</div>
