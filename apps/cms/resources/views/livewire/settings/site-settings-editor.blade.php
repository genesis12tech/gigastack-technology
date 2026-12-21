{{--
| Site Settings (reference/cms/gigastack-technology-site-settings.html, FR-C15, FR-C16). The siteSettings Alpine
| component (resources/js/settings/site-settings.ts) holds the draft while you edit; wire:ignore keeps
| Livewire's morphing away from what it draws.
--}}
<div x-data="siteSettings(@js($config))" wire:ignore>
    <div class="editor-head ss-head">
      <div class="editor-title"><div class="editor-title-row"><h1 class="h4">Site settings</h1><span class="status" id="doc-status" x-bind:class="dirty() ? 'status-draft' : 'status-published'" x-text="statusText()"></span><span class="save-meta" id="save-meta" role="status" aria-live="polite" x-bind:class="{ 'is-dirty': dirty() && ! isSaved() }"><x-icon name="clock" class="icon-sm" /> <span id="save-text" x-text="saveText()"></span></span></div></div>
      <button class="btn btn-secondary" type="button" id="preview-toggle" x-bind:aria-pressed="previewing ? 'true' : 'false'" aria-controls="preview" x-on:click="togglePreview()"><x-icon name="panel-right" class="icon-sm" /> Preview</button>
      <button class="btn btn-secondary" type="button" id="discard" x-bind:hidden="! dirty()" hidden x-on:click="discard()">Discard draft</button>
      <button class="btn btn-secondary" type="button" id="save" x-bind:disabled="busy || ! dirty() || isSaved()" disabled x-on:click="save()">Save draft</button>
      <button class="btn btn-primary" type="button" id="publish" x-bind:disabled="busy || ! dirty()" disabled x-on:click="publish()">Publish</button>
    </div>
    <main class="cms-body ss-body">
      <div class="settings" x-bind:class="{ 'is-previewing': previewing }" id="settings">
        <div class="set-main">
          <div class="alert alert-error ss-errors" id="errors" tabindex="-1" x-bind:hidden="! errorsShown || ! problems.length" hidden><x-icon name="circle-alert" class="icon" /><div class="alert-body"><strong id="errors-title" x-text="errorsTitle()"></strong><ul id="errors-list"><template x-for="(p, i) in problems.slice(0, 12)" :key="i"><li><a href="#" x-on:click.prevent="goToProblem(p)"><strong x-text="tabName(p.tab)"></strong> — <span x-text="p.msg"></span></a></li></template><template x-if="problems.length > 12"><li x-text="'…and ' + (problems.length - 12) + ' more'"></li></template></ul></div></div>
          @include('livewire.settings.tabs.theme')
          @include('livewire.settings.tabs.brand')
          @include('livewire.settings.tabs.header')
          @include('livewire.settings.tabs.footer')
          @include('livewire.settings.tabs.home')
          @include('livewire.settings.tabs.comp')
          @include('livewire.settings.tabs.contact')
          @include('livewire.settings.tabs.seo')
          @include('livewire.settings.tabs.integr')
          @include('livewire.settings.tabs.status')
          @include('livewire.settings.tabs.adv')
          @include('livewire.settings.tabs.history')
        </div>
        <aside class="preview" id="preview" aria-label="Live preview">
          <div class="pv-bar"><div class="seg seg-sm" role="radiogroup" aria-label="Preview size">
            <label class="seg-opt"><input type="radio" name="pv-dev" value="desktop" x-bind:checked="dev === 'desktop'" x-on:change="setDevice('desktop')"><span><x-icon name="monitor" class="icon-sm" /> Desktop</span></label>
            <label class="seg-opt"><input type="radio" name="pv-dev" value="tablet" x-bind:checked="dev === 'tablet'" x-on:change="setDevice('tablet')"><span><x-icon name="tablet" class="icon-sm" /> Tablet</span></label>
            <label class="seg-opt"><input type="radio" name="pv-dev" value="mobile" x-bind:checked="dev === 'mobile'" x-on:change="setDevice('mobile')"><span><x-icon name="smartphone" class="icon-sm" /> Mobile</span></label></div>
            <div class="seg seg-sm" role="radiogroup" aria-label="Preview theme"><label class="seg-opt"><input type="radio" name="pv-mode" value="light" aria-label="Light" x-bind:checked="pvMode === 'light'" x-on:change="setMode('light')"><span><x-icon name="sun" class="icon-sm" /></span></label><label class="seg-opt" x-bind:title="form.theme.dark === 'light' ? 'Dark mode is turned off in Theme & colours' : ''"><input type="radio" name="pv-mode" value="dark" aria-label="Dark" x-bind:checked="pvMode === 'dark'" x-bind:disabled="form.theme.dark === 'light'" x-on:change="setMode('dark')"><span><x-icon name="moon" class="icon-sm" /></span></label></div>
          </div>
          <div class="pv-src"><span class="pv-chip" id="pv-chip" x-bind:class="{ 'is-draft': dirty() }" x-text="dirty() ? 'Showing your draft — not live yet' : 'Showing the live settings'">Showing the live settings</span><span class="small muted" id="pv-size">1280 px</span></div>
          <div class="pv-stage" id="pv-stage" x-ref="stage"><div class="pv-sizer" id="pv-sizer" x-ref="sizer"><div class="pv-viewport" id="pv-viewport" x-ref="viewport"><div class="pv" id="pv" x-ref="pv" x-on:click="previewClick($event)"></div></div></div></div>
        </aside>
      </div>
      <div class="dialog-layer" id="dlg" x-bind:hidden="! dialog.open" hidden x-on:keydown.escape="closeDialog(false)" x-on:keydown.enter="if ($event.target.tagName === 'INPUT') { $event.preventDefault(); closeDialog(true) }"><div class="dialog" role="alertdialog" aria-modal="true" aria-labelledby="dlg-title" aria-describedby="dlg-text" x-trap.noscroll="dialog.open"><h2 class="h3" id="dlg-title" x-text="dialog.title"></h2><div class="muted" id="dlg-text" x-html="dialog.text"></div><div class="dialog-actions"><button class="btn btn-secondary" type="button" id="dlg-cancel" x-ref="dlgCancel" x-bind:hidden="dialog.alert" x-on:click="closeDialog(false)">Cancel</button><button class="btn" x-bind:class="dialog.danger ? 'btn-danger' : 'btn-primary'" type="button" id="dlg-ok" x-ref="dlgOk" x-text="dialog.ok" x-on:click="closeDialog(true)"></button></div></div></div>
      <div class="toast" x-bind:class="{ 'is-hidden': ! toastShown }" role="status" aria-live="polite"><x-icon name="circle-check" class="icon" /><span x-text="toastText"></span><button type="button" class="toast-undo" x-bind:hidden="! undoFn" hidden x-on:click="undo()">Undo</button></div>
    </main>
</div>
