<?php

namespace App\Livewire\Content;

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Service;
use App\Domain\Content\NewContentTemplate;
use App\Domain\Publishing\Actions\PublishContent;
use App\Domain\Publishing\Actions\SaveDraft;
use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;

/**
 * The case study editor (reference/cms case-study-editor-accounting and case-study-editor-validation-error,
 * FR-C06): Basics with the "Sample case study" switch, the story, results each verified by the client, the
 * gallery, featured image and SEO.
 *
 * Results that are not verified by the client cannot be published: the summary says "Unverified results
 * cannot be published." and links each one, and the row says so too. "Services used" is the reference's text
 * field; its names are matched to the services, whose links the website shows and filters by.
 */
#[Layout('components.layouts.admin', ['bare' => true])]
class CaseStudyEditor extends ContentEditor
{
    public CaseStudy $caseStudy;

    public function mount(?CaseStudy $caseStudy = null): void
    {
        $this->caseStudy = $caseStudy ?? new CaseStudy;
        $this->caseStudy->exists ? $this->authorize('update', $this->caseStudy) : $this->authorize('create', CaseStudy::class);
        $this->loadForm();
    }

    public function item(): Model&Publishable
    {
        return $this->caseStudy;
    }

    public function noun(): string
    {
        return 'case study';
    }

    public function heading(): string
    {
        return (string) ($this->caseStudy->draft['title'] ?? $this->caseStudy->title);
    }

    public function editUrl(): string
    {
        return route('case-studies.edit', ['caseStudy' => $this->caseStudy->slug]);
    }

    public function newNotice(): array
    {
        return [
            'title' => 'New case studies save as Draft until you publish them.',
            'hint' => 'Publish unlocks once the required fields are filled and every result is verified by the client.',
            'ready' => 'All required fields are filled. Every result must be verified by the client before it publishes.',
        ];
    }

    protected function blankDraft(): array
    {
        return NewContentTemplate::for(CaseStudy::class);
    }

    public function back(): array
    {
        return ['label' => 'Case Studies', 'href' => route('case-studies.index')];
    }

    /**
     * Publishing a new slug moves the editor's own address too.
     */
    public function publish(SaveDraft $save, PublishContent $publish): void
    {
        $existed = $this->caseStudy->exists;
        $slug = $this->caseStudy->slug;
        parent::publish($save, $publish);

        if ($existed && $this->caseStudy->slug !== $slug) {
            $this->redirectRoute('case-studies.edit', ['caseStudy' => $this->caseStudy->slug]);
        }
    }

    public function addResult(): void
    {
        $this->appendItem('results', ['value' => '', 'label' => '', 'verified' => false, 'source' => 'client']);
    }

    /**
     * Every unticked result blocks publishing; with only those wrong the summary says so in the
     * reference's words.
     */
    public function summaryTitle(int $count): string
    {
        $keys = $this->getErrorBag()->keys();
        $unverified = array_filter($keys, fn (string $key): bool => preg_match('/^form\.results\.\d+\.verified$/', $key) === 1);

        return $keys !== [] && count($unverified) === count($keys) ? 'Unverified results cannot be published.' : parent::summaryTitle($count);
    }

    protected function toForm(array $payload): array
    {
        $payload['servicesUsed'] = implode(', ', array_column(is_array($payload['services'] ?? null) ? $payload['services'] : [], 'name'));

        return $payload;
    }

    protected function toPayload(array $draft): array
    {
        $form = $this->form;
        $form['services'] = $this->matchedServices();
        unset($form['servicesUsed']);
        $form['results'] = array_map(fn (array $result): array => [...$result, 'verified' => (bool) ($result['verified'] ?? false)], array_values($form['results'] ?? []));

        /** @var array<string, mixed> $payload */
        $payload = $this->mergePayload($draft, $form);
        $payload['services'] = $form['services'];
        $payload['href'] = '/case-studies/'.$payload['slug'];
        $payload['name'] ??= $payload['title'];

        return $payload;
    }

