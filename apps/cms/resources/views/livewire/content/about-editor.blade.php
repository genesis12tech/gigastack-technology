{{-- The About editor: the Homepage editor's pieces, one card per section of the page. --}}
<div>
<x-editor.shell :summary="$summary" :preview="route('content.preview', ['type' => 'page', 'id' => $page->id])">
<x-ui.card title="Hero"><div class="form-grid">
<x-editor.text path="hero.eyebrow" label="Hero eyebrow" full />
<x-editor.text path="hero.headline" label="Hero headline" required />
<x-editor.text path="hero.highlight" label="Highlighted phrase" hint="Shown in the gradient." />
<x-editor.text path="hero.lead" label="Hero text" :rows="4" full />
</div></x-ui.card>
<x-ui.card title="Story"><div class="form-grid">
<x-editor.text path="story.eyebrow" label="Eyebrow" />
<x-editor.text path="story.heading" label="Heading" required />
</div></x-ui.card>
<x-ui.repeater title="Story paragraphs" :count="count($form['story']['paragraphs'] ?? [])" :min="1" add="addTo('story.paragraphs', 'paragraph')" add-label="Add paragraph" sort="reorder('story.paragraphs')">
@foreach ($form['story']['paragraphs'] ?? [] as $index => $paragraph)
<x-ui.repeater-item :name="'Paragraph '.($index + 1)" :index="$index" remove="removeItem('story.paragraphs', {{ $index }})" wire:key="paragraph-{{ $index }}"><x-editor.text :path="'story.paragraphs.'.$index" label="Text" :rows="4" required /></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
<x-ui.card title="Values"><x-editor.section-head path="values.head" /></x-ui.card>
<x-editor.cards path="values.items" title="Value cards" noun="Value" :items="$form['values']['items'] ?? []" add="Add value" />
<x-ui.card title="Process"><x-editor.section-head path="process.head" /></x-ui.card>
<x-editor.cards path="process.steps" title="Process steps" noun="Step" kind="step" :items="$form['process']['steps'] ?? []" add="Add step" />
<x-ui.card title="Commitments"><x-editor.section-head path="commitments.head" /></x-ui.card>
<x-editor.cards path="commitments.items" title="Commitment cards" noun="Commitment" :items="$form['commitments']['items'] ?? []" add="Add commitment" />
<x-ui.card title="CTA band"><div class="form-grid">
<x-editor.text path="ctaBand.heading" label="Headline" />
<x-editor.text path="ctaBand.highlight" label="Highlighted phrase" />
<x-editor.text path="ctaBand.text" label="Text" full />
</div></x-ui.card>
<x-slot:side>
<x-editor.image path="hero.image" />
<x-editor.seo-panel />
</x-slot:side>
</x-editor.shell>
</div>
