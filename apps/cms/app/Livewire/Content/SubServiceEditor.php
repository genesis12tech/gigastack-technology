<?php

namespace App\Livewire\Content;

use App\Domain\Content\Enums\OfferTier;
use App\Domain\Content\Enums\SubServiceLayout;
use App\Domain\Content\IconVocabulary;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Content\NewContentTemplate;
use App\Domain\Publishing\Actions\MoveContentAddress;
use App\Domain\Publishing\Actions\PublishContent;
use App\Domain\Publishing\Actions\SaveDraft;
use App\Domain\Publishing\Publishable;
use App\Domain\Settings\Models\SiteSettingsVersion;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;

/**
 * The sub-service editor (reference/cms service-editor-{mern-stack, brand-identity, …}: the 27 sub-service
 * screens, FR-C05). Basics (name, slug, parent, layout) and the hero come first; then one card per section
 * the page has, so the "Full-width sections" pages show What we build, Technology, How we work, What every
 * … includes, Standards, Engagement models, Selected work and the closing call to action, and the "+ enquiry
 * form" pages show What's included, Business outcomes, Our approach, Offer, Deliverables or Tools and the
 * Enquiry form. Featured image and SEO sit beside them.
 *
 * The form holds every section whole, keyed by type, so content no card edits (related links, the work
 * card, labels) is saved back as it was. The parent and layout go live with publishing (publishColumns);
 * a published slug or parent change moves the page and the addresses other payloads hold for it.
 */
#[Layout('components.layouts.admin', ['bare' => true])]
class SubServiceEditor extends ContentEditor
{
    use SplitsHighlight;

    /** Section type => the list its repeater edits and a blank item. */
    private const array REPEATERS = [
        'capabilities' => ['items', ['title' => '', 'icon' => null, 'line' => '']],
        'features' => ['items', ['title' => '', 'icon' => null, 'line' => '']],
        'technology' => ['items', ['code' => '', 'name' => '', 'role' => '']],
        'tools' => ['items', ['code' => '', 'name' => '', 'role' => '']],
        'process' => ['steps', ['title' => '', 'line' => '']],
        'engagement' => ['items', ['title' => '', 'icon' => null, 'bestFor' => '', 'points' => ['', '', ''], 'buttonLabel' => null]],
        'faq' => ['items', ['question' => '', 'answer' => '']],
    ];

    public Service $service;

    public SubService $subService;

    public function mount(Service $service, ?SubService $subService = null): void
    {
        $this->service = $service;
        $this->subService = $subService ?? new SubService;
        $this->subService->exists ? $this->authorize('update', $this->subService) : $this->authorize('create', SubService::class);
        $this->loadForm();
    }

    public function namePath(): string
    {
        return 'name';
    }

    public function newHeading(): string
    {
        return 'New sub-service page';
    }

    public function newNotice(): array
    {
        return [...parent::newNotice(), 'title' => 'New sub-service pages save as Draft until you publish them.'];
    }

    public function addressBase(): string
    {
        return '/services/'.$this->pillar().'/';
    }

    public function editUrl(): string
    {
        return route('services.sub-services.edit', ['service' => $this->pillar(), 'subService' => $this->subService->slug]);
    }

    /**
     * A new page starts with the empty sections of its layout, under its parent service.
     */
    protected function blankDraft(): array
    {
        $layout = SubServiceLayout::tryFrom((string) ($this->form['layout'] ?? '')) ?? SubServiceLayout::Sections;
        $parent = Service::query()->where('slug', $this->pillar())->first() ?? $this->service;

        return NewContentTemplate::for(SubService::class, $parent, $layout);
    }

    /**
     * On a new page, choosing another layout swaps in that layout's empty sections; Basics, the hero and
     * SEO keep what was typed.
     */
    public function updatedFormLayout(): void
    {
        if (! $this->isNew()) {
            return;
        }

        $kept = array_intersect_key($this->form, array_flip(['name', 'slug', 'pillar', 'layout', 'hero', 'seo']));
        $this->form = [...$this->toForm($this->blankDraft()), ...$kept];
    }

