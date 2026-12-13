<?php

namespace App\Livewire\Content;

use App\Domain\Content\Models\LegalPage;
use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;

/**
 * The legal editor (reference/cms legal-editor-privacy, FR-C04): title, effective date and numbered
 * sections. Legal text comes from Gigastack Technology Pvt Ltd, so the page cannot be published until it has
 * an effective date and every section has its approved text. Its address is fixed by the website.
 */
#[Layout('components.layouts.admin', ['bare' => true])]
class LegalEditor extends ContentEditor
{
    public LegalPage $legal;

    public function mount(LegalPage $legal): void
    {
        $this->legal = $legal;
        $this->authorize('update', $legal);
        $this->loadForm();
    }

    public function item(): Model&Publishable
    {
        return $this->legal;
    }

    public function noun(): string
    {
        return 'page';
    }

    public function heading(): string
    {
        return (string) $this->legal->title;
    }

    public function back(): array
    {
        return ['label' => 'Pages', 'href' => route('pages.index')];
    }

    public function addSection(): void
    {
        $this->appendItem('sections', ['number' => 0, 'heading' => '', 'body' => '']);
    }

    protected function toForm(array $payload): array
    {
        return $payload;
    }

    protected function toPayload(array $draft): array
    {
        /** @var array<string, mixed> $payload */
        $payload = $this->mergePayload($draft, $this->form);
        $payload['slug'] = $draft['slug'];
        foreach ($payload['sections'] as $index => $section) {
            $payload['sections'][$index]['number'] = $index + 1;
        }

        return $payload;
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => 'Title', 'rules' => ['required' => ['Add a title.', 'add a title']]],
            'effectiveDate' => ['label' => 'Effective date', 'rules' => ['nullable' => ['', ''], 'date_format:Y-m-d' => ['Enter the date as day, month and year.', 'check the date']]],
            'sections.*.heading' => ['label' => 'Section :n heading', 'rules' => ['required' => ['Add a heading.', 'add a heading']]],
            ...$this->seoFields(),
        ];
    }

    /**
     * Legal text stays Draft until it is approved and dated.
     */
    protected function publishFields(): array
    {
        return [
            'effectiveDate' => ['label' => 'Effective date', 'rules' => ['required' => ['Add the effective date before publishing.', 'add the date']]],
            'sections' => ['label' => 'Numbered sections', 'rules' => ['required' => ['Add at least one section.', 'add a section']]],
            'sections.*.body' => ['label' => 'Section :n text', 'rules' => ['required' => ['Add the approved text before publishing.', 'add the approved text']]],
        ];
    }

    /**
     * @return view-string
     */
    protected function editorView(): string
    {
        return 'livewire.content.legal-editor';
    }

    protected function pageTitle(): string
    {
        return 'Edit '.$this->legal->title.' · Gigastack Technology CMS';
    }
}
