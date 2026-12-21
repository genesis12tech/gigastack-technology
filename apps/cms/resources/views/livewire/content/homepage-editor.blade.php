{{-- reference/cms page-editor-homepage (and its saving, saved, validation-error and server-failure states). --}}
<div>
<x-editor.shell :summary="$summary" :preview="route('content.preview', ['type' => 'page', 'id' => $page->id])">
<x-ui.card title="Hero"><div class="form-grid">
<x-editor.text path="hero.eyebrow" label="Hero eyebrow" full />
<x-editor.text path="hero.headline" label="Hero headline" required />
<x-editor.text path="hero.highlight" label="Highlighted phrase" hint="Shown in the gradient." />
<x-editor.text path="hero.lead" label="Hero text" :rows="4" full />
</div></x-ui.card>
<x-ui.repeater title="Buttons" :count="count($form['hero']['buttons'] ?? [])" add="addButton" sort="reorder('hero.buttons')" id="buttons-card">
@foreach ($form['hero']['buttons'] ?? [] as $index => $button)
<x-ui.repeater-item :name="'Button '.($index + 1)" :index="$index" remove="removeItem('hero.buttons', {{ $index }})" wire:key="button-{{ $index }}"><div class="form-grid">
<x-editor.text :path="'hero.buttons.'.$index.'.label'" label="Label" />
<x-editor.text :path="'hero.buttons.'.$index.'.href'" label="Link" />
</div></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
<x-ui.card title="Section headings"><div class="form-grid">
<x-editor.text path="sectionHeads.services.heading" label="Services" />
<x-editor.text path="sectionHeads.process.heading" label="Process" />
<x-editor.text path="sectionHeads.work.heading" label="Selected work" />
<x-editor.text path="sectionHeads.insights.heading" label="Insights" />
</div></x-ui.card>
<x-ui.repeater title="Why Gigastack" :count="count($form['whyPoints'] ?? [])" note="(4 points)" :max="4" add="addWhyPoint" sort="reorder('whyPoints')" id="why"><div class="form-grid">
<x-editor.text path="sectionHeads.why.eyebrow" label="Eyebrow" />
<x-editor.text path="sectionHeads.why.heading" label="Section heading" />
<x-editor.text path="sectionHeads.why.intro" label="Intro" :rows="2" full />
</div>
@foreach ($form['whyPoints'] ?? [] as $index => $point)
<x-ui.repeater-item :name="'Point '.($index + 1)" :index="$index" remove="removeItem('whyPoints', {{ $index }})" wire:key="why-{{ $index }}"><div class="form-grid">
<x-editor.text :path="'whyPoints.'.$index.'.title'" label="Point" />
<x-editor.text :path="'whyPoints.'.$index.'.line'" label="Line" />
</div></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
<x-ui.card title="Featured content">
<x-editor.chips path="featured.caseStudies" label="Featured case studies" note="(up to 2)" :max="2" :options="$this->caseStudyOptions()" />
<x-editor.chips path="featured.insights" label="Featured insights" note="(pick 3)" :max="3" :options="$this->insightOptions()" />
</x-ui.card>
<x-ui.card title="CTA band"><div class="form-grid">
<x-editor.text path="ctaBand.heading" label="Headline" />
<x-editor.text path="ctaBand.highlight" label="Highlighted phrase" />
<x-editor.text path="ctaBand.text" label="Text" full />
</div></x-ui.card>
<x-ui.card title="Contact details"><div class="form-grid">
<x-editor.text path="contactDetails.email" label="Email" />
<x-editor.text path="contactDetails.phone" label="Phone" />
<x-editor.text path="contactDetails.whatsapp" label="WhatsApp number" />
</div></x-ui.card>
<x-slot:side>
<x-editor.image path="hero.image" />
<x-editor.seo-panel />
</x-slot:side>
</x-editor.shell>
</div>
