{{-- reference/cms service-editor-web-design (and web-development, digital-marketing, branding, mobile-app-development: the same fields). --}}
@php
    $subPages = $this->subPages();
    $wyg = $form['whatYouGet'] ?? [];
    $faqs = $form['faqs'] ?? [];
    $new = ! $service->exists;
    $ph = fn (string $text): ?string => $new ? $text : null;
@endphp
<div>
<x-editor.shell :summary="$summary" :preview="$new ? null : route('content.preview', ['type' => 'service', 'id' => $service->id])">
<x-ui.card title="Basics"><div class="form-grid">
<x-editor.text path="name" label="Name" required :placeholder="$ph('e.g. Brand Identity')" />
<x-editor.text path="slug" label="Slug" required :placeholder="$ph('brand-identity')" :hint="$ph('Created from the name. Used in /services/…')" />
<x-editor.text path="headline" label="Hero headline" :required="$new" :placeholder="$ph('Headline text')" />
<x-editor.text path="highlight" label="Highlighted phrase" :placeholder="$ph('Shown in the gradient')" />
<x-editor.text path="lead" label="Lead" :rows="4" full :required="$new" :placeholder="$ph('One or two sentences under the headline.')" />
</div></x-ui.card>
@unless ($new)
<section class="card card-pad field-group" id="subpages"><div class="field-group-head"><div class="stack-xs"><h2 class="h4">Sub-service pages <span class="optional">({{ count($subPages) }})</span></h2><p class="small muted">Detail pages that sit under {{ $this->heading() }}. They appear in the Services menu, on the Services page and in this page’s services grid.</p></div><x-ui.button size="sm" icon="plus" :href="route('services.sub-services.create', ['service' => $service->slug])">Create page</x-ui.button></div><ul class="subpage-list" role="list">@foreach ($subPages as $subPage)<li class="subpage-row" wire:key="sub-{{ $subPage['path'] }}"><span class="subpage-name"><strong>{{ $subPage['name'] }}</strong><span class="small muted">{{ $subPage['path'] }}</span></span><x-ui.status :status="$subPage['status']" /><x-ui.button variant="secondary" size="sm" :href="$subPage['href']">Edit page</x-ui.button></li>@endforeach</ul></section>
@endunless
<x-ui.repeater title="What you get" :count="count($wyg)" :min="4" :max="6" add="addWhatYouGet" :collapse="2" more="items" sort="reorder('whatYouGet')" id="wyg">
@foreach ($wyg as $index => $item)
<x-ui.repeater-item :name="'Item '.($index + 1)" :index="$index" remove="removeItem('whatYouGet', {{ $index }})" wire:key="wyg-{{ $index }}"><div class="form-grid">
<x-editor.text :path="'whatYouGet.'.$index.'.title'" label="Title" :placeholder="$ph('Deliverable')" />
<x-editor.text :path="'whatYouGet.'.$index.'.line'" label="Line" :placeholder="$ph('One-line description')" />
</div></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
<x-ui.card title="Pain points" note="(4)"><div class="form-grid">
@foreach (range(0, 3) as $index)
<x-editor.text :path="'painPoints.'.$index" :label="'Pain point '.($index + 1)" :placeholder="$ph('A problem this service solves')" />
@endforeach
</div></x-ui.card>
<x-ui.card title="Offer"><div class="form-grid">
<x-ui.field :for="\App\Livewire\Content\ContentEditor::fieldId('offer')" label="Offer" name="form.offer" hint="Launch · Optimize · Grow · Evolve"><x-ui.select :options="$this->offerOptions()" :value="$form['offer'] ?? null" wire:model="form.offer" /></x-ui.field>
<x-editor.text path="timeline" label="Typical timeline" :placeholder="$ph('e.g. 8–12 weeks')" />
<x-editor.text path="includes" label="Includes" full :placeholder="$ph('What the offer covers')" />
<x-editor.text path="pricing" label="How it's priced" full :placeholder="$ph('e.g. Fixed scope with milestone payments')" />
</div></x-ui.card>
<x-ui.card title="Results points" note="(3)"><div class="form-grid">
@foreach (range(0, 2) as $index)
<x-editor.text :path="'resultsPoints.'.$index" :label="'Point '.($index + 1)" full :placeholder="$ph('How results are measured')" />
@endforeach
</div></x-ui.card>
<x-ui.card title="Handover">
<x-editor.text path="handover" label="Handover text" :rows="4" :placeholder="$ph('How the work is built and handed over.')" />
</x-ui.card>
<x-ui.repeater title="FAQs" :count="count($faqs)" add="addFaq" add-label="Add FAQ" :collapse="1" more="FAQs" sort="reorder('faqs')" id="faq">
@foreach ($faqs as $index => $faq)
<x-ui.repeater-item :name="'FAQ '.($index + 1)" :index="$index" remove="removeItem('faqs', {{ $index }})" wire:key="faq-{{ $index }}">
<x-editor.text :path="'faqs.'.$index.'.question'" label="Question" :placeholder="$ph('Question')" />
<x-editor.text :path="'faqs.'.$index.'.answer'" label="Answer" :rows="4" :placeholder="$ph('Answer')" />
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
