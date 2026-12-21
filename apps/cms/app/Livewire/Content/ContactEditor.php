<?php

namespace App\Livewire\Content;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * The Contact editor (FR-C03). No reference screen exists: it is built from the Homepage editor's pieces,
 * one card per section of the page (hero, next steps, direct contact, the enquiry form's wording, the
 * thank-you page), labelled after its fields. The three contact channels are fixed; their wording is not.
 */
#[Layout('components.layouts.admin', ['bare' => true])]
#[Title('Edit Contact Us · Gigastack Technology CMS')]
class ContactEditor extends FixedPageEditor
{
    protected function key(): string
    {
        return 'contact';
    }

    protected function fields(): array
    {
        return [
            ...$this->heroFields(),
            ...$this->requiredText([
                'nextSteps.heading' => 'Next steps heading',
                'directContact.heading' => 'Direct contact heading',
                'form.heading' => 'Enquiry form heading',
                'thankYou.heading' => 'Thank-you heading',
                'thankYou.nextSteps.heading' => 'Thank-you next steps heading',
            ]),
            ...$this->requiredText([
                'nextSteps.steps.*.title' => 'Step :n title',
                'thankYou.nextSteps.steps.*.title' => 'Thank-you step :n title',
                'directContact.channels.*.label' => 'Channel :n label',
                'form.submitLabel' => 'Submit button label',
                'thankYou.button.label' => 'Thank-you button label',
                'thankYou.link.label' => 'Thank-you link label',
            ], 'Add a label.', 'add a label'),
            ...$this->requiredText(['thankYou.button.href' => 'Thank-you button link', 'thankYou.link.href' => 'Thank-you link'], 'Add a link.', 'add a link'),
            ...$this->seoFields(),
        ];
    }

    /**
     * @return view-string
     */
    protected function editorView(): string
    {
        return 'livewire.content.contact-editor';
    }
}
