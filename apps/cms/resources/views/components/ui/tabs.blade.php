{{--
| reference/cms tabs (media dialog: Upload · Library). Panels are <x-ui.tab-panel name="…">. Arrow keys move
| between tabs and select them, as the reference does; Home and End jump to the ends.
--}}
@props(['id', 'tabs' => [], 'selected' => null])
@php($selected ??= array_key_first($tabs))
<div x-data="cmsTabs(@js($id), @js(array_keys($tabs)), @js($selected))" {{ $attributes }}><div class="tabs" role="tablist" x-on:keydown.arrow-right.prevent="move(1)" x-on:keydown.arrow-left.prevent="move(-1)" x-on:keydown.home.prevent="select(names[0])" x-on:keydown.end.prevent="select(names[names.length - 1])">@foreach ($tabs as $name => $label)<button class="tab{{ $name === $selected ? ' is-active' : '' }}" role="tab" type="button" id="{{ $id }}-tab-{{ $name }}" aria-selected="{{ $name === $selected ? 'true' : 'false' }}" aria-controls="{{ $id }}-panel-{{ $name }}"@if ($name !== $selected) tabindex="-1"@endif x-bind:class="{ 'is-active': active === @js($name) }" x-bind:aria-selected="active === @js($name) ? 'true' : 'false'" x-bind:tabindex="active === @js($name) ? 0 : -1" x-on:click="select(@js($name))">{{ $label }}</button>@endforeach</div>{{ $slot }}</div>
