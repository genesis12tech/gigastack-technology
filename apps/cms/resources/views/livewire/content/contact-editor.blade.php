{{-- The Contact editor: the Homepage editor's pieces, one card per section of the page. --}}
@php($channels = ['email' => 'Email', 'phone' => 'Phone', 'whatsapp' => 'WhatsApp'])
<div>
<x-editor.shell :summary="$summary" :preview="route('content.preview', ['type' => 'page', 'id' => $page->id])">
<x-ui.card title="Hero"><div class="form-grid">
<x-editor.text path="hero.eyebrow" label="Hero eyebrow" full />
<x-editor.text path="hero.headline" label="Hero headline" required />
<x-editor.text path="hero.highlight" label="Highlighted phrase" hint="Shown in the gradient." />
<x-editor.text path="hero.lead" label="Hero text" :rows="4" full />
</div></x-ui.card>
<x-ui.card title="Next steps"><x-editor.text path="nextSteps.heading" label="Heading" required /></x-ui.card>
<x-editor.steps path="nextSteps.steps" title="Next steps list" :items="$form['nextSteps']['steps'] ?? []" />
<x-ui.card title="Direct contact">
<x-editor.text path="directContact.heading" label="Heading" required />
@foreach ($form['directContact']['channels'] ?? [] as $index => $channel)
<div class="repeat-item" wire:key="channel-{{ $index }}"><div class="repeat-head"><span class="repeat-name">{{ $channels[$channel['kind']] ?? $channel['kind'] }}</span></div><div class="form-grid">
<x-editor.text :path="'directContact.channels.'.$index.'.label'" label="Label" required />
<x-editor.text :path="'directContact.channels.'.$index.'.text'" label="Text" />
</div></div>
@endforeach
</x-ui.card>
<x-ui.card title="Enquiry form"><div class="form-grid">
<x-editor.text path="form.heading" label="Heading" required />
<x-editor.text path="form.submitLabel" label="Submit button label" required />
<x-editor.text path="form.intro" label="Intro" full />
<x-editor.text path="form.privacyNotice" label="Privacy notice" :rows="3" full />
<x-editor.text path="form.privacyLinkLabel" label="Privacy link label" />
<x-editor.text path="form.spamCheckLabel" label="Spam check label" />
<x-editor.text path="form.keepOpenText" label="Keep-open text" full />
</div></x-ui.card>
<x-ui.card title="Thank-you page"><div class="form-grid">
<x-editor.text path="thankYou.heading" label="Heading" required full />
<x-editor.text path="thankYou.thanks" label="Thanks" full />
<x-editor.text path="thankYou.thanksNamed" label="Thanks with name" hint="{name} is replaced by the sender’s name." full />
<x-editor.text path="thankYou.referenceTemplate" label="Reference line" hint="{reference} is replaced by the enquiry reference." full />
<x-editor.text path="thankYou.nextSteps.heading" label="Next steps heading" required full />
<x-editor.text path="thankYou.button.label" label="Button label" required />
<x-editor.text path="thankYou.button.href" label="Button link" required />
<x-editor.text path="thankYou.link.label" label="Link label" required />
<x-editor.text path="thankYou.link.href" label="Link" required />
</div></x-ui.card>
<x-editor.steps path="thankYou.nextSteps.steps" title="Thank-you next steps" :items="$form['thankYou']['nextSteps']['steps'] ?? []" />
<x-ui.card title="CTA band"><div class="form-grid">
<x-editor.text path="ctaBand.heading" label="Headline" />
<x-editor.text path="ctaBand.highlight" label="Highlighted phrase" />
<x-editor.text path="ctaBand.text" label="Text" full />
</div></x-ui.card>
<x-slot:side>
<x-editor.seo-panel />
</x-slot:side>
</x-editor.shell>
</div>
