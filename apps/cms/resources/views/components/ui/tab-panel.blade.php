{{-- One panel of <x-ui.tabs>, shown while its tab is selected. --}}
@aware(['id', 'tabs' => [], 'selected' => null])
@props(['name'])
@php($shown = $name === ($selected ?? array_key_first($tabs)))
<div class="tab-panel" id="{{ $id }}-panel-{{ $name }}" role="tabpanel" aria-labelledby="{{ $id }}-tab-{{ $name }}"@if (! $shown) hidden @endif x-bind:hidden="active !== @js($name)">{{ $slot }}</div>
