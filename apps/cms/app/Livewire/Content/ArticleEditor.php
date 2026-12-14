<?php

namespace App\Livewire\Content;

use App\Domain\Content\Enums\InsightTopic;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\NewContentTemplate;
use App\Domain\Content\ReadTime;
use App\Domain\Publishing\Actions\PublishContent;
use App\Domain\Publishing\Actions\SaveDraft;
use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;

/**
 * The article editor (reference/cms article-editor, FR-C07): Basics with the topic, the read time and the
 * related service, then the body as Heading, Paragraph and Quote blocks that can be added, removed and
 * dragged into order, then the featured image and SEO.
 *
 * The read time is ceil(words / 200) of the body, worked out on every save (docs/contract-gaps.md). The
 * related service is chosen by name; its card (summary and link label) comes from the homepage's card for
 * that service, so the article shows what the homepage shows.
 */
#[Layout('components.layouts.admin', ['bare' => true])]
class ArticleEditor extends ContentEditor
{
    /**
     * The blank block each add button appends; new headings are section headings (h2).
     */
    public const array BLOCKS = [
        'heading' => ['type' => 'heading', 'level' => 2, 'text' => ''],
        'paragraph' => ['type' => 'paragraph', 'text' => ''],
        'quote' => ['type' => 'quote', 'text' => '', 'attribution' => null],
    ];

    public Insight $insight;

    public function mount(?Insight $insight = null): void
    {
        $this->insight = $insight ?? new Insight;
        $this->insight->exists ? $this->authorize('update', $this->insight) : $this->authorize('create', Insight::class);
        $this->loadForm();
    }

    public function item(): Model&Publishable
    {
        return $this->insight;
    }

    public function noun(): string
    {
        return 'article';
    }

    public function heading(): string
    {
        return (string) ($this->insight->draft['title'] ?? $this->insight->title);
    }

    public function editUrl(): string
    {
        return route('insights.edit', ['insight' => $this->insight->slug]);
    }

    protected function blankDraft(): array
    {
        return NewContentTemplate::for(Insight::class);
    }

    public function back(): array
    {
        return ['label' => 'Insights', 'href' => route('insights.index')];
    }

    /**
     * Publishing a new slug moves the editor's own address too.
     */
    public function publish(SaveDraft $save, PublishContent $publish): void
    {
        $existed = $this->insight->exists;
        $slug = $this->insight->slug;
        parent::publish($save, $publish);

        if ($existed && $this->insight->slug !== $slug) {
            $this->redirectRoute('insights.edit', ['insight' => $this->insight->slug]);
        }
    }

    public function addBlock(string $type): void
    {
        if (array_key_exists($type, self::BLOCKS)) {
            $this->appendItem('blocks', self::BLOCKS[$type]);
        }
    }

    /**
     * The read time the website shows: the saved draft's, so it changes when the article is saved.
     */
    public function readTime(): string
    {
        return $this->insight->exists ? (int) ($this->insight->draft['readTimeMinutes'] ?? 0).' min read' : '';
    }

    /**
     * @return array<string, string>
     */
    public function topicOptions(): array
    {
        return $this->insight->exists ? InsightTopic::options() : ['' => 'Choose a topic', ...InsightTopic::options()];
    }

    /**
     * @return array<string, string> slug => name, with None first
     */
    public function serviceOptions(): array
    {
        $options = ['' => 'None'];
        foreach (Service::query()->orderBy('position')->get() as $service) {
            $options[(string) $service->slug] = (string) ($service->draft['name'] ?? $service->title);
        }

        return $options;
    }

    protected function toForm(array $payload): array
    {
        $related = $payload['relatedService'] ?? null;
        $payload['relatedServiceSlug'] = is_array($related) ? (string) ($related['slug'] ?? '') : '';
        unset($payload['relatedService'], $payload['readTimeMinutes']);

        return $payload;
    }

