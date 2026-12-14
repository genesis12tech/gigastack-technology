{{-- reference/cms service-editor-{sub-service}: the 27 sub-service screens. Cards follow the page's sections. --}}
@php
    use App\Livewire\Content\ContentEditor;
    $sections = $form['sections'] ?? [];
    $has = fn (string $type): bool => is_array($sections[$type] ?? null);
    $count = fn (string $type, string $list = 'items'): int => count($sections[$type][$list] ?? []);
    $formLayout = ($form['layout'] ?? null) === 'sections-form';
    $icons = $this->iconOptions();
    $new = ! $subService->exists;
    $ph = fn (string $text): ?string => $new ? $text : null;
@endphp
<div>
<x-editor.shell :summary="$summary" :preview="$new ? null : route('content.preview', ['type' => 'sub-service', 'id' => $subService->id])">
<x-ui.card title="Basics"><div class="form-grid">
<x-editor.text path="name" label="Name" required :placeholder="$ph('e.g. Progressive Web Apps')" />
<x-editor.text path="slug" label="Slug" required :placeholder="$ph('progressive-web-apps')" :hint="$ph('Created from the name. Used in /services/<parent>/…')" />
<x-ui.field :for="ContentEditor::fieldId('pillar')" label="Parent service" name="form.pillar" :required="$new" :hint="$new ? 'Sets the breadcrumb, the menu column and the URL' : 'Sets the breadcrumb and the menu column'"><x-ui.select :options="$this->parentOptions()" :value="$form['pillar'] ?? null" wire:model="form.pillar" /></x-ui.field>
<x-ui.field :for="ContentEditor::fieldId('layout')" label="Page layout" name="form.layout" :hint="$new ? 'Same layouts as the live sub-pages' : 'Matches the live page'"><x-ui.select :options="$this->layoutOptions()" :value="$form['layout'] ?? null" wire:model.live="form.layout" /></x-ui.field>
</div></x-ui.card>
<x-ui.card title="Hero"><div class="form-grid">
<x-editor.text path="hero.eyebrow" label="Eyebrow" />
<x-editor.text path="hero.headline" label="Hero headline" :required="$new" :placeholder="$ph('Headline text')" />
<x-editor.text path="hero.highlight" label="Highlighted phrase" :placeholder="$ph('Shown in the gradient')" />
<x-editor.text path="hero.after" label="Text after highlight" placeholder="Optional" />
<x-editor.text path="hero.lead" label="Lead" :rows="4" full :required="$new" :placeholder="$ph('One or two sentences under the headline.')" />
@foreach (array_slice($form['hero']['buttons'] ?? [], 0, 2, true) as $index => $button)
<x-editor.text :path="'hero.buttons.'.$index.'.label'" :label="$index === 0 ? 'Primary button' : 'Secondary button'" />
@endforeach
<x-editor.text path="hero.notes.0" label="Hero note 1" />
<x-editor.text path="hero.notes.1" label="Hero note 2" />
</div></x-ui.card>
@if ($has('capabilities'))
<x-ui.repeater :title="$this->capabilitiesTitle()" :count="$count('capabilities')" :min="3" :max="9" add="addItem('capabilities')" :collapse="3" sort="reorder('sections.capabilities.items')" :id="$formLayout ? 'inc' : 'cap'">
<x-editor.text path="sections.capabilities.heading" label="Section heading" full />
<x-editor.text path="sections.capabilities.intro" label="Intro" :rows="2" full />
@foreach ($sections['capabilities']['items'] as $index => $item)
<x-ui.repeater-item :name="'Item '.($index + 1)" :index="$index" remove="removeItem('sections.capabilities.items', {{ $index }})" wire:key="cap-{{ $index }}"><div class="form-grid">
<x-editor.text :path="'sections.capabilities.items.'.$index.'.title'" label="Title" />
<x-editor.icon-select :path="'sections.capabilities.items.'.$index.'.icon'" :options="$icons" />
<x-editor.text :path="'sections.capabilities.items.'.$index.'.line'" label="Line" full />
</div></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
@endif
@if ($has('capabilities') && is_array($sections['capabilities']['band'] ?? null))
<x-ui.card title="Requirement band"><div class="form-grid">
<x-editor.text path="sections.capabilities.band.heading" label="Heading" />
<x-editor.text path="sections.capabilities.band.button.label" label="Button" />
<x-editor.text path="sections.capabilities.band.text" label="Text" :rows="2" full />
</div></x-ui.card>
@endif
@if ($has('outcomes'))
<x-ui.card title="Business outcomes" note="(4)"><div class="form-grid">
<x-editor.text path="sections.outcomes.eyebrow" label="Eyebrow" />
<x-editor.text path="sections.outcomes.heading" label="Heading" />
<x-editor.text path="sections.outcomes.intro" label="Intro" :rows="2" full />
@foreach (range(0, 3) as $index)
<x-editor.text :path="'sections.outcomes.items.'.$index" :label="'Outcome '.($index + 1)" full />
@endforeach
</div></x-ui.card>
@endif
@if ($has('technology'))
<x-ui.repeater title="Technology" :count="$count('technology')" :min="4" :max="16" add="addItem('technology')" :collapse="4" sort="reorder('sections.technology.items')" hint="Shown as letter tiles — no third-party logos." id="tech">
<x-editor.text path="sections.technology.heading" label="Section heading" full />
<x-editor.text path="sections.technology.intro" label="Intro" :rows="2" full />
@foreach ($sections['technology']['items'] as $index => $item)
<x-ui.repeater-item :name="'Item '.($index + 1)" :index="$index" remove="removeItem('sections.technology.items', {{ $index }})" wire:key="tech-{{ $index }}"><div class="form-grid form-grid-3">
<x-editor.text :path="'sections.technology.items.'.$index.'.code'" label="Code" />
<x-editor.text :path="'sections.technology.items.'.$index.'.name'" label="Name" />
<x-editor.text :path="'sections.technology.items.'.$index.'.role'" label="Role" />
</div></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
@endif
@if ($has('process'))
<x-ui.repeater :title="$formLayout ? 'Our approach' : 'How we work'" :count="$count('process', 'steps')" :note="'('.$count('process', 'steps').' steps)'" :max="6" add="addItem('process')" :collapse="$count('process', 'steps') > 4 ? 3 : null" sort="reorder('sections.process.steps')" id="step">
<x-editor.text path="sections.process.heading" label="Section heading" full />
@if ($formLayout)
<x-editor.text path="sections.process.intro" label="Intro" :rows="2" full />
@endif
@foreach ($sections['process']['steps'] as $index => $step)
<x-ui.repeater-item :name="'Item '.($index + 1)" :index="$index" remove="removeItem('sections.process.steps', {{ $index }})" wire:key="step-{{ $index }}"><div class="form-grid">
<x-editor.text :path="'sections.process.steps.'.$index.'.title'" label="Step" />
<x-editor.text :path="'sections.process.steps.'.$index.'.line'" label="Line" />
</div></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
@endif
@if ($has('features'))
<x-ui.repeater :title="$this->featuresTitle()" :count="$count('features')" :min="4" :max="8" add="addItem('features')" :collapse="3" sort="reorder('sections.features.items')" id="core">
@foreach ($sections['features']['items'] as $index => $item)
<x-ui.repeater-item :name="'Item '.($index + 1)" :index="$index" remove="removeItem('sections.features.items', {{ $index }})" wire:key="core-{{ $index }}"><div class="form-grid">
<x-editor.text :path="'sections.features.items.'.$index.'.title'" label="Title" />
<x-editor.icon-select :path="'sections.features.items.'.$index.'.icon'" :options="$icons" />
<x-editor.text :path="'sections.features.items.'.$index.'.line'" label="Line" full />
</div></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
@endif
@if ($has('standards'))
<x-ui.card title="Standards" note="(4)"><x-slot:actions><p class="small muted">Commitments only — no client or headcount numbers unless they can be verified.</p></x-slot:actions><div class="form-grid">
@foreach (range(0, 3) as $index)
<x-editor.text :path="'sections.standards.items.'.$index.'.figure'" :label="'Figure '.($index + 1)" />
<x-editor.text :path="'sections.standards.items.'.$index.'.label'" :label="'Label '.($index + 1)" />
@endforeach
</div></x-ui.card>
@endif
@if ($has('engagement'))
<x-ui.repeater title="Engagement models" :count="$count('engagement')" :note="'('.$count('engagement').')'" :max="3" add="addItem('engagement')" sort="reorder('sections.engagement.items')" id="eng">
@foreach ($sections['engagement']['items'] as $index => $item)
<x-ui.repeater-item :name="'Item '.($index + 1)" :index="$index" remove="removeItem('sections.engagement.items', {{ $index }})" wire:key="eng-{{ $index }}"><div class="form-grid">
<x-editor.text :path="'sections.engagement.items.'.$index.'.title'" label="Title" />
<x-editor.text :path="'sections.engagement.items.'.$index.'.bestFor'" label="Best for" />
@foreach (range(0, 2) as $point)
<x-editor.text :path="'sections.engagement.items.'.$index.'.points.'.$point" :label="'Point '.($point + 1)" />
@endforeach
</div></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
@endif
@if ($has('offer'))
<x-ui.card title="Offer">
<x-editor.text path="sections.offer.heading" label="Section heading" full />
<x-editor.text path="sections.offer.intro" label="Intro" :rows="3" full />
@if (($sections['offer']['linkedOffer'] ?? null) !== null)
<div class="form-grid"><x-ui.field :for="ContentEditor::fieldId('sections.offer.linkedOffer')" label="Linked offer" name="form.sections.offer.linkedOffer" hint="Card details come from Offers, so every page shows the same terms."><x-ui.select :options="$this->offerOptions()" :value="$sections['offer']['linkedOffer']" wire:model="form.sections.offer.linkedOffer" /></x-ui.field></div>
@else
<div class="form-grid">
<x-editor.text path="sections.offer.card.tag" label="Offer tag" />
<x-editor.text path="sections.offer.card.heading" label="Offer heading" />
<x-editor.text path="sections.offer.card.bestFor" label="Best for" full />
<x-editor.text path="sections.offer.card.timeline" label="Typical timeline" />
<x-editor.text path="sections.offer.card.includes" label="Includes" />
</div>
@endif
<div class="form-grid">
@foreach (range(0, 2) as $index)
<x-editor.text :path="'sections.offer.points.'.$index" :label="'Point '.($index + 1)" full />
@endforeach
</div>
</x-ui.card>
@endif
@if ($has('tools'))
<x-ui.repeater :title="(string) ($sections['tools']['eyebrow'] ?? 'Tools')" :count="$count('tools')" :note="'('.$count('tools').')'" :max="12" add="addItem('tools')" :collapse="4" sort="reorder('sections.tools.items')" hint="Shown as letter tiles — no third-party logos." id="tool">
<x-editor.text path="sections.tools.heading" label="Section heading" full />
<x-editor.text path="sections.tools.intro" label="Intro" :rows="2" full />
@foreach ($sections['tools']['items'] as $index => $item)
<x-ui.repeater-item :name="'Item '.($index + 1)" :index="$index" remove="removeItem('sections.tools.items', {{ $index }})" wire:key="tool-{{ $index }}"><div class="form-grid form-grid-3">
<x-editor.text :path="'sections.tools.items.'.$index.'.code'" label="Code" />
<x-editor.text :path="'sections.tools.items.'.$index.'.name'" label="Name" />
<x-editor.text :path="'sections.tools.items.'.$index.'.role'" label="Role" />
</div></x-ui.repeater-item>
@endforeach
</x-ui.repeater>
@endif
@if (! $formLayout)
<x-ui.card title="Selected work"><div class="form-grid">
<x-ui.field :for="ContentEditor::fieldId('work')" label="Case study" name="form.work" :hint="($form['work'] ?? '') === '' ? 'No matching case study yet — the section is hidden on the live page.' : null"><x-ui.select :options="$this->caseStudyOptions()" :value="$form['work'] ?? ''" wire:model.live="form.work" /></x-ui.field>
</div></x-ui.card>
@endif
@if ($has('faq'))
<x-ui.repeater title="FAQs" :count="$count('faq')" note="" :max="8" add="addItem('faq')" add-label="Add faq" :collapse="2" more="FAQs" sort="reorder('sections.faq.items')" id="faq">
@foreach ($sections['faq']['items'] as $index => $faq)
<x-ui.repeater-item :name="'FAQ '.($index + 1)" :index="$index" remove="removeItem('sections.faq.items', {{ $index }})" wire:key="faq-{{ $index }}">
<x-editor.text :path="'sections.faq.items.'.$index.'.question'" label="Question" placeholder="Question" />
<x-editor.text :path="'sections.faq.items.'.$index.'.answer'" label="Answer" :rows="4" placeholder="Answer" full />
</x-ui.repeater-item>
@endforeach
</x-ui.repeater>
@endif
@if ($has('enquiry'))
<x-ui.card title="Enquiry form"><x-slot:actions><p class="small muted">The site’s own contact form — leads land in the Lead inbox like any other enquiry.</p></x-slot:actions><div class="form-grid">
<x-editor.text path="sections.enquiry.eyebrow" label="Eyebrow" />
<x-editor.text path="sections.enquiry.heading" label="Heading" />
<x-editor.text path="sections.enquiry.intro" label="Text" :rows="2" full />
<x-ui.field :for="ContentEditor::fieldId('sections.enquiry.service')" label="Service pre-selected" name="form.sections.enquiry.service" hint="Leads from this page arrive tagged with it"><x-ui.select :options="$this->enquiryServiceOptions()" :value="$sections['enquiry']['service'] ?? null" wire:model="form.sections.enquiry.service" /></x-ui.field>
</div></x-ui.card>
@endif
@if ($form['showCtaBand'] ?? false)
<x-ui.card title="Closing call to action"><div class="form-grid">
<x-editor.text path="ctaBand.heading" label="Heading" />
<x-editor.text path="ctaBand.highlight" label="Highlighted phrase" />
<x-editor.text path="ctaBand.text" label="Text" :rows="2" full />
<x-editor.text path="ctaBand.buttonLabel" label="Button" :placeholder="$this->defaultCtaButton()" />
</div></x-ui.card>
@endif
<x-slot:side>
<x-editor.image path="featuredImage" />
<x-editor.seo-panel />
</x-slot:side>
</x-editor.shell>
</div>
