<?php

namespace App\Domain\Content\Actions;

use App\Domain\Content\Enums\InsightTopic;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;

/**
 * The list responses and the cards on them (FR-A01): the services, case studies and insights the API
 * serves, built from the published payloads. A list is null while its hub page is not published.
 *
 * The same card rules feed the homepage's featured cards (ResolveFeaturedCards).
 */
final class BuildContentLists
{
    /**
     * @return array{items: list<array<string, mixed>>, hub: array<string, mixed>}|null
     */
    public function services(): ?array
    {
        $hub = $this->hub('services-hub');
        if ($hub === null) {
            return null;
        }

        /** @var list<array{href?: string, summary?: string}> $homeCards */
        $homeCards = Page::query()->publishedOnly()->where('key', 'home')->first()?->published['services'] ?? [];
        $summaries = [];
        foreach ($homeCards as $card) {
            if (isset($card['href'], $card['summary'])) {
                $summaries[$card['href']] ??= $card['summary'];
            }
        }

        $subs = SubService::query()->publishedOnly()->orderBy('position')->orderBy('id')->get()->groupBy('service_id');

        $items = [];
        foreach (Service::query()->publishedOnly()->orderBy('position')->orderBy('id')->get() as $service) {
            /** @var array<string, mixed> $payload */
            $payload = $service->published;
            $href = (string) $payload['href'];

            $items[] = [
                'name' => $payload['name'],
                'slug' => $payload['slug'],
                'href' => $href,
                'summary' => $summaries[$href] ?? $payload['lead'],
                'subServices' => $subs->get($service->id, collect())
                    ->map(fn (SubService $sub): array => [
                        'name' => $sub->published['name'] ?? '',
                        'slug' => $sub->published['slug'] ?? '',
                        'href' => $sub->published['href'] ?? '',
                    ])->values()->all(),
            ];
        }

        return ['items' => $items, 'hub' => $hub];
    }

    /**
     * @return array{items: list<array<string, mixed>>, filters: array{industries: list<string>, services: list<string>}, hub: array<string, mixed>}|null
     */
    public function caseStudies(): ?array
    {
        $hub = $this->hub('case-studies-hub');
        if ($hub === null) {
            return null;
        }

        $items = [];
        $industries = [];
        $used = [];
        foreach (CaseStudy::query()->publishedOnly()->orderBy('id')->get() as $study) {
            /** @var array<string, mixed> $payload */
            $payload = $study->published;
            /** @var list<array{slug: string}> $services */
            $services = $payload['services'] ?? [];
            $slugs = array_column($services, 'slug');
            $card = $this->caseStudyCard($study);

            $items[] = [
                'slug' => $card['slug'],
                'href' => $card['href'],
                'sample' => (bool) ($payload['sample'] ?? false),
                'sampleLabel' => ($payload['sample'] ?? false) ? 'Sample case study' : null,
                'eyebrow' => $card['eyebrow'],
                'industry' => $payload['industry'],
                'services' => $slugs,
                'title' => $card['title'],
                'summary' => $card['summary'],
                'image' => $card['image'],
                'stats' => $card['stats'],
                'linkLabel' => $card['linkLabel'],
            ];
            $industries[(string) $payload['industry']] = true;
            foreach ($slugs as $slug) {
                $used[$slug] = true;
            }
        }

        // Services in menu order, then any slug the services table does not know.
        $menu = Service::query()->orderBy('position')->orderBy('id')->pluck('slug')->all();
        $ordered = [...array_filter($menu, fn (string $slug): bool => isset($used[$slug])), ...array_diff(array_keys($used), $menu)];

        return [
            'items' => $items,
            'filters' => ['industries' => array_map('strval', array_keys($industries)), 'services' => array_values(array_map('strval', $ordered))],
            'hub' => $hub,
        ];
    }

    /**
     * @return array{items: list<array<string, mixed>>, topics: list<string>, hub: array<string, mixed>}|null
     */
    public function insights(): ?array
    {
        $hub = $this->hub('insights-hub');
        if ($hub === null) {
            return null;
        }

        $insights = Insight::query()->publishedOnly()->orderBy('id')->get()
            ->sortByDesc(fn (Insight $insight): string => (string) ($insight->published['publishedOn'] ?? ''))
            ->values();

        $items = [];
        foreach ($insights as $insight) {
            $card = $this->insightCard($insight);
            $items[] = [
                'slug' => $card['slug'],
                'href' => $card['href'],
                'topic' => $insight->published['topic'] ?? '',
                'title' => $card['title'],
                'publishedOn' => $card['publishedOn'],
                'readTimeMinutes' => $card['readTimeMinutes'],
                'image' => $card['image'],
                'linkLabel' => $card['linkLabel'],
            ];
        }

        $present = $insights->map(fn (Insight $insight): string => (string) ($insight->published['topic'] ?? ''))->unique()->all();
        $topics = array_values(array_map(
            fn (InsightTopic $topic): string => $topic->value,
            array_filter(InsightTopic::cases(), fn (InsightTopic $topic): bool => in_array($topic->value, $present, true)),
        ));

        return ['items' => $items, 'topics' => $topics, 'hub' => $hub];
    }

    /**
     * A case study's card (CaseStudyCard): the first two verified results as stats; the stored card, when
     * there is one, overrides the eyebrow (the approved short service names), summary and image. The label is the payload's own.
     *
     * @return array<string, mixed>
     */
    public function caseStudyCard(CaseStudy $study): array
    {
        /** @var array<string, mixed> $payload */
        $payload = $study->published ?? [];
        /** @var list<array{name: string}> $services */
        $services = $payload['services'] ?? [];
        /** @var list<array{value: string, label: string, verified?: bool}> $results */
        $results = $payload['results'] ?? [];
        $verified = array_values(array_filter($results, fn (array $result): bool => (bool) ($result['verified'] ?? false)));

        return [
            'slug' => $payload['slug'],
            'href' => $payload['href'],
            'sampleLabel' => ($payload['sample'] ?? false) ? ($payload['sampleLabel'] ?? null) : null,
            'eyebrow' => $study->card['eyebrow'] ?? trim($payload['industry'].' · '.implode(' + ', array_column($services, 'name')), ' ·'),
            'title' => $payload['title'],
            'summary' => $study->card['summary'] ?? $payload['context'],
            'image' => $study->card['image'] ?? $payload['featuredImage'],
            'stats' => array_map(fn (array $result): array => ['value' => $result['value'], 'label' => $result['label']], array_slice($verified, 0, 2)),
            'linkLabel' => 'Read the case study',
        ];
    }

    /**
     * An insight's card (InsightCard); the stored card's image overrides the featured image.
     *
     * @return array<string, mixed>
     */
    public function insightCard(Insight $insight): array
    {
        /** @var array<string, mixed> $payload */
        $payload = $insight->published ?? [];

        return [
            'slug' => $payload['slug'],
            'href' => $payload['href'],
            'title' => $payload['title'],
            'publishedOn' => $payload['publishedOn'],
            'readTimeMinutes' => $payload['readTimeMinutes'],
            'image' => $insight->card['image'] ?? $payload['featuredImage'],
            'linkLabel' => 'Read article',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function hub(string $key): ?array
    {
        /** @var array<string, mixed>|null $hub */
        $hub = Page::query()->publishedOnly()->where('key', $key)->first()?->published;

        return $hub;
    }
}