    protected function toPayload(array $draft): array
    {
        $form = $this->form;
        $slug = (string) ($form['relatedServiceSlug'] ?? '');
        unset($form['relatedServiceSlug']);
        $form['blocks'] = array_values($form['blocks'] ?? []);

        /** @var array<string, mixed> $payload */
        $payload = $this->mergePayload($draft, $form);
        $payload['blocks'] = $form['blocks'];
        $payload['readTimeMinutes'] = ReadTime::minutes($form['blocks']);
        $payload['relatedService'] = $this->relatedService($slug, $draft['relatedService'] ?? null);
        $payload['href'] = '/insights/'.$payload['slug'];
        $payload['name'] ??= $payload['title'];

        return $payload;
    }

    /**
     * The chosen service's card: kept as it is when the service is unchanged, otherwise built from the
     * homepage's card for that service (falling back to the service's own lead).
     *
     * @return array{slug: string, name: string, summary: string, href: string, linkLabel: string}|null
     */
    private function relatedService(string $slug, mixed $current): ?array
    {
        if ($slug === '') {
            return null;
        }

        if (is_array($current) && ($current['slug'] ?? null) === $slug) {
            /** @var array{slug: string, name: string, summary: string, href: string, linkLabel: string} $current */
            return $current;
        }

        $service = Service::query()->where('slug', $slug)->first();
        $href = '/services/'.$slug;
        $card = $this->homepageCard($href);

        return [
            'slug' => $slug,
            'name' => (string) ($service?->draft['name'] ?? $card['name'] ?? $slug),
            'summary' => (string) ($card['summary'] ?? $service?->draft['lead'] ?? ''),
            'href' => $href,
            'linkLabel' => (string) ($card['linkLabel'] ?? (is_array($current) ? ($current['linkLabel'] ?? '') : '')),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function homepageCard(string $href): ?array
    {
        $home = Page::query()->where('key', 'home')->first();
        $cards = $home?->draft['services'] ?? [];

        foreach (is_array($cards) ? $cards : [] as $card) {
            if (is_array($card) && ($card['href'] ?? null) === $href) {
                return $card;
            }
        }

        return null;
    }

    protected function fields(): array
    {
        $taken = [...Insight::query()->whereKeyNot($this->insight->getKey())->pluck('slug')->all(), 'new'];

        return [
            'title' => ['label' => 'Title', 'rules' => ['required' => ['Add a title.', 'add a title']]],
            'slug' => ['label' => 'Slug', 'rules' => [
                'required' => ['Add a slug.', 'add a slug'],
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/' => ['Use lowercase letters, numbers and hyphens only.', 'use lowercase letters, numbers and hyphens'],
                'not_in:'.implode(',', $taken) => ['Another article already uses this slug.', 'choose another slug'],
            ]],
            'topic' => ['label' => 'Topic', 'rules' => ['required' => ['Choose a topic.', 'choose a topic'], 'in:'.implode(',', array_keys(InsightTopic::options())) => ['Choose a topic.', 'choose a topic']]],
            'relatedServiceSlug' => ['label' => 'Related service', 'rules' => ['in:'.implode(',', array_keys($this->serviceOptions())) => ['Choose a service.', 'choose a service']]],
            'featuredImage.alt' => ['label' => 'Featured image alt text', 'rules' => ['required_with:form.featuredImage.url' => ['Describe the image for people who can’t see it.', 'add alt text']]],
            ...$this->seoFields(),
        ];
    }

    /**
     * The website needs a body, and no empty blocks.
     */
    protected function publishFields(): array
    {
        return [
            'topic' => ['label' => 'Topic', 'rules' => ['required' => ['Choose a topic.', 'choose a topic']]],
            'blocks' => ['label' => 'Body', 'rules' => ['required' => ['Add at least one block.', 'add at least one block']]],
            'blocks.*.text' => ['label' => 'Block :n', 'rules' => ['required' => ['Add the text or remove this block.', 'add the text or remove it']]],
        ];
    }

    protected function pageTitle(): string
    {
        return 'Edit '.$this->heading().' · Gigastack Technology CMS';
    }

    /**
     * @return view-string
     */
    protected function editorView(): string
    {
        return 'livewire.content.article-editor';
    }
}
