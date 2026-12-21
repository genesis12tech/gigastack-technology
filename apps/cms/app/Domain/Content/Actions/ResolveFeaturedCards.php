<?php

namespace App\Domain\Content\Actions;

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;

/**
 * The homepage's featured case studies and insights (FR-C03), stored as cards in the homepage payload.
 * A card the homepage already has stays as it is; a newly featured item gets one built from its published
 * payload (the contract: "resolved from the published case study"), by the same rules as the API's list
 * cards (BuildContentLists).
 */
final class ResolveFeaturedCards
{
    public function __construct(private readonly BuildContentLists $lists) {}

    /**
     * @param  list<string>  $slugs
     * @param  list<array<string, mixed>>  $current
     * @return list<array<string, mixed>>
     */
    public function caseStudies(array $slugs, array $current): array
    {
        return $this->resolve($slugs, $current, fn (string $slug): ?array => $this->caseStudyCard($slug));
    }

    /**
     * @param  list<string>  $slugs
     * @param  list<array<string, mixed>>  $current
     * @return list<array<string, mixed>>
     */
    public function insights(array $slugs, array $current): array
    {
        return $this->resolve($slugs, $current, fn (string $slug): ?array => $this->insightCard($slug));
    }

    /**
     * @param  list<string>  $slugs
     * @param  list<array<string, mixed>>  $current
     * @param  callable(string): (array<string, mixed>|null)  $build
     * @return list<array<string, mixed>>
     */
    private function resolve(array $slugs, array $current, callable $build): array
    {
        $kept = [];
        foreach ($current as $card) {
            $kept[(string) ($card['slug'] ?? '')] = $card;
        }

        $cards = [];
        foreach ($slugs as $slug) {
            $card = $kept[$slug] ?? $build($slug);
            if ($card !== null) {
                $cards[] = $card;
            }
        }

        return $cards;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function caseStudyCard(string $slug): ?array
    {
        $study = CaseStudy::query()->publishedOnly()->where('slug', $slug)->first();

        return $study === null ? null : $this->lists->caseStudyCard($study);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function insightCard(string $slug): ?array
    {
        $insight = Insight::query()->publishedOnly()->where('slug', $slug)->first();

        return $insight === null ? null : $this->lists->insightCard($insight);
    }
}