    /**
     * "Web Design, Web Development" as the services the website links to.
     *
     * @return list<array{name: string, slug: string, href: string}>
     */
    private function matchedServices(): array
    {
        $services = [];
        $known = $this->services();
        foreach ($this->serviceNames() as $name) {
            $slug = $known[mb_strtolower($name)] ?? null;
            if ($slug !== null) {
                $services[] = ['name' => $slug['name'], 'slug' => $slug['slug'], 'href' => '/services/'.$slug['slug']];
            }
        }

        return $services;
    }

    /**
     * @return list<string>
     */
    private function serviceNames(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) ($this->form['servicesUsed'] ?? ''))), fn (string $name): bool => $name !== ''));
    }

    /**
     * @return array<string, array{name: string, slug: string}> lowercase name => service
     */
    private function services(): array
    {
        $services = [];
        foreach (Service::query()->orderBy('position')->get() as $service) {
            $name = (string) ($service->draft['name'] ?? $service->title);
            $services[mb_strtolower($name)] = ['name' => $name, 'slug' => (string) $service->slug];
        }

        return $services;
    }

    protected function checkForm(): array
    {
        $known = $this->services();
        foreach ($this->serviceNames() as $name) {
            if (! array_key_exists(mb_strtolower($name), $known)) {
                return ['servicesUsed' => 'No service called “'.$name.'”.'];
            }
        }

        return [];
    }

    protected function fields(): array
    {
        $taken = [...CaseStudy::query()->whereKeyNot($this->caseStudy->getKey())->pluck('slug')->all(), 'new'];

        return [
            'title' => ['label' => 'Title', 'rules' => ['required' => ['Add a title.', 'add a title']]],
            'slug' => ['label' => 'Slug', 'rules' => [
                'required' => ['Add a slug.', 'add a slug'],
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/' => ['Use lowercase letters, numbers and hyphens only.', 'use lowercase letters, numbers and hyphens'],
                'not_in:'.implode(',', $taken) => ['Another case study already uses this slug.', 'choose another slug'],
            ]],
            'servicesUsed' => ['label' => 'Services used', 'rules' => []],
            'results.*.value' => ['label' => 'Result :n value', 'rules' => []],
            'gallery' => ['label' => 'Gallery', 'rules' => ['max:2' => ['Keep it to 2 images.', 'keep it to 2 images']]],
            'featuredImage.alt' => ['label' => 'Featured image alt text', 'rules' => ['required_with:form.featuredImage.url' => ['Describe the image for people who can’t see it.', 'add alt text']]],
            ...$this->seoFields(),
        ];
    }

    /**
     * The website needs these to show the case study, and every result must be verified by the client.
     */
    protected function publishFields(): array
    {
        return [
            'industry' => ['label' => 'Industry', 'rules' => ['required' => ['Add the industry.', 'add the industry']]],
            'context' => ['label' => 'Context', 'rules' => ['required' => ['Add the context.', 'add the context']]],
            'challenge.text' => ['label' => 'Challenge', 'rules' => ['required' => ['Add the challenge.', 'add the challenge']]],
            'solution.text' => ['label' => 'Solution', 'rules' => ['required' => ['Add the solution.', 'add the solution']]],
            'results' => ['label' => 'Results', 'rules' => ['required' => ['Add at least one result.', 'add at least one result']]],
            'results.*.value' => ['label' => 'Result :n value', 'rules' => ['required' => ['Add the value.', 'add the value']]],
            'results.*.label' => ['label' => 'Result :n label', 'rules' => ['required' => ['Add what the number measures.', 'add what the number measures']]],
            'results.*.verified' => ['label' => 'Result :n', 'rules' => ['accepted' => ['Unverified results cannot publish.', 'tick “Verified by client” or remove it']]],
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
        return 'livewire.content.case-study-editor';
    }
}
