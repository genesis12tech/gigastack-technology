{{-- reference/cms service-editor-web-design (and web-development, digital-marketing, branding, mobile-app-development: the same fields). --}}
@php
    $subPages = $this->subPages();
    $wyg = $form['whatYouGet'] ?? [];
    $faqs = $form['faqs'] ?? [];
@endphp
<div>
<x-editor.shell :summary="$summary" :preview="route('content.preview', ['type' => 'service', 'id' => $service->id])">
<x-ui.card title="Basics"><div class="form-grid">
<x-editor.text path="name" label="Name" required />
<x-editor.text path="slug" label="Slug" required />
<x-editor.text path="headline" label="Hero headline" />
<x-editor.text path="highlight" label="Highlighted phrase" />
<x-editor.text path="lead" label="Lead" :rows="4" full />
</div></x-ui.card>
<section class="card card-pad field-group" id="subpages"><div class="field-group-head"><div class="stack-xs"><h2 class="h4">Sub-service pages <span class="optional">({{ count($subPages) }})</span></h2><p class="small muted">Detail pages that sit under {{ $this->heading() }}. They appear in the Services menu, on the Services page and in this page’s services grid.</p></div></div><ul class="subpage-list" role="list">@foreach ($subPages as $subPage)<li class="subpage-row" wire:key="sub-{{ $subPage['path'] }}"><span class="subpage-name"><strong>{{ $subPage['name'] }}</strong><span class="small muted">{{ $subPage['path'] }}</span></span><x-ui.status :status="$subPage['status']" /><x-ui.button variant="secondary" size="sm" :href="$subPage['href']">Edit page</x-ui.button></li>@endforeach</ul></section>
<x-ui.repeater title="What you get" :count="count($wyg)" :min="4" :max="6" add="addWhatYouGet" :collapse="2" more="items" sort="reorder('whatYouGet')" id="wyg">
@foreach ($wyg as $index => $item)
<x-ui.repeater-item :name="'Item '.($index + 1)" :index="$index" remove="removeItem('whatYouGet', {{ $index }})" wire:key="wyg-{{ $index }}"><div class="form-grid">
<x-editor.text :path="'whatYouGet.'.$index.'.title'" label="Title" />
<x-editor.text :path="'whatYouGet.'.$index.'.line'" label="Line" />
</div></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
<x-ui.card title="Pain points" note="(4)"><div class="form-grid">
@foreach (range(0, 3) as $index)
<x-editor.text :path="'painPoints.'.$index" :label="'Pain point '.($index + 1)" />
@endforeach
</div></x-ui.card>
<x-ui.card title="Offer"><div class="form-grid">
<x-ui.field :for="\App\Livewire\Content\ContentEditor::fieldId('offer')" label="Offer" name="form.offer" hint="Launch · Optimize · Grow · Evolve"><x-ui.select :options="$this->offerOptions()" :value="$form['offer'] ?? null" wire:model="form.offer" /></x-ui.field>
<x-editor.text path="timeline" label="Typical timeline" />
<x-editor.text path="includes" label="Includes" full />
<x-editor.text path="pricing" label="How it's priced" full />
</div></x-ui.card>
<x-ui.card title="Results points" note="(3)"><div class="form-grid">
@foreach (range(0, 2) as $index)
<x-editor.text :path="'resultsPoints.'.$index" :label="'Point '.($index + 1)" full />
@endforeach
</div></x-ui.card>
<x-ui.card title="Handover">
<x-editor.text path="handover" label="Handover text" :rows="4" />
</x-ui.card>
<x-ui.repeater title="FAQs" :count="count($faqs)" add="addFaq" add-label="Add FAQ" :collapse="1" more="FAQs" sort="reorder('faqs')" id="faq">
@foreach ($faqs as $index => $faq)
<x-ui.repeater-item :name="'FAQ '.($index + 1)" :index="$index" remove="removeItem('faqs', {{ $index }})" wire:key="faq-{{ $index }}">
<x-editor.text :path="'faqs.'.$index.'.question'" label="Question" />
<x-editor.text :path="'faqs.'.$index.'.answer'" label="Answer" :rows="4" />
</x-ui.repeater-item>
@endforeach
</x-ui.repeater>
<x-ui.card title="Related case study">
<x-ui.field :for="\App\Livewire\Content\ContentEditor::fieldId('relatedCaseStudy')" label="Case study" name="form.relatedCaseStudy"><x-ui.select :options="$this->caseStudyOptions()" :value="$form['relatedCaseStudy'] ?? ''" wire:model="form.relatedCaseStudy" /></x-ui.field>
</x-ui.card>
<x-slot:side>
<x-editor.image path="featuredImage" />
<x-editor.seo-panel />
</x-slot:side>
</x-editor.shell>
</div>
