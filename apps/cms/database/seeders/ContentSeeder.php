<?php

namespace Database\Seeders;

use App\Domain\Content\Enums\InsightTopic;
use App\Domain\Content\Enums\SubServiceLayout;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Publishing\Actions\PublishContent;
use App\Domain\Publishing\Publishable;
use App\Models\User;
use Database\Seeders\Concerns\ReadsFixtures;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * The live website content from packages/contracts/fixtures, published by the seeded Administrator.
 * Case studies stay flagged as samples; legal pages stay Draft until approved text and an effective
 * date. Items that already exist (by key or slug) are never overwritten.
 */
class ContentSeeder extends Seeder
{
    use ReadsFixtures;

    private const array PAGES = ['home', 'about', 'contact'];

    /** Hub page key => list fixture whose `hub` holds its copy. */
    private const array HUBS = [
        'services-hub' => 'listServices/default.json',
        'case-studies-hub' => 'listCaseStudies/default.json',
        'insights-hub' => 'listInsights/default.json',
    ];

    private const array LEGAL = ['privacy-policy', 'terms'];

    public function __construct(private readonly PublishContent $publish) {}

    public function run(): void
    {
        $publisher = User::where('email', UserSeeder::ADMINISTRATOR)->firstOrFail();

        foreach (self::PAGES as $key) {
            $this->seed(Page::firstOrNew(['key' => $key]), [], $this->fixture("getPage/{$key}.json"), $publisher);
        }
        foreach (self::HUBS as $key => $list) {
            /** @var array<string, mixed> $hub */
            $hub = $this->fixture($list)['hub'];
            $this->seed(Page::firstOrNew(['key' => $key]), [], $hub, $publisher);
        }

        foreach (self::LEGAL as $slug) {
            $payload = $this->fixture("getLegalPage/{$slug}.json");
            $this->seed(LegalPage::firstOrNew(['slug' => $slug]), ['title' => $payload['title']], $payload, null);
        }

        /** @var list<array{slug: string}> $services */
        $services = $this->fixture('listServices/default.json')['items'];
        foreach ($services as $position => $item) {
            $payload = $this->fixture("getService/{$item['slug']}.json");
            $service = Service::firstOrNew(['slug' => $item['slug']]);
            $this->seed($service, ['title' => $payload['name'], 'position' => $position + 1], $payload, $publisher);

            /** @var list<array{slug: string}> $subServices */
            $subServices = $payload['subServices'];
            foreach ($subServices as $subPosition => $sub) {
                $subPayload = $this->fixture("getSubService/{$sub['slug']}.json");
                $this->seed(SubService::firstOrNew(['service_id' => $service->getKey(), 'slug' => $sub['slug']]), [
                    'title' => $subPayload['name'],
                    'layout' => SubServiceLayout::from((string) $subPayload['layout']),
                    'position' => $subPosition + 1,
                ], $subPayload, $publisher);
            }
        }

        // The list's own eyebrow, summary and image exist in no detail payload, so they are stored as the card.
        foreach ($this->listItems('listCaseStudies/default.json') as $item) {
            $slug = (string) $item['slug'];
            $payload = $this->fixture("getCaseStudy/{$slug}.json");
            $this->seed(CaseStudy::firstOrNew(['slug' => $slug]), [
                'title' => $payload['title'],
                'is_sample' => (bool) $payload['sample'],
                'card' => ['eyebrow' => $item['eyebrow'], 'summary' => $item['summary'], 'image' => $item['image']],
            ], $payload, $publisher);
        }

        foreach ($this->listItems('listInsights/default.json') as $item) {
            $slug = (string) $item['slug'];
            $payload = $this->fixture("getInsight/{$slug}.json");
            $this->seed(Insight::firstOrNew(['slug' => $slug]), [
                'title' => $payload['title'],
                'topic' => InsightTopic::from((string) $payload['topic']),
                'card' => ['image' => $item['image']],
            ], $payload, $publisher);
        }
    }

    /**
     * The items a list fixture holds, in its order.
     *
     * @return list<array<string, mixed>>
     */
    private function listItems(string $list): array
    {
        /** @var list<array<string, mixed>> $items */
        $items = $this->fixture($list)['items'];

        return $items;
    }

    /**
     * Save a new item with the payload as its draft, then publish it when a publisher is given.
     *
     * @param  array<string, mixed>  $columns
     * @param  array<string, mixed>  $payload
     */
    private function seed(Model&Publishable $item, array $columns, array $payload, ?User $publisher): void
    {
        if ($item->exists) {
            return;
        }

        $item->forceFill([...$columns, 'draft' => $payload])->save();

        if ($publisher !== null) {
            $this->publish->handle($item, $publisher);
        }
    }
}
