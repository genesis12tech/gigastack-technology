<?php

namespace App\Livewire\Content;

use App\Domain\Content\Models\CaseStudy;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * The Case Studies list (reference/cms case-studies-list, FR-C06): every case study, flagged while it is a
 * sample, searchable by title and filtered by status.
 */
#[Layout('components.layouts.admin')]
#[Title('Case Studies · Gigastack Technology CMS')]
class CaseStudiesList extends ItemsList
{
    public function mount(): void
    {
        $this->authorize('viewAny', CaseStudy::class);
    }

    protected function head(): array
    {
        return [
            'heading' => 'Case Studies',
            'intro' => 'Sample case studies until approved work is supplied.',
            'empty' => 'No case studies match these filters.',
            'add' => ['label' => 'Add new case study', 'href' => route('case-studies.create')],
        ];
    }

    public function allRows(): array
    {
        return array_values(CaseStudy::query()->orderBy('id')->get()->map(fn (CaseStudy $caseStudy): array => $this->row(
            (string) ($caseStudy->draft['title'] ?? $caseStudy->title),
            'Case study'.($caseStudy->is_sample ? ' · Sample' : ''),
            $caseStudy->status,
            $caseStudy->updated_at,
            route('case-studies.edit', ['caseStudy' => $caseStudy->slug]),
        ))->all());
    }
}
