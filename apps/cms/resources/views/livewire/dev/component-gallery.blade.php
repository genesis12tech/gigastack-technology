{{-- The component library in every state (local and testing only). --}}
<div class="stack">
  <div class="page-head">
    <div class="stack">
      <span class="eyebrow">Development</span>
      <h1 class="h2">Components</h1>
      <p class="muted small">Every component of the CMS library, in every state.</p>
    </div>
  </div>

  <x-ui.card title="Buttons">
    <div class="header-actions">
      <x-ui.button>Primary</x-ui.button>
      <x-ui.button variant="secondary" icon="plus">Secondary</x-ui.button>
      <x-ui.button variant="ghost">Ghost</x-ui.button>
      <x-ui.button variant="danger" icon="trash-2">Delete</x-ui.button>
      <x-ui.button variant="icon" icon="pencil" label="Edit" />
      <x-ui.button size="sm">Small</x-ui.button>
      <x-ui.button disabled>Disabled</x-ui.button>
      <x-ui.button href="#">Link</x-ui.button>
    </div>
  </x-ui.card>

  <x-ui.card title="Fields">
    <div class="form-grid">
      <x-ui.field for="g-title" label="SEO title" required max="60" hint="Shown in search results." value="Cloud engineering services">
        <x-ui.input name="seo_title" value="Cloud engineering services" />
      </x-ui.field>
      <x-ui.field for="g-email" label="Email" error="Enter an email address like name@company.com.">
        <x-ui.input type="email" icon="users" name="email" />
      </x-ui.field>
      <x-ui.field for="g-status" label="Status">
        <x-ui.select name="status" :options="['draft' => 'Draft', 'published' => 'Published']" value="draft" />
      </x-ui.field>
      <x-ui.field for="g-summary" label="Summary" full max="160" hint="One or two sentences.">
        <x-ui.textarea name="summary" />
      </x-ui.field>
    </div>
    <x-ui.toggle id="g-sample" wire:model.live="showSample" :on="$showSample">Show sample tag</x-ui.toggle>
    <p class="muted small" id="g-sample-state">Sample tag {{ $showSample ? 'shown' : 'hidden' }}</p>
    <x-ui.checkbox id="g-terms" name="terms">I have checked the results</x-ui.checkbox>
  </x-ui.card>

  <x-ui.card title="Status">
    <div class="header-actions">
      @foreach (['draft', 'published', 'new', 'progress', 'qualified', 'closed', 'enabled', 'disabled', 'invited'] as $status)
        <x-ui.status :status="$status" />
      @endforeach
    </div>
  </x-ui.card>

  <x-ui.card title="Alerts">
    <x-ui.alert title="Scheduled" text="This page publishes on 12 December at 09:00." />
    <x-ui.alert type="warning" title="Unverified result" text="Verify the result before publishing." />
    <x-ui.alert type="error" title="Fix 2 fields to save"><ul><li><a href="#g-title">SEO title</a></li><li><a href="#g-email">Email</a></li></ul></x-ui.alert>
  </x-ui.card>

  <x-ui.card title="Table">
    <x-ui.table :columns="['Lead', 'Name', 'Status']" actions>
      @foreach ($leads as $lead)
        <tr wire:key="lead-{{ $lead['id'] }}"><td>{{ $lead['id'] }}</td><td>{{ $lead['name'] }}</td><td><x-ui.status :status="$lead['status']" /></td><td><x-ui.button variant="icon" icon="pencil" :label="'Open '.$lead['id']" /></td></tr>
      @endforeach
    </x-ui.table>
    <x-ui.pagination :paginator="$leads" noun="leads" />
    <x-ui.table :columns="['Lead', 'Name', 'Status']" is-empty empty="No leads match these filters." />
    <x-ui.table :columns="['Lead', 'Name', 'Status']" loading="Loading leads" skeleton-rows="3" />
  </x-ui.card>

  <x-ui.card title="Empty state and skeleton">
    <x-ui.empty-state icon="inbox" title="No enquiries yet" text="New enquiries from the website appear here." />
    <x-ui.skeleton size="lg" />
  </x-ui.card>

  <x-ui.card title="Tabs">
    <x-ui.tabs id="media" :tabs="['upload' => 'Upload', 'library' => 'Library']">
      <x-ui.tab-panel name="upload"><p>Drop an image here.</p></x-ui.tab-panel>
      <x-ui.tab-panel name="library"><p>Choose from the library.</p></x-ui.tab-panel>
    </x-ui.tabs>
  </x-ui.card>

  <x-ui.card title="Toast and confirm">
    <div class="header-actions">
      <x-ui.button id="g-publish" x-on:click="$dispatch('open-confirm', { name: 'publish' })">Publish</x-ui.button>
      <x-ui.button id="g-remove" variant="secondary" wire:click="removeImage">Remove image</x-ui.button>
    </div>
    <p class="muted small" id="g-image-state">Image {{ $imageRemoved ? 'removed' : 'attached' }}</p>
    <p class="muted small" id="g-publish-state">{{ $published ? 'Published' : 'Draft' }}</p>
  </x-ui.card>

  <x-ui.repeater title="What you get" :count="$items" :min="$this::MIN_ITEMS" :max="$this::MAX_ITEMS" add="addItem">
    @for ($i = 1; $i <= $items; $i++)
      <x-ui.repeater-item :name="'Item '.$i" :remove="'removeItem('.$i.')'" wire:key="item-{{ $i }}">
        <x-ui.field :for="'g-item-'.$i" label="Title"><x-ui.input /></x-ui.field>
      </x-ui.repeater-item>
    @endfor
  </x-ui.repeater>

  <x-ui.confirm-modal name="publish" title="Publish this page?" confirm="Publish" action="publish">It goes live on the website within a minute.</x-ui.confirm-modal>
</div>
