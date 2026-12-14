{{-- reference/cms case-study-editor-accounting (and case-study-editor-validation-error: unverified results). --}}
@php
    $results = $form['results'] ?? [];
    $gallery = $form['gallery'] ?? [];
@endphp
<div>
<x-editor.shell :summary="$summary" :preview="route('content.preview', ['type' => 'case-study', 'id' => $caseStudy->id])">
<x-ui.card title="Basics"><div class="form-grid">
<x-editor.text path="title" label="Title" required full />
<x-editor.text path="slug" label="Slug" />
<x-editor.text path="industry" label="Industry" />
<x-editor.text path="servicesUsed" label="Services used" />
<x-editor.text path="timeline" label="Timeline" />
</div><x-ui.toggle id="sample-tag" :on="(bool) ($form['sample'] ?? false)" wire:model="form.sample">Show “Sample case study” tag</x-ui.toggle></x-ui.card>
<x-ui.card title="Story">
<x-editor.text path="context" label="Context" :rows="4" />
<x-editor.text path="challenge.text" label="Challenge" :rows="4" />
<x-editor.text path="solution.text" label="Solution" :rows="4" />
</x-ui.card>
<x-ui.repeater title="Results" :count="count($results)" add="addResult" add-label="Add result" sort="reorder('results')" id="results">
@foreach ($results as $index => $result)
@php $verifiedId = \App\Livewire\Content\ContentEditor::fieldId('results.'.$index.'.verified'); @endphp
<x-ui.repeater-item :name="'Result '.($index + 1)" :index="$index" remove="removeItem('results', {{ $index }})" wire:key="res-{{ $index }}"><div class="form-grid">
<x-editor.text :path="'results.'.$index.'.value'" label="Value" placeholder="e.g. 2.1×" />
<x-editor.text :path="'results.'.$index.'.label'" label="Label" placeholder="What the number measures" />
</div><x-ui.checkbox :id="$verifiedId" :checked="(bool) ($result['verified'] ?? false)" wire:model="form.results.{{ $index }}.verified">Verified by client</x-ui.checkbox>@error('form.results.'.$index.'.verified')<span class="error-text"><x-icon name="circle-alert" class="icon-sm" /> {{ $message }}</span>@enderror</x-ui.repeater-item>
@endforeach
</x-ui.repeater>
<x-ui.card title="Gallery" :note="'('.count($gallery).')'"><div class="gallery">@foreach ($gallery as $index => $image)<button type="button" class="gallery-item" aria-label="Replace gallery image {{ $index + 1 }}" aria-describedby="gallery-hint" disabled><img class="media media-gallery" src="{{ \App\Support\MediaUrl::to((string) ($image['url'] ?? '')) }}" alt="{{ $image['alt'] ?? '' }}"></button>@endforeach</div><span class="hint" id="gallery-hint">The media library arrives in a later update.</span></x-ui.card>
<x-slot:side>
<x-editor.image path="featuredImage" />
<x-editor.seo-panel />
</x-slot:side>
</x-editor.shell>
</div>
