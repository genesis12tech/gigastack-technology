{{-- reference/cms article-editor. Body blocks drag by their heading (wire:sort). --}}
@php
    use App\Livewire\Content\ContentEditor;

    $blocks = $form['blocks'] ?? [];
    $new = ! $insight->exists;
    $kinds = ['heading' => 'Heading', 'paragraph' => 'Paragraph', 'quote' => 'Quote'];
@endphp
<div>
<x-editor.shell :summary="$summary" :preview="$new ? null : route('content.preview', ['type' => 'insight', 'id' => $insight->id])">
<x-ui.card title="Basics"><div class="form-grid">
<x-editor.text path="title" label="Title" required full :placeholder="$new ? 'e.g. Five signs your website is costing you leads' : null" />
<x-editor.text path="slug" label="Slug" :required="$new" :placeholder="$new ? 'five-signs-website-costing-leads' : null" :hint="$new ? 'Created from the title. Used in /insights/…' : null" />
<x-ui.field :for="ContentEditor::fieldId('topic')" label="Topic" name="form.topic" :required="$new"><x-ui.select :options="$this->topicOptions()" :value="$form['topic'] ?? null" wire:model="form.topic" /></x-ui.field>
<x-ui.field for="readtime" label="Read time" hint="Calculated automatically."><x-ui.input class="is-readonly" :value="$this->readTime()" :placeholder="$new ? '—' : null" readonly /></x-ui.field>
<x-ui.field :for="ContentEditor::fieldId('relatedServiceSlug')" label="Related service" name="form.relatedServiceSlug"><x-ui.select :options="$this->serviceOptions()" :value="$form['relatedServiceSlug'] ?? ''" wire:model="form.relatedServiceSlug" /></x-ui.field>
</div></x-ui.card>
<x-ui.repeater title="Body" :required="$new" :count="count($blocks)" note="" sort="reorder('blocks')" id="body" :data-gate="$new ? 'Body text' : null">
@foreach ($blocks as $index => $block)
@php
    $kind = $kinds[$block['type'] ?? ''] ?? 'Paragraph';
    $path = 'blocks.'.$index.'.text';
@endphp
<x-ui.repeater-item :name="$kind" :index="$index" remove="removeItem('blocks', {{ $index }})" wire:key="block-{{ $index }}" :data-kind="$kind">
<x-ui.field :for="ContentEditor::fieldId($path)" :name="'form.'.$path" :required="false">@if ($kind === 'Heading')<x-ui.input :value="$block['text'] ?? ''" wire:model="form.{{ $path }}" :aria-label="$kind" placeholder="Section heading" />@else<x-ui.textarea :rows="4" :value="$block['text'] ?? ''" wire:model="form.{{ $path }}" :aria-label="$kind" :placeholder="$new && $index === 0 && $kind === 'Paragraph' ? 'Open with the problem your reader has.' : $kind.' text'" />@endif</x-ui.field>
</x-ui.repeater-item>
@endforeach
<div class="inline-actions" id="add-blocks">@foreach ($kinds as $type => $label)<x-ui.button variant="secondary" size="sm" icon="plus" wire:click="addBlock('{{ $type }}')">{{ $label }}</x-ui.button>@endforeach</div>
</x-ui.repeater>
<x-slot:side>
<x-editor.image path="featuredImage" />
<x-editor.seo-panel />
</x-slot:side>
</x-editor.shell>
</div>
