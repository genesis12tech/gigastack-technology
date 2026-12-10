{{--
| reference/cms switch row (case study editor "Show sample tag"): a button with role="switch". Alpine keeps
| it in step; wire:model on the component binds it to Livewire through x-modelable.
--}}
@props(['id', 'on' => false])
<label class="switch-row" x-data="{ on: @js((bool) $on) }" x-modelable="on" {{ $attributes }}><button type="button" class="switch{{ $on ? ' is-on' : '' }}" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" id="{{ $id }}" aria-labelledby="{{ $id }}-label" x-bind:class="{ 'is-on': on }" x-bind:aria-checked="on ? 'true' : 'false'" x-on:click="on = ! on"></button> <span id="{{ $id }}-label">{{ $slot }}</span></label>
