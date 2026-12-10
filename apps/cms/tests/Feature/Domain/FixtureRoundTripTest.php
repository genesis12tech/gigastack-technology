<?php

use App\Domain\Content\Data\InsightData;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * C1 step 5: every content fixture goes Data -> DB -> Data unchanged: stored as the draft, published,
 * read back from the draft, published and revision columns.
 */
dataset('round-trip fixtures', contentFixtures());

/**
 * A new, unsaved model of the kind that stores this fixture.
 *
 * @param  array<string, mixed>  $payload
 */
function modelFor(string $path, array $payload): Model&Publishable
{
    return match (strtok($path, '/')) {
        'getPage' => new Page(['key' => $payload['key']]),
        'listServices' => new Page(['key' => 'services-hub']),
        'listCaseStudies' => new Page(['key' => 'case-studies-hub']),
        'listInsights' => new Page(['key' => 'insights-hub']),
        'getLegalPage' => new LegalPage(['slug' => $payload['slug'], 'title' => $payload['title']]),
        'getService' => new Service(['slug' => $payload['slug'], 'title' => $payload['name'], 'position' => 1]),
        'getSubService' => new SubService([
            'service_id' => Service::factory()->create(['slug' => $payload['pillar']])->getKey(),
            'slug' => $payload['slug'],
            'title' => $payload['name'],
            'layout' => SubServiceLayout::from($payload['layout']),
            'position' => 1,
        ]),
        'getCaseStudy' => new CaseStudy(['slug' => $payload['slug'], 'title' => $payload['title'], 'is_sample' => $payload['sample']]),
        'getInsight' => new Insight(['slug' => $payload['slug'], 'title' => $payload['title'], 'topic' => InsightTopic::from($payload['topic'])]),
    };
}

it('stores :dataset and reads it back unchanged', function (string $class, string $path, ?string $key) {
    $payload = contentPayload($path, $key);
    $model = modelFor($path, $payload);

    $model->fillDraft($class::from($payload))->save();
    if ($path !== 'getLegalPage/privacy-policy.json' && $path !== 'getLegalPage/terms.json') {
        app(PublishContent::class)->handle($model, User::factory()->create());
    }

    $stored = $model::query()->findOrFail($model->getKey());

    expect($stored->draftData())->toBeInstanceOf($class)
        ->and($stored->draftData()->toArray())->toEqual($payload);

    if ($stored->published !== null) {
        expect($stored->publishedData()->toArray())->toEqual($payload)
            ->and($stored->revisions()->sole()->payload)->toEqual($payload);
    }
})->with('round-trip fixtures');

it('keeps non-ASCII text byte for byte in the JSON columns', function () {
    $text = 'Results 2.1× — “verified” · ₹49,999 · café · 🚀';
    $payload = contractFixture('getInsight/mobile-performance.json');
    $payload['title'] = $text;
    $insight = modelFor('getInsight/mobile-performance.json', $payload);

    $insight->fillDraft(InsightData::from($payload))->save();

    $raw = DB::table('insights')->where('id', $insight->getKey())->value('draft');

    expect(json_decode((string) $raw, true)['title'])->toBe($text)
        ->and(Insight::query()->findOrFail($insight->getKey())->draftData()->title)->toBe($text);
});