    /**
     * The parent service's slug: the one chosen in Basics, else the one the page was opened under.
     */
    private function pillar(): string
    {
        $pillar = $this->form['pillar'] ?? null;

        return is_string($pillar) && $pillar !== '' ? $pillar : (string) $this->service->slug;
    }

    public function item(): Model&Publishable
    {
        return $this->subService;
    }

    public function noun(): string
    {
        return 'page';
    }

    public function heading(): string
    {
        return (string) ($this->subService->draft['name'] ?? $this->subService->title);
    }

    public function back(): array
    {
        return ['label' => (string) $this->service->title, 'href' => route('services.edit', ['service' => $this->service->slug])];
    }

    /**
     * Publishing a new slug or parent moves the editor's own address too.
     */
    public function publish(SaveDraft $save, PublishContent $publish): void
    {
        $path = $this->subService->exists ? $this->subService->websitePath() : null;
        parent::publish($save, $publish);

        $this->subService->unsetRelations();
        if ($path !== null && $this->subService->websitePath() !== $path) {
            $this->redirectRoute('services.sub-services.edit', ['service' => $this->subService->service->slug, 'subService' => $this->subService->slug]);
        }
    }

    public function addItem(string $type): void
    {
        if (array_key_exists($type, self::REPEATERS)) {
            [$list, $blank] = self::REPEATERS[$type];
            $this->appendItem('sections.'.$type.'.'.$list, $blank);
        }
    }

    /**
     * @return array<string, string>
     */
    public function parentOptions(): array
    {
        return Service::query()->orderBy('position')->pluck('title', 'slug')->map(fn (mixed $title): string => (string) $title)->all();
    }

    /**
     * The services an enquiry can be tagged with.
     *
     * @return array<string, string>
     */
    public function enquiryServiceOptions(): array
    {
        return $this->parentOptions();
    }

    /**
     * @return array<string, string>
     */
    public function layoutOptions(): array
    {
        return SubServiceLayout::options();
    }

    /**
     * @return array<string, string>
     */
    public function iconOptions(): array
    {
        return IconVocabulary::options();
    }

    /**
     * @return array<string, string>
     */
    public function offerOptions(): array
    {
        return OfferTier::options();
    }

    /**
     * "None — section hidden", then every case study by its title.
     *
     * @return array<string, string>
     */
    public function caseStudyOptions(): array
    {
        $options = ['' => 'None — section hidden'];
        foreach (CaseStudy::query()->orderBy('id')->get() as $caseStudy) {
            $payload = $caseStudy->published ?? $caseStudy->draft;
            $options[(string) $caseStudy->slug] = (string) ($payload['title'] ?? $caseStudy->title);
        }

        return $options;
    }

    /**
     * The site-wide call to action's button (the published Site Settings), shown when this page keeps it.
     */
    public function defaultCtaButton(): ?string
    {
        $label = SiteSettingsVersion::currentPublished()?->settings()->footer->ctaButton;

        return $label !== null && $label !== '' ? $label : null;
    }

    /**
     * "What every … includes" heads the features card on most pages; a page whose features heading is
     * worded otherwise uses the section's eyebrow.
     */
    public function featuresTitle(): string
    {
        $features = $this->form['sections']['features'] ?? [];
        $heading = (string) ($features['heading'] ?? '');

        return str_starts_with($heading, 'What every') ? $heading : (string) ($features['eyebrow'] ?? $heading);
    }

