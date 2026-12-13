<?php

namespace App\Livewire\Content;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * The About editor (FR-C03). No reference screen exists: it is built from the Homepage editor's pieces, one
 * card per section of the page, labelled after its fields.
 */
#[Layout('components.layouts.admin', ['bare' => true])]
#[Title('Edit About Us · Gigastack Technology CMS')]
class AboutEditor extends FixedPageEditor
{
    protected function key(): string
    {
        return 'about';
    }

    protected function numbered(array $payload): array
    {
        foreach ($payload['process']['steps'] as $index => $step) {
            $payload['process']['steps'][$index]['number'] = sprintf('%02d', $index + 1);
        }

        return $payload;
    }

    protected function fields(): array
    {
        return [
            ...$this->heroFields(),
            ...$this->requiredText([
                'story.heading' => 'Story heading',
                'values.head.heading' => 'Values heading',
                'process.head.heading' => 'Process heading',
                'commitments.head.heading' => 'Commitments heading',
            ]),
            'story.paragraphs.*' => ['label' => 'Paragraph :n', 'rules' => ['required' => ['Add the paragraph text.', 'add text']]],
            ...$this->requiredText(['values.items.*.title' => 'Value :n title', 'process.steps.*.title' => 'Step :n title', 'commitments.items.*.title' => 'Commitment :n title'], 'Add a title.', 'add a title'),
            ...$this->requiredText(['values.items.*.text' => 'Value :n text', 'process.steps.*.text' => 'Step :n text', 'commitments.items.*.text' => 'Commitment :n text'], 'Add the text.', 'add text'),
            ...$this->seoFields(),
        ];
    }

    /**
     * @return view-string
     */
    protected function editorView(): string
    {
        return 'livewire.content.about-editor';
    }
}
