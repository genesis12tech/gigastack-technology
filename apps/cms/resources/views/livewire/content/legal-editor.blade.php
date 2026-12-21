{{-- reference/cms legal-editor-privacy: title, effective date, numbered sections and SEO. --}}
@php
    $dateId = \App\Livewire\Content\ContentEditor::fieldId('effectiveDate');
    $date = $form['effectiveDate'] ?? null;
@endphp
<div>
<x-editor.shell :summary="$summary" :preview="route('content.preview', ['type' => 'legal', 'id' => $legal->id])">
<x-slot:notice>@unless ($legal->isPublished())<x-ui.alert type="warning" title="Legal text must come from Gigastack Technology Pvt Ltd." text="This page stays Draft until approved text is added." />@endunless</x-slot:notice>
<x-ui.card title="Page"><div class="form-grid">
<x-editor.text path="title" label="Title" required />
<x-ui.field :for="$dateId" label="Effective date" name="form.effectiveDate"><label class="input{{ $errors->has('form.effectiveDate') ? ' is-error' : '' }}"><input id="{{ $dateId }}" type="{{ $date ? 'date' : 'text' }}" placeholder="[to be supplied]" @if ($date) value="{{ $date }}" @endif wire:model="form.effectiveDate" x-on:focus="$el.type = 'date'" x-on:blur="if (! $el.value) $el.type = 'text'" @if ($errors->has('form.effectiveDate')) aria-invalid="true" aria-describedby="{{ $dateId }}-err" @endif><x-icon name="calendar" /></label></x-ui.field>
</div></x-ui.card>
<x-ui.repeater title="Numbered sections" :count="count($form['sections'] ?? [])" add="addSection" add-label="Add section" sort="reorder('sections')" id="sections">
@foreach ($form['sections'] ?? [] as $index => $section)
<x-ui.repeater-item :name="'Section '.($index + 1)" :index="$index" remove="removeItem('sections', {{ $index }})" wire:key="section-{{ $index }}">
<x-editor.text :path="'sections.'.$index.'.heading'" label="Heading" />
<x-editor.text :path="'sections.'.$index.'.body'" label="Text" :rows="4" placeholder="Approved text will be supplied by Gigastack Technology Pvt Ltd." />
</x-ui.repeater-item>
@endforeach
</x-ui.repeater>
<x-slot:side>
<x-editor.seo-panel />
</x-slot:side>
</x-editor.shell>
</div>
