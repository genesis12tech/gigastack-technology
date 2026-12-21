<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Enums\InsightTopic;
use App\Domain\Content\Models\Insight;
use App\Domain\Identity\Enums\Role;
use App\Livewire\Content\ArticleEditor;
use App\Livewire\Content\InsightsList;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * C4 step 4: the Insights list and the article editor (reference/cms insights-list and article-editor),
 * against the seeded live content. Read time = ceil(words / 200), worked out on save (FR-C07).
 */
beforeEach(function () {
    config(['cms.website_url' => 'https://web.test', 'cms.revalidate_secret' => 'shh']);
    Http::fake(['web.test/api/revalidate' => Http::response(['revalidated' => [], 'now' => now()->toIso8601String()])]);
    seedLiveSite();
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::ContentEditor->value)));
});

function seededInsight(string $slug = 'enquiry-form-fixes'): Insight
{
    return Insight::query()->where('slug', $slug)->firstOrFail();
}

function articleEditor(string $slug = 'enquiry-form-fixes'): Testable
{
    return Livewire::test(ArticleEditor::class, ['insight' => seededInsight($slug)]);
}

/**
 * @return list<string> the body's block types, in order
 */
function blockTypes(Insight $insight): array
{
    return array_column($insight->fresh()->draft['blocks'], 'type');
}

describe('insights list', function () {
    it('lists the three articles, newest first, with their topics', function () {
        Livewire::test(InsightsList::class)
            ->assertSee('Articles shown on the website.')
            ->assertSeeInOrder([
                'Why your enquiry form loses leads', 'Article · Web design', 'Published',
                'What a 90+ mobile performance score', 'Article · Development',
                'Writing service pages that answer buyer questions', 'Article · Marketing',
            ])
            ->assertSee('Showing 1–3 of 3')
            ->assertSeeHtml('href="'.route('insights.edit', ['insight' => 'enquiry-form-fixes']).'"');
    });

    it('searches and filters, then clears', function () {
        seededInsight('service-pages')->forceFill(['status' => ContentStatus::Draft])->save();

        Livewire::test(InsightsList::class)
            ->set('search', 'mobile')->assertSee('90+ mobile performance')->assertDontSee('enquiry form')->assertSee('Showing 1–1 of 1')
            ->set('search', '')->set('status', 'draft')->assertSee('Writing service pages')->assertDontSee('90+ mobile performance')
            ->set('search', 'zzz')->assertSee('No articles match these filters.')
            ->call('clear')->assertSee('Showing 1–3 of 3');
    });

    it('shows the draft topic', function () {
        articleEditor()->set('form.topic', 'marketing')->call('save');

        Livewire::test(InsightsList::class)->assertSeeInOrder(['Why your enquiry form loses leads', 'Article · Marketing']);
    });

    it('is closed to Lead Managers', function () {
        $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::LeadManager->value)));

        $this->get('/insights')->assertForbidden();
        $this->get('/insights/enquiry-form-fixes')->assertForbidden();
    });
});

