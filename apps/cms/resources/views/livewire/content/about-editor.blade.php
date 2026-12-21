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
<x-ui.card title="Team"><x-editor.section-head path="team.head" /></x-ui.card>
<x-editor.cards path="team.items" title="Discipline cards" noun="Discipline" :items="$form['team']['items'] ?? []" add="Add discipline" />
<x-ui.card title="Founder note" note="(optional)"><x-slot:actions>@if ($this->hasFounderNote())<x-ui.button variant="secondary" size="sm" wire:click="removeFounderNote">Remove founder note</x-ui.button>@endif</x-slot:actions><p class="small muted">Shown under the discipline cards once the quote, name, role and photo are all set. Leave it empty until the founder has written it in their own words.</p><div class="form-grid">
<x-editor.text path="founderNote.quote" label="Quote" :rows="4" full />
<x-editor.text path="founderNote.name" label="Name" />
<x-editor.text path="founderNote.role" label="Role" hint="Shown after the name, as “Founder, Gigastack Technology”." />
</div></x-ui.card>
<x-ui.card title="Who we work with"><x-editor.section-head path="audience.head" /></x-ui.card>
<x-editor.cards path="audience.items" title="Audience cards" noun="Audience" :items="$form['audience']['items'] ?? []" add="Add audience" />
<x-ui.card title="Fit check"><div class="form-grid">
<x-editor.text path="fitCheck.goodFit.heading" label="Great fit heading" required />
<x-editor.text path="fitCheck.poorFit.heading" label="Not the right fit heading" required />
</div></x-ui.card>
@foreach (['goodFit' => 'Great fit points', 'poorFit' => 'Not the right fit points'] as $column => $title)
<x-ui.repeater :title="$title" :count="count($form['fitCheck'][$column]['items'] ?? [])" :min="1" :add="'addTo(\'fitCheck.'.$column.'.items\', \'paragraph\')'" add-label="Add point" :sort="'reorder(\'fitCheck.'.$column.'.items\')'">
@foreach ($form['fitCheck'][$column]['items'] ?? [] as $index => $point)
<x-ui.repeater-item :name="'Point '.($index + 1)" :index="$index" :remove="'removeItem(\'fitCheck.'.$column.'.items\', '.$index.')'" wire:key="{{ $column }}-{{ $index }}"><x-editor.text :path="'fitCheck.'.$column.'.items.'.$index" label="Text" required full /></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
@endforeach
<x-ui.card title="CTA band"><div class="form-grid">
<x-editor.text path="ctaBand.heading" label="Headline" />
<x-editor.text path="ctaBand.highlight" label="Highlighted phrase" />
<x-editor.text path="ctaBand.text" label="Text" full />
</div></x-ui.card>
<x-slot:side>
<x-editor.image path="hero.image" />
<x-editor.image path="founderNote.photo" title="Founder photo" />
<x-editor.seo-panel />
</x-slot:side>
</x-editor.shell>
</div>