    protected function toForm(array $payload): array
    {
        $hero = is_array($payload['hero'] ?? null) ? $payload['hero'] : [];
        $headline = $this->withEllipsis((string) ($hero['headline'] ?? ''), $hero['highlight'] ?? null);
        $at = strpos($headline, '…');
        $hero['headline'] = $at === false ? $headline : substr($headline, 0, $at + strlen('…'));
        $hero['after'] = $at === false ? '' : trim(substr($headline, $at + strlen('…')));
        $hero['notes'] = array_pad(array_values(is_array($hero['notes'] ?? null) ? $hero['notes'] : []), 2, '');
        $payload['hero'] = $hero;

        $sections = [];
        foreach (is_array($payload['sections'] ?? null) ? $payload['sections'] : [] as $section) {
            if (is_array($section) && is_string($section['type'] ?? null)) {
                $sections[$section['type']] = $section;
            }
        }
        $payload['sections'] = $sections;
        $payload['work'] = (string) ($sections['work']['caseStudy']['slug'] ?? '');

        $cta = is_array($payload['ctaBand'] ?? null) ? $payload['ctaBand'] : [];
        $payload['ctaBand'] = [
            'heading' => $this->withoutHighlight((string) ($cta['heading'] ?? ''), $cta['highlight'] ?? null),
            'highlight' => $cta['highlight'] ?? null,
            'text' => $cta['text'] ?? null,
            'buttonLabel' => $cta['buttonLabel'] ?? null,
        ];

        return $payload;
    }

    protected function toPayload(array $draft): array
    {
        $form = $this->form;

        $hero = $form['hero'];
        $after = trim((string) ($hero['after'] ?? ''));
        $hero['headline'] = $this->fromEllipsis(trim((string) ($hero['headline'] ?? '')).($after !== '' ? ' '.$after : ''), $hero['highlight'] ?? null);
        unset($hero['after']);
        $hero['notes'] = array_values(array_filter(array_map(fn (mixed $note): string => trim((string) $note), (array) ($hero['notes'] ?? [])), fn (string $note): bool => $note !== ''));
        $form['hero'] = $hero;

        $form['sections'] = $this->sectionList($draft, $form['sections'] ?? [], (string) ($form['work'] ?? ''));
        unset($form['work']);

        $cta = $form['ctaBand'];
        $empty = trim((string) ($cta['heading'] ?? '')) === '' && trim((string) ($cta['highlight'] ?? '')) === '' && trim((string) ($cta['text'] ?? '')) === '' && trim((string) ($cta['buttonLabel'] ?? '')) === '';
        $form['ctaBand'] = $empty ? null : [...$cta, 'heading' => $this->withHighlight((string) ($cta['heading'] ?? ''), $cta['highlight'] ?? null)];

        /** @var array<string, mixed> $payload */
        $payload = $this->mergePayload($draft, $form);
        $payload['hero']['notes'] = $hero['notes'];
        $payload['ctaBand'] = $form['ctaBand'] === null ? null : $payload['ctaBand'];

        $pillar = (string) $payload['pillar'];
        $to = '/services/'.$pillar.'/'.$payload['slug'];
        $from = $this->subService->exists ? (string) ($draft['href'] ?? $this->subService->websitePath()) : $to;
        if ($from !== $to) {
            /** @var array<string, mixed> $payload */
            $payload = MoveContentAddress::moveAddresses($payload, $from, $to);
        }
        $payload['href'] = $to;

        if ($pillar !== ($draft['pillar'] ?? null)) {
            $parent = Service::query()->where('slug', $pillar)->first();
            $crumbs = is_array($payload['breadcrumb'] ?? null) ? $payload['breadcrumb'] : [];
            if ($parent !== null && $crumbs !== []) {
                $crumbs[array_key_last($crumbs)] = ['label' => (string) $parent->title, 'href' => '/services/'.$pillar];
                $payload['breadcrumb'] = $crumbs;
            }
        }

        return $payload;
    }

