<?php

namespace App\Livewire\Content;

use App\Domain\Content\Enums\OfferTier;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Content\NewContentTemplate;
use App\Domain\Publishing\Actions\MoveContentAddress;
use App\Domain\Publishing\Actions\PublishContent;
use App\Domain\Publishing\Actions\SaveDraft;
use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Layout;

/**
 * The service editor (reference/cms service-editor-web-design and its four siblings, FR-C05): Basics, the
 * sub-service pages under it, What you get (4–6), pain points (4), the offer, results points (3), the
 * handover, FAQs and the related case study, with the featured image and SEO beside them. The five service
 * screens share every field and count, so one editor serves them all.
 *
 * The Slug is editable. The stored addresses in the draft follow it on save; publishing a changed slug
 * moves the service, its sub-services and the addresses other payloads hold (MoveContentAddress).
 *
 * @phpstan-type SubPage array{name: string, path: string, status: \App\Domain\Content\Enums\ContentStatus, href: string}
 */
#[Layout('components.layouts.admin', ['bare' => true])]
class ServiceEditor extends ContentEditor
{
    use SplitsHighlight;

    public Service $service;

    public function mount(?Service $service = null): void
    {
        $this->service = $service ?? new Service;
        $this->service->exists ? $this->authorize('update', $this->service) : $this->authorize('create', Service::class);
        $this->loadForm();
    }

    public function item(): Model&Publishable
    {
        return $this->service;
    }

    public function noun(): string
    {
        return 'service';
    }

    public function heading(): string
    {
        return (string) ($this->service->draft['name'] ?? $this->service->title);
    }

    public function back(): array
    {
        return ['label' => 'Services', 'href' => route('services.index')];
    }

    public function namePath(): string
    {
        return 'name';
    }

    public function editUrl(): string
    {
        return route('services.edit', ['service' => $this->service->slug]);
    }

    /**
     * A new service starts with one What you get item and one FAQ, as the reference does.
     */
    protected function blankDraft(): array
    {
        return [
            ...NewContentTemplate::for(Service::class),
            'whatYouGet' => [['title' => '', 'icon' => null, 'line' => '']],
            'faqs' => [['question' => '', 'answer' => '']],
        ];
    }

    /**
     * Publishing a new slug moves the editor's own address too.
     */
    public function publish(SaveDraft $save, PublishContent $publish): void
    {
        $existed = $this->service->exists;
        $slug = $this->service->slug;
        parent::publish($save, $publish);

        if ($existed && $this->service->slug !== $slug) {
            $this->redirectRoute('services.edit', ['service' => $this->service->slug]);
        }
    }

    public function addWhatYouGet(): void
    {
        $this->appendItem('whatYouGet', ['title' => '', 'icon' => null, 'line' => '']);
    }

    public function addFaq(): void
    {
        $this->appendItem('faqs', ['question' => '', 'answer' => '']);
    }

    /**
     * The sub-service pages under this service, in menu order. Edit page opens the sub-service editor
     * once it exists (C4 step 2).
     *
     * @return list<SubPage>
     */
    public function subPages(): array
    {
        $editable = Route::has('services.sub-services.edit');

        return array_values($this->service->subServices()->get()->map(fn (SubService $subService): array => [
            'name' => (string) $subService->title,
            'path' => '/services/'.$this->service->slug.'/'.$subService->slug,
            'status' => $subService->status,
            'href' => $editable ? route('services.sub-services.edit', ['service' => $this->service->slug, 'subService' => $subService->slug]) : '#',
        ])->all());
    }

    /**
     * @return array<string, string>
     */
    public function offerOptions(): array
    {
        return $this->service->exists ? OfferTier::options() : ['' => 'Choose an offer', ...OfferTier::options()];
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

    protected function toForm(array $payload): array
    {
        $payload['headline'] = $this->withEllipsis((string) ($payload['headline'] ?? ''), $payload['highlight'] ?? null);
        $payload['relatedCaseStudy'] ??= '';

        return $payload;
    }

    protected function toPayload(array $draft): array
    {
        $form = $this->form;
        $form['headline'] = $this->fromEllipsis((string) ($form['headline'] ?? ''), $form['highlight'] ?? null);

        /** @var array<string, mixed> $payload */
        $payload = $this->mergePayload($draft, $form);

        $from = '/services/'.($draft['slug'] ?? $this->service->slug);
        $to = '/services/'.$payload['slug'];
        if ($from !== $to && $this->service->exists) {
            /** @var array<string, mixed> $payload */
            $payload = MoveContentAddress::moveAddresses($payload, $from, $to);
        }
        $payload['href'] = $to;

        // Every service's hero eyebrow is "Service · {name}"; it follows the name unless written otherwise.
        $eyebrow = (string) ($draft['eyebrow'] ?? '');
        if ($eyebrow === '' || $eyebrow === 'Service · '.($draft['name'] ?? '')) {
            $payload['eyebrow'] = 'Service · '.$payload['name'];
        }

        return $payload;
    }

    protected function fields(): array
    {
        $taken = [...Service::query()->whereKeyNot($this->service->getKey())->pluck('slug')->all(), 'new'];

        return [
            'name' => ['label' => 'Name', 'rules' => ['required' => ['Add a name.', 'add a name']]],
            'slug' => ['label' => 'Slug', 'rules' => [
                'required' => ['Add a slug.', 'add a slug'],
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/' => ['Use lowercase letters, numbers and hyphens only.', 'use lowercase letters, numbers and hyphens'],
                'not_in:'.implode(',', $taken) => ['Another service already uses this slug.', 'choose another slug'],
            ]],
            'whatYouGet' => ['label' => 'What you get', 'rules' => ['max:6' => ['Keep it to 6 items.', 'keep it to 6 items']]],
            'featuredImage.alt' => ['label' => 'Featured image alt text', 'rules' => ['required_with:form.featuredImage.url' => ['Describe the image for people who can’t see it.', 'add alt text']]],
            ...$this->seoFields(),
        ];
    }

    /**
     * The website needs every one of these to show the page.
     */
    protected function publishFields(): array
    {
        return [
            'headline' => ['label' => 'Hero headline', 'rules' => ['required' => ['Add a hero headline.', 'add a headline']]],
            'lead' => ['label' => 'Lead', 'rules' => ['required' => ['Add the lead.', 'add the lead']]],
            'offer' => ['label' => 'Offer', 'rules' => ['required' => ['Choose an offer.', 'choose an offer']]],
            'whatYouGet' => ['label' => 'What you get', 'rules' => ['min:4' => ['Add at least 4 items.', 'add at least 4 items'], 'max:6' => ['Keep it to 6 items.', 'keep it to 6 items']]],
            'whatYouGet.*.title' => ['label' => 'Item :n title', 'rules' => ['required' => ['Add a title.', 'add a title']]],
            'whatYouGet.*.line' => ['label' => 'Item :n line', 'rules' => ['required' => ['Add the line.', 'add the line']]],
            'painPoints.*' => ['label' => 'Pain point :n', 'rules' => ['required' => ['Add the pain point.', 'add the pain point']]],
            'resultsPoints.*' => ['label' => 'Point :n', 'rules' => ['required' => ['Add the point.', 'add the point']]],
            'faqs.*.question' => ['label' => 'FAQ :n question', 'rules' => ['required' => ['Add the question.', 'add the question']]],
            'faqs.*.answer' => ['label' => 'FAQ :n answer', 'rules' => ['required' => ['Add the answer.', 'add the answer']]],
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
        return 'livewire.content.service-editor';
    }
}
