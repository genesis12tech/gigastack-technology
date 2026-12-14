{{-- reference/cms case-study-editor-accounting (and case-study-editor-validation-error: unverified results); case-study-new when the case study is new. --}}
@php
    $results = $form['results'] ?? [];
    $gallery = $form['gallery'] ?? [];
    $new = ! $caseStudy->exists;
@endphp
<div>
<x-editor.shell :summary="$summary" :preview="$new ? null : route('content.preview', ['type' => 'case-study', 'id' => $caseStudy->id])">
<x-ui.card title="Basics"><div class="form-grid">
<x-editor.text path="title" label="Title" required full :placeholder="$new ? 'e.g. A faster booking site for a Kolkata clinic' : null" />
<x-editor.text path="slug" label="Slug" :required="$new" :placeholder="$new ? 'faster-booking-site-clinic' : null" :hint="$new ? 'Created from the title. Used in /case-studies/…' : null" />
<x-editor.text path="industry" label="Industry" :placeholder="$new ? 'e.g. Healthcare' : null" />
<x-editor.text path="servicesUsed" label="Services used" :placeholder="$new ? 'e.g. Web Design, Web Development' : null" />
<x-editor.text path="timeline" label="Timeline" :placeholder="$new ? 'e.g. 8 weeks' : null" />
</div><x-ui.toggle id="sample-tag" :on="(bool) ($form['sample'] ?? false)" wire:model="form.sample">Show “Sample case study” tag</x-ui.toggle></x-ui.card>
<x-ui.card title="Story">
<x-editor.text path="context" label="Context" :rows="4" :required="$new" :placeholder="$new ? 'Who the client is and where they started.' : null" />
<x-editor.text path="challenge.text" label="Challenge" :rows="4" :required="$new" :placeholder="$new ? 'What was going wrong.' : null" />
<x-editor.text path="solution.text" label="Solution" :rows="4" :required="$new" :placeholder="$new ? 'What we did about it.' : null" />
</x-ui.card>
<x-ui.repeater title="Results" :required="$new" :count="count($results)" add="addResult" add-label="Add result" sort="reorder('results')" id="results" :data-gate="$new ? 'at least one result' : null">
@foreach ($results as $index => $result)
@php $verifiedId = \App\Livewire\Content\ContentEditor::fieldId('results.'.$index.'.verified'); @endphp
<x-ui.repeater-item :name="'Result '.($index + 1)" :index="$index" remove="removeItem('results', {{ $index }})" wire:key="res-{{ $index }}"><div class="form-grid">
<x-editor.text :path="'results.'.$index.'.value'" label="Value" placeholder="e.g. 2.1×" />
<x-editor.text :path="'results.'.$index.'.label'" label="Label" placeholder="What the number measures" />
</div><x-ui.checkbox :id="$verifiedId" :checked="(bool) ($result['verified'] ?? false)" wire:model="form.results.{{ $index }}.verified">Verified by client</x-ui.checkbox>@error('form.results.'.$index.'.verified')<span class="error-text"><x-icon name="circle-alert" class="icon-sm" /> {{ $message }}</span>@enderror</x-ui.repeater-item>
@endforeach
</x-ui.repeater>
@if ($new)
<x-ui.card title="Gallery" note="(2)"><div class="gallery">@foreach ([1, 2] as $slot)<div class="dropzone dropzone-sm" aria-describedby="gallery-hint"><span class="icon-badge"><x-icon name="image" /></span><strong>Image {{ $slot }}</strong><span class="small muted">JPG, PNG or WebP · up to 5 MB</span></div>@endforeach</div><span class="hint" id="gallery-hint">The media library arrives in a later update.</span></x-ui.card>
@else
<x-ui.card title="Gallery" :note="'('.count($gallery).')'"><div class="gallery">@foreach ($gallery as $index => $image)<button type="button" class="gallery-item" aria-label="Replace gallery image {{ $index + 1 }}" aria-describedby="gallery-hint" disabled><img class="media media-gallery" src="{{ \App\Support\MediaUrl::to((string) ($image['url'] ?? '')) }}" alt="{{ $image['alt'] ?? '' }}"></button>@endforeach</div><span class="hint" id="gallery-hint">The media library arrives in a later update.</span></x-ui.card>
@endif
<x-slot:side>
<x-editor.image path="featuredImage" />
<x-editor.seo-panel />
</x-slot:side>
</x-editor.shell>
</div>