    /**
     * The sections in their stored order, each with its card's edits; the work section follows the
     * Selected work choice (added before the FAQs when the page had none, removed for None).
     *
     * @param  array<string, mixed>  $draft
     * @param  array<string, mixed>  $edited
     * @return list<array<string, mixed>>
     */
    private function sectionList(array $draft, array $edited, string $work): array
    {
        $sections = [];
        $hasWork = false;
        foreach (is_array($draft['sections'] ?? null) ? $draft['sections'] : [] as $section) {
            $type = (string) ($section['type'] ?? '');
            if ($type === 'work') {
                $hasWork = true;
                if ($work !== '') {
                    $sections[] = $this->workSection($edited['work'] ?? $section, $work);
                }

                continue;
            }
            if ($type === 'faq' && $work !== '' && ! $hasWork) {
                $sections[] = $this->workSection(null, $work);
                $hasWork = true;
            }
            $sections[] = is_array($edited[$type] ?? null) ? $edited[$type] : $section;
        }

        if ($work !== '' && ! $hasWork) {
            $sections[] = $this->workSection(null, $work);
        }

        return $sections;
    }

    /**
     * The work section showing a case study: the page's own when it already shows that one, otherwise
     * the card other pages use for it (or one built from the case study), in the shared section copy.
     *
     * @param  array<string, mixed>|null  $current
     * @return array<string, mixed>
     */
    private function workSection(?array $current, string $slug): array
    {
        if ($current !== null && ($current['caseStudy']['slug'] ?? null) === $slug) {
            return $current;
        }

        $shared = null;
        $card = null;
        foreach (SubService::query()->lazyById() as $other) {
            foreach ((array) ($other->draft['sections'] ?? []) as $section) {
                if (is_array($section) && ($section['type'] ?? null) === 'work') {
                    $shared ??= $section;
                    if (($section['caseStudy']['slug'] ?? null) === $slug) {
                        $card = $section['caseStudy'];
                    }
                }
            }
            if ($card !== null) {
                break;
            }
        }

        $section = $current ?? $shared ?? [
            'type' => 'work', 'anchor' => 'work', 'eyebrow' => 'Selected work', 'heading' => 'Proof, not promises',
            'intro' => null, 'link' => ['label' => 'All case studies', 'href' => '/case-studies'], 'flipped' => false,
        ];
        $section['caseStudy'] = $card ?? $this->caseStudyCard($slug);

        return $section;
    }

    /**
     * A case study card built from the case study itself, for one no page shows yet.
     *
     * @return array<string, mixed>
     */
    private function caseStudyCard(string $slug): array
    {
        $caseStudy = CaseStudy::query()->where('slug', $slug)->firstOrFail();
        /** @var array<string, mixed> $payload */
        $payload = $caseStudy->published ?? $caseStudy->draft;
        $services = array_column(is_array($payload['services'] ?? null) ? $payload['services'] : [], 'name');
        $results = is_array($payload['results'] ?? null) ? $payload['results'] : [];

        return [
            'slug' => $slug,
            'href' => '/case-studies/'.$slug,
            'sampleLabel' => ($payload['sample'] ?? false) ? ($payload['sampleLabel'] ?? null) : null,
            'eyebrow' => trim(($payload['industry'] ?? '').' · '.implode(' + ', $services), ' ·'),
            'title' => $payload['title'] ?? $caseStudy->title,
            'summary' => $payload['context'] ?? '',
            'image' => $payload['featuredImage'] ?? null,
            'stats' => array_map(fn (array $result): array => ['value' => $result['value'], 'label' => $result['label']], array_slice($results, 0, 2)),
            'linkLabel' => 'Read the case study',
        ];
    }

