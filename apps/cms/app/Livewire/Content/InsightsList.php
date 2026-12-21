<?php

namespace App\Livewire\Content;

use App\Domain\Content\Enums\InsightTopic;
use App\Domain\Content\Models\Insight;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * The Insights list (reference/cms insights-list, FR-C07): every article with its topic, newest first,
 * searchable by title and filtered by status.
 */
#[Layout('components.layouts.admin')]
#[Title('Insights · Gigastack Technology CMS')]
class InsightsList extends ItemsList
{
    public function mount(): void
    {
        $this->authorize('viewAny', Insight::class);
    }

    protected function head(): array
    {
        return [
            'heading' => 'Insights',
            'intro' => 'Articles shown on the website.',
            'empty' => 'No articles match these filters.',
            'add' => ['label' => 'Add new article', 'href' => route('insights.create')],
        ];
    }

    public function allRows(): array
    {
        $insights = Insight::query()->get()
            ->sortByDesc(fn (Insight $insight): string => (string) ($insight->draft['publishedOn'] ?? ''));

        return array_values($insights->map(function (Insight $insight): array {
            $topic = InsightTopic::tryFrom((string) ($insight->draft['topic'] ?? '')) ?? $insight->topic;

            return $this->row(
                (string) ($insight->draft['title'] ?? $insight->title),
                'Article'.($topic instanceof InsightTopic ? ' · '.$topic->label() : ''),
                $insight->status,
                $insight->updated_at,
                route('insights.edit', ['insight' => $insight->slug]),
            );
        })->all());
    }
}