describe('article editor', function () {
    it('opens each article and saves it back unchanged but for the read time', function (string $slug, int $seeded) {
        $insight = seededInsight($slug);
        $before = $insight->draft;
        expect($before['readTimeMinutes'])->toBe($seeded);

        articleEditor($slug)
            ->assertSee($seeded.' min read')
            ->call('save')->assertHasNoErrors()->assertDispatched('toast', message: 'Draft saved')
            ->assertSee('2 min read');

        expect($insight->fresh()->draft)->toEqual([...$before, 'readTimeMinutes' => 2]);
    })->with([['enquiry-form-fixes', 6], ['mobile-performance', 8], ['service-pages', 5]]);

    it('shows the reference fields', function () {
        articleEditor()
            ->assertSet('form.topic', 'web-design')
            ->assertSet('form.relatedServiceSlug', 'web-development')
            ->assertSeeInOrder(['Title', 'Slug', 'Topic', 'Read time', 'Calculated automatically.', 'Related service'])
            ->assertSeeHtml('readonly')
            ->assertSeeInOrder(['Body', 'Paragraph', 'Heading', 'Paragraph', 'Paragraph', 'Heading'])
            ->assertSeeHtml('aria-label="Remove Quote"')
            ->assertSeeHtml('placeholder="Section heading"')
            ->assertSeeHtml('placeholder="Paragraph text"')
            ->assertSeeHtml('id="add-blocks"');
    });

    it('offers every topic and service, with None for no related service', function () {
        $editor = articleEditor();

        expect($editor->instance()->topicOptions())->toBe(['web-design' => 'Web design', 'development' => 'Development', 'marketing' => 'Marketing'])
            ->and($editor->instance()->serviceOptions())->toBe([
                '' => 'None',
                'web-design' => 'Web Design',
                'web-development' => 'Web Development',
                'digital-marketing' => 'Digital Marketing',
                'branding' => 'Branding',
                'mobile-app-development' => 'Mobile App Development',
            ]);
    });

    it('adds a heading, a paragraph and a quote at the end', function () {
        $insight = seededInsight();

        articleEditor()
            ->call('addBlock', 'heading')->set('form.blocks.17.text', 'Next steps')
            ->call('addBlock', 'paragraph')->set('form.blocks.18.text', 'Book a review.')
            ->call('addBlock', 'quote')->set('form.blocks.19.text', 'Small fixes add up.')
            ->call('addBlock', 'video')
            ->call('save')->assertHasNoErrors();

        expect(array_slice($insight->fresh()->draft['blocks'], 17))->toEqual([
            ['type' => 'heading', 'level' => 2, 'text' => 'Next steps'],
            ['type' => 'paragraph', 'text' => 'Book a review.'],
            ['type' => 'quote', 'text' => 'Small fixes add up.', 'attribution' => null],
        ]);
    });

    it('removes a block', function () {
        $insight = seededInsight();

        articleEditor()->call('removeItem', 'blocks', 10)->call('save')->assertHasNoErrors();

        expect(blockTypes($insight))->toHaveCount(16)->not->toContain('quote');
    });

    it('reorders blocks by dragging', function () {
        $insight = seededInsight();
        $first = $insight->draft['blocks'][0];

        articleEditor()->call('reorder', 'blocks', 0, 2)->call('save')->assertHasNoErrors();

        $blocks = $insight->fresh()->draft['blocks'];
        expect(array_slice(array_column($blocks, 'type'), 0, 3))->toBe(['heading', 'paragraph', 'paragraph'])
            ->and($blocks[2])->toEqual($first);
    });

    it('keeps each heading level and quote attribution', function () {
        $insight = seededInsight();
        $blocks = $insight->draft['blocks'];
        $blocks[1]['level'] = 3;
        $blocks[10]['attribution'] = 'A client';
        $insight->forceFill(['draft' => [...$insight->draft, 'blocks' => $blocks]])->save();

        articleEditor()->set('form.blocks.1.text', 'Ask only what you need')->call('save')->assertHasNoErrors();

        $saved = $insight->fresh()->draft['blocks'];
        expect($saved[1])->toEqual(['type' => 'heading', 'level' => 3, 'text' => 'Ask only what you need'])
            ->and($saved[10]['attribution'])->toBe('A client');
    });

    it('changes the topic', function () {
        $insight = seededInsight();

        articleEditor()->set('form.topic', 'development')->call('save')->assertHasNoErrors();

        expect($insight->fresh()->draft['topic'])->toBe('development')
            ->and($insight->fresh()->topic)->toBe(InsightTopic::WebDesign);
    });

    it('builds the related service from the homepage card', function () {
        $insight = seededInsight();

        articleEditor()->set('form.relatedServiceSlug', 'branding')->call('save')->assertHasNoErrors();

        expect($insight->fresh()->draft['relatedService'])->toEqual([
            'slug' => 'branding',
            'name' => 'Branding',
            'summary' => contractFixture('getPage/home.json')['services'][3]['summary'],
            'href' => '/services/branding',
            'linkLabel' => 'Explore service',
        ]);
    });

    it('clears the related service with None', function () {
        $insight = seededInsight();

        articleEditor()->set('form.relatedServiceSlug', '')->call('save')->assertHasNoErrors();

        expect($insight->fresh()->draft['relatedService'])->toBeNull();
    });

    it('refuses a slug another article uses', function () {
        articleEditor()->set('form.slug', 'service-pages')->call('save')
            ->assertHasErrors('form.slug')->assertSee('Another article already uses this slug.');
    });

    it('refuses to publish an empty block or an empty body', function () {
        articleEditor()->call('addBlock', 'paragraph')->call('requestPublish')
            ->assertHasErrors('form.blocks.17.text')
            ->assertSee('Add the text or remove this block.')
            ->assertSeeHtml('href="#f-blocks-17-text"');

        $editor = articleEditor();
        foreach (range(16, 0) as $index) {
            $editor->call('removeItem', 'blocks', $index);
        }
        $editor->call('requestPublish')->assertHasErrors('form.blocks');
    });

    it('publishes the new read time and topic', function () {
        $insight = seededInsight();

        articleEditor()->set('form.topic', 'development')->call('publish')->assertHasNoErrors();

        $fresh = $insight->fresh();
        expect($fresh->published['readTimeMinutes'])->toBe(2)
            ->and($fresh->published['topic'])->toBe('development')
            ->and($fresh->topic)->toBe(InsightTopic::Development);
    });
});

it('names the editor tab after the article', function () {
    $this->get(route('insights.edit', ['insight' => 'enquiry-form-fixes']))
        ->assertOk()->assertSee('<title>Edit Why your enquiry form loses leads — and the five fixes that work · Gigastack Technology CMS</title>', false);
});

describe('SEO panel address', function () {
    it('has its own id, apart from the editable slug, and no hint (reference: seo-slug)', function () {
        $html = articleEditor()->html();

        expect(substr_count($html, 'id="f-slug"'))->toBe(1)
            ->and(substr_count($html, 'for="f-slug"'))->toBe(1)
            ->and($html)->toContain('id="f-slug-address"')
            ->and($html)->toContain('for="f-slug-address"')
            ->and($html)->toContain('value="/insights/enquiry-form-fixes"')
            ->and($html)->not->toContain('Fixed by the website');
    });
});
