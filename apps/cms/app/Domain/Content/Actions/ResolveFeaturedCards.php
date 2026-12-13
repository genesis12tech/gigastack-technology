<?php

namespace App\Domain\Content\Actions;

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;

/**
 * The homepage's featured case studies and insights (FR-C03), stored as cards in the homepage payload.
 * A card the homepage already has stays as it is; a newly featured item gets one built from its published
 * payload (the contract: "resolved from the published case study"). Case-study cards show the first two
 * verified results only.
 */
final class ResolveFeaturedCards
{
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
        /** @var array<string, mixed>|null $study */
        $study = CaseStudy::query()->publishedOnly()->where('slug', $slug)->first()?->published;
        if ($study === null) {
            return null;
        }

        /** @var list<array{name: string}> $services */
        $services = $study['services'] ?? [];
        /** @var list<array{value: string, label: string, verified?: bool}> $results */
        $results = $study['results'] ?? [];
        $verified = array_values(array_filter($results, fn (array $result): bool => (bool) ($result['verified'] ?? false)));

        return [
            'slug' => $study['slug'],
            'href' => $study['href'],
            'sampleLabel' => ($study['sample'] ?? false) ? ($study['sampleLabel'] ?? null) : null,
            'eyebrow' => trim($study['industry'].' · '.implode(' + ', array_column($services, 'name')), ' ·'),
            'title' => $study['title'],
            'summary' => $study['context'],
            'image' => $study['featuredImage'],
            'stats' => array_map(fn (array $result): array => ['value' => $result['value'], 'label' => $result['label']], array_slice($verified, 0, 2)),
            'linkLabel' => 'Read the case study',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function insightCard(string $slug): ?array
    {
        /** @var array<string, mixed>|null $insight */
        $insight = Insight::query()->publishedOnly()->where('slug', $slug)->first()?->published;
        if ($insight === null) {
            return null;
        }

        return [
            'slug' => $insight['slug'],
            'href' => $insight['href'],
            'title' => $insight['title'],
            'publishedOn' => $insight['publishedOn'],
            'readTimeMinutes' => $insight['readTimeMinutes'],
            'image' => $insight['featuredImage'],
            'linkLabel' => 'Read article',
        ];
    }
}