    protected function fields(): array
    {
        $parent = Service::query()->where('slug', (string) ($this->form['pillar'] ?? ''))->value('id');
        $taken = SubService::query()->where('service_id', $parent)->when($this->subService->exists, fn ($query) => $query->whereKeyNot($this->subService->getKey()))->pluck('slug')->all();
        $taken[] = 'new';

        return [
            'name' => ['label' => 'Name', 'rules' => ['required' => ['Add a name.', 'add a name']]],
            'slug' => ['label' => 'Slug', 'rules' => [
                'required' => ['Add a slug.', 'add a slug'],
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/' => ['Use lowercase letters, numbers and hyphens only.', 'use lowercase letters, numbers and hyphens'],
                'not_in:'.implode(',', $taken) => ['Another page under this service already uses this slug.', 'choose another slug'],
            ]],
            'pillar' => ['label' => 'Parent service', 'rules' => ['in:'.implode(',', array_keys($this->parentOptions())) => ['Choose a parent service.', 'choose a parent service']]],
            'layout' => ['label' => 'Page layout', 'rules' => ['in:'.implode(',', array_keys($this->layoutOptions())) => ['Choose a layout.', 'choose a layout']]],
            'sections.capabilities.items' => ['label' => $this->capabilitiesTitle(), 'rules' => ['max:9' => ['Keep it to 9 items.', 'keep it to 9 items']]],
            'sections.technology.items' => ['label' => 'Technology', 'rules' => ['max:16' => ['Keep it to 16 items.', 'keep it to 16 items']]],
            'sections.tools.items' => ['label' => 'Tools', 'rules' => ['max:12' => ['Keep it to 12 items.', 'keep it to 12 items']]],
            'sections.process.steps' => ['label' => 'Steps', 'rules' => ['max:6' => ['Keep it to 6 steps.', 'keep it to 6 steps']]],
            'sections.features.items' => ['label' => 'Items', 'rules' => ['max:8' => ['Keep it to 8 items.', 'keep it to 8 items']]],
            'sections.engagement.items' => ['label' => 'Engagement models', 'rules' => ['max:3' => ['Keep it to 3 models.', 'keep it to 3 models']]],
            'sections.faq.items' => ['label' => 'FAQs', 'rules' => ['max:8' => ['Keep it to 8 FAQs.', 'keep it to 8 FAQs']]],
            'featuredImage.alt' => ['label' => 'Featured image alt text', 'rules' => ['required_with:form.featuredImage.url' => ['Describe the image for people who can’t see it.', 'add alt text']]],
            ...$this->seoFields(),
        ];
    }

    /**
     * The website needs every one of these to show the page; the counts are the reference's.
     */
    protected function publishFields(): array
    {
        $sections = $this->form['sections'] ?? [];
        $required = fn (string $label, string $message): array => ['label' => $label, 'rules' => ['required' => [$message.'.', lcfirst($message)]]];
        $count = fn (string $label, int $min, int $max): array => ['label' => $label, 'rules' => [
            'min:'.$min => ['Add at least '.$min.'.', 'add at least '.$min],
            'max:'.$max => ['Keep it to '.$max.'.', 'keep it to '.$max],
        ]];

        return [
            'hero.headline' => $required('Hero headline', 'Add a hero headline'),
            'hero.lead' => $required('Lead', 'Add the lead'),
            ...(isset($sections['capabilities']) ? [
                'sections.capabilities.items' => $count($this->capabilitiesTitle(), 3, 9),
                'sections.capabilities.items.*.title' => $required('Item :n title', 'Add a title'),
                'sections.capabilities.items.*.line' => $required('Item :n line', 'Add the line'),
            ] : []),
            ...(isset($sections['technology']) ? ['sections.technology.items' => $count('Technology', 4, 16)] : []),
            ...(isset($sections['features']) ? ['sections.features.items' => $count($this->featuresTitle(), 4, 8)] : []),
            ...(isset($sections['outcomes']) ? ['sections.outcomes.items.*' => $required('Outcome :n', 'Add the outcome')] : []),
            ...(isset($sections['process']) && isset($sections['outcomes']) ? ['sections.process.steps' => $count('Our approach', 4, 4)] : []),
            'sections.process.steps.*.title' => $required('Step :n', 'Add the step'),
            'sections.faq.items.*.question' => $required('FAQ :n question', 'Add the question'),
            'sections.faq.items.*.answer' => $required('FAQ :n answer', 'Add the answer'),
        ];
    }

    /**
     * "What we build" on the full-width pages, "What's included" on the enquiry-form pages.
     */
    public function capabilitiesTitle(): string
    {
        return (string) ($this->form['sections']['capabilities']['eyebrow'] ?? 'What we build');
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
        return 'livewire.content.sub-service-editor';
    }
}
