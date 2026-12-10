{{--
| reference/cms confirm dialog (publish, unpublish, remove). Open it with an `open-confirm` event naming it:
| $dispatch('open-confirm', { name: 'publish' }) or, from Livewire, $this->dispatch('open-confirm', name: 'publish').
| Focus stays inside and starts on Cancel so Enter never confirms by accident; Esc and the backdrop cancel;
| focus returns to where it was. Confirm calls the Livewire `action`.
--}}
@props(['name', 'title', 'confirm' => 'Confirm', 'cancel' => 'Cancel', 'variant' => 'primary', 'action' => null])
<div class="dialog-layer" hidden x-data="{ open: false, show() { this.open = true }, close() { this.open = false } }" x-bind:hidden="! open" x-on:open-confirm.window="if ($event.detail.name === '{{ $name }}') show()" x-on:keydown.escape.prevent.stop="close()" x-on:mousedown.self="close()"><div class="dialog dialog-sm" role="alertdialog" aria-modal="true" aria-labelledby="{{ $name }}-title" aria-describedby="{{ $name }}-text" x-trap.noscroll="open"><h2 class="h3" id="{{ $name }}-title">{{ $title }}</h2><p class="muted" id="{{ $name }}-text">{{ $slot }}</p><div class="dialog-actions"><x-ui.button variant="secondary" x-on:click="close()">{{ $cancel }}</x-ui.button><x-ui.button :variant="$variant" wire:click="{{ $action }}" x-on:click="close()">{{ $confirm }}</x-ui.button></div></div></div>
