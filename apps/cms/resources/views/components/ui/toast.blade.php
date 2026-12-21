{{--
| reference/cms toast (media library: "Image removed · Undo"). One per page, in the admin layout. Show it
| with a `toast` window event — from Livewire: $this->dispatch('toast', message: 'Image removed',
| undo: 'image-restore') — or flash ['message' => …] as `toast` before a redirect. Undo dispatches the
| named Livewire event. It hides after 4 s, or 6 s when it offers Undo, as the reference does.
--}}
<div class="toast is-hidden" id="toast" role="status" aria-live="polite" x-data="cmsToast({{ json_encode(session('toast')) }})" x-bind:class="{ 'is-hidden': ! visible, 'is-error': error }" x-on:toast.window="show($event.detail)"><x-icon name="circle-check" x-show="! error" /><x-icon name="circle-alert" x-show="error" style="display:none" /><span id="toast-text" x-text="message"></span><button class="toast-action" type="button" hidden x-bind:hidden="! undo" x-on:click="runUndo()">Undo</button></div>
