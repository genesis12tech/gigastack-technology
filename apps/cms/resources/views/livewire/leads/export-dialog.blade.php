{{--
| reference/cms export-csv, export-csv-preparing, -error and -no-rows (FR-C13), ported from the reference's
| script: the dialog names the count and the filters; Export CSV fetches the file for exactly those filters
| ("Preparing file…"), saves it under the server's name, then says "CSV downloaded · N leads".
--}}
<div class="dialog-layer" id="export-dialog" wire:key="export-dialog" style="display:none"
  x-data="{
    open: false, busy: false, failed: false, count: 0, url: '',
    show() { this.count = Number(this.$root.dataset.count); this.url = this.$root.dataset.url; this.busy = false; this.failed = false; this.open = true; document.documentElement.classList.add('has-dialog'); this.$nextTick(() => (this.count === 0 ? this.$refs.cancel : this.$refs.go).focus({ preventScroll: true })) },
    close() { this.open = false; this.busy = false; document.documentElement.classList.remove('has-dialog'); document.getElementById('export')?.focus({ preventScroll: true }) },
    async run() {
      if (this.busy || this.count === 0) return;
      this.busy = true; this.failed = false;
      try {
        const response = await fetch(this.url, { headers: { Accept: 'text/csv' }, credentials: 'same-origin' });
        if (! response.ok) throw new Error(response.status);
        const blob = await response.blob();
        if (! this.open) return;
        const name = ((response.headers.get('content-disposition') || '').match(/filename=&quot;?([^&quot;;]+)&quot;?/) || [])[1] || 'gigastack-leads.csv';
        const link = Object.assign(document.createElement('a'), { href: URL.createObjectURL(blob), download: name });
        document.body.appendChild(link); link.click();
        setTimeout(() => { URL.revokeObjectURL(link.href); link.remove() }, 0);
        const count = this.count;
        this.close();
        this.$dispatch('toast', { message: 'CSV downloaded · ' + count + ' lead' + (count === 1 ? '' : 's') });
      } catch (e) {
        this.busy = false; this.failed = true; this.$nextTick(() => this.$refs.go.focus({ preventScroll: true }));
      }
    },
  }"
  data-count="{{ $exportCount }}" data-url="{{ $exportUrl }}"
  x-show="open" x-on:open-export.window="show()" x-on:keydown.escape.window="open && close()" x-on:mousedown.self="close()">
  <div class="dialog dialog-sm" role="dialog" aria-modal="true" aria-labelledby="ex-title">
    <div class="dialog-head"><h2 class="h3" id="ex-title">Export {{ $exportCount }} {{ $exportCount === 1 ? 'lead' : 'leads' }}</h2><button class="btn btn-icon" type="button" aria-label="Close" id="ex-close" x-on:click="close()"><x-icon name="x" class="icon-sm" /></button></div>
    <span class="label" id="ex-chips-label">Filters applied</span>
    <div class="chips" id="ex-chips" aria-labelledby="ex-chips-label">@foreach ($exportChips as $chip)<span class="chip-filter">{{ $chip }}</span>@endforeach</div>
    @if ($exportCount === 0)<div class="alert alert-info" id="ex-none" role="status"><x-icon name="info" /><div class="alert-body"><strong>No leads match these filters</strong></div></div>@endif
    <div class="alert alert-error" id="ex-error" role="alert" x-show="failed" style="display:none"><x-icon name="circle-alert" /><div class="alert-body"><strong>Export failed. Try again.</strong></div></div>
    <p class="notice"><x-icon name="file-text" class="icon-sm" /><span>UTF-8 CSV, safe to open in Excel</span></p>
    <div class="dialog-actions"><button class="btn btn-secondary" type="button" id="ex-cancel" x-ref="cancel" x-on:click="close()">Cancel</button><button class="btn btn-primary" type="button" id="ex-go" x-ref="go" x-on:click="run()" x-bind:disabled="busy || count === 0" x-bind:aria-disabled="(busy || count === 0) ? 'true' : 'false'"><span x-show="! busy"><x-icon name="download" class="icon-sm" /> Export CSV</span><span x-show="busy" style="display:none"><x-icon name="loader-circle" class="icon-sm spinner" /> Preparing file…</span></button></div>
  </div>
</div>
