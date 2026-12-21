<?php

namespace App\Livewire\Content;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * The About editor (FR-C03, FR-C18). No reference screen exists: it is built from the Homepage editor's pieces,
 * one card per section of the page, labelled after its fields.
 *
 * The founder note is optional and all or nothing: with every field blank it is saved as null and the website
 * shows no note; once any field is filled, the quote, name, role and photo (with alt text) are all needed.
 */
#[Layout('components.layouts.admin', ['bare' => true])]
#[Title('Edit About Us · Gigastack Technology CMS')]
class AboutEditor extends FixedPageEditor
{
    private const array BLANK_NOTE = ['quote' => '', 'name' => '', 'role' => '', 'photo' => null];

    private const string NOTE_FIELDS = 'form.founderNote.quote,form.founderNote.name,form.founderNote.role,form.founderNote.photo.url';

    protected function key(): string
    {
        return 'about';
    }

    /**
     * Whether any founder note field holds something, for the Remove button.
     */
    public function hasFounderNote(): bool
    {
        return $this->noteIsSet($this->value('founderNote'));
    }

    /**
     * Empty every founder note field; the next save stores no note.
     */
    public function removeFounderNote(): void
    {
        $this->form['founderNote'] = self::BLANK_NOTE;
        $this->resetErrorBag();
    }

    protected function toForm(array $payload): array
    {
        $form = parent::toForm($payload);
        $form['founderNote'] ??= self::BLANK_NOTE;

        return $form;
    }

    protected function numbered(array $payload): array
    {
        foreach ($payload['process']['steps'] as $index => $step) {
            $payload['process']['steps'][$index]['number'] = sprintf('%02d', $index + 1);
        }

        if (! $this->noteIsSet($payload['founderNote'] ?? null)) {
            $payload['founderNote'] = null;
        }

        return $payload;
    }

    protected function mediaPath(string $path): bool
    {
        return $path === 'founderNote.photo' || parent::mediaPath($path);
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
                'team.head.heading' => 'Team heading',
                'audience.head.heading' => 'Who we work with heading',
                'fitCheck.goodFit.heading' => 'Great fit heading',
                'fitCheck.poorFit.heading' => 'Not the right fit heading',
            ]),
            'story.paragraphs.*' => ['label' => 'Paragraph :n', 'rules' => ['required' => ['Add the paragraph text.', 'add text']]],
            ...$this->requiredText([
                'values.items.*.title' => 'Value :n title',
                'process.steps.*.title' => 'Step :n title',
                'commitments.items.*.title' => 'Commitment :n title',
                'team.items.*.title' => 'Discipline :n title',
                'audience.items.*.title' => 'Audience :n title',
            ], 'Add a title.', 'add a title'),
            ...$this->requiredText([
                'values.items.*.text' => 'Value :n text',
                'process.steps.*.text' => 'Step :n text',
                'commitments.items.*.text' => 'Commitment :n text',
                'team.items.*.text' => 'Discipline :n text',
                'audience.items.*.text' => 'Audience :n text',
            ], 'Add the text.', 'add text'),
            ...$this->requiredText([
                'fitCheck.goodFit.items.*' => 'Great fit point :n',
                'fitCheck.poorFit.items.*' => 'Not the right fit point :n',
            ], 'Add the point.', 'add text'),
            ...$this->founderNoteFields(),
            ...$this->seoFields(),
        ];
    }

    /**
     * Each founder note field is needed as soon as another one is filled.
     *
     * @return array<string, array{label: string, rules: array<string, array{0: string, 1: string}>}>
     */
    private function founderNoteFields(): array
    {
        $needed = fn (string $path, string $label, string $message, string $phrase): array => [
            'label' => $label,
            'rules' => ['required_with:'.implode(',', array_diff(explode(',', self::NOTE_FIELDS), ['form.'.$path])) => [$message, $phrase]],
        ];

        return [
            'founderNote.quote' => $needed('founderNote.quote', 'Founder quote', 'Add the founder’s quote, or remove the founder note.', 'add the quote'),
            'founderNote.name' => $needed('founderNote.name', 'Founder name', 'Add the founder’s name.', 'add the name'),
            'founderNote.role' => $needed('founderNote.role', 'Founder role', 'Add the founder’s role.', 'add the role'),
            'founderNote.photo.url' => $needed('founderNote.photo.url', 'Founder photo', 'Choose the founder’s photo.', 'choose a photo'),
            'founderNote.photo.alt' => ['label' => 'Founder photo alt text', 'rules' => ['required_with:form.founderNote.photo.url' => ['Describe the image for people who can’t see it.', 'add alt text']]],
        ];
    }

    private function noteIsSet(mixed $note): bool
    {
        if (! is_array($note)) {
            return false;
        }
        foreach (['quote', 'name', 'role'] as $key) {
            if ($this->blankToNull($note[$key] ?? null) !== null) {
                return true;
            }
        }

        return is_array($note['photo'] ?? null) && ($note['photo']['url'] ?? null);
    }

    /**
     * @return view-string
     */
    protected function editorView(): string
    {
        return 'livewire.content.about-editor';
    }
}
