<?php

namespace App\Livewire\Content;

use App\Domain\Content\Actions\ResolveFeaturedCards;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * The Homepage editor (reference/cms page-editor-homepage, FR-C03): hero and its buttons, section headings,
 * the "Why Gigastack" band and its 4 points (FR-C17), featured case studies (up to 2) and insights (3), the
 * CTA band, contact details, the featured image and SEO. The headline fields show the text before the highlighted phrase, as the reference does; the payload
 * keeps the whole headline.
 */
#[Layout('components.layouts.admin', ['bare' => true])]
#[Title('Edit Homepage · Gigastack Technology CMS')]
class HomepageEditor extends FixedPageEditor
{
    protected function key(): string
    {
        return 'home';
    }

    public function addButton(): void
    {
        $this->appendItem('hero.buttons', ['label' => '', 'href' => '']);
    }

    /**
     * Add a "Why Gigastack" point, up to the 4 the band shows.
     */
    public function addWhyPoint(): void
    {
        if (count((array) $this->value('whyPoints')) < 4) {
            $this->appendItem('whyPoints', ['title' => '', 'line' => '']);
        }
    }

    /**
     * @return array<string, string>
     */
    public function caseStudyOptions(): array
    {
        return $this->options(CaseStudy::query()->orderBy('id')->get(), 'name', 'featured.caseStudies');
    }

    /**
     * @return array<string, string>
     */
    public function insightOptions(): array
    {
        return $this->options(Insight::query()->orderBy('id')->get(), 'title', 'featured.insights');
    }

    protected function toForm(array $payload): array
    {
        $form = $this->splitHeadlines($payload);
        $form['featured'] = [
            'caseStudies' => array_column($payload['featuredCaseStudies'] ?? [], 'slug'),
            'insights' => array_column($payload['insights'] ?? [], 'slug'),
        ];
        unset($form['featuredCaseStudies'], $form['insights']);

        return $form;
    }

    protected function toPayload(array $draft): array
    {
        $form = $this->joinHeadlines($this->form);
        $featured = $form['featured'];
        unset($form['featured']);

        /** @var array<string, mixed> $payload */
        $payload = $this->mergePayload($draft, $form);
        $cards = app(ResolveFeaturedCards::class);
        $payload['featuredCaseStudies'] = $cards->caseStudies(array_values($featured['caseStudies']), $draft['featuredCaseStudies'] ?? []);
        $payload['insights'] = $cards->insights(array_values($featured['insights']), $draft['insights'] ?? []);

        return $payload;
    }

    protected function fields(): array
    {
        return [
            ...$this->heroFields(),
            'hero.buttons.*.label' => ['label' => 'Button :n label', 'rules' => ['required' => ['Add a label.', 'add a label']]],
            'hero.buttons.*.href' => ['label' => 'Button :n link', 'rules' => ['required' => ['Add a link.', 'add a link']]],
            'sectionHeads.services.heading' => ['label' => 'Services heading', 'rules' => ['required' => ['Add a heading.', 'add a heading']]],
            'sectionHeads.process.heading' => ['label' => 'Process heading', 'rules' => ['required' => ['Add a heading.', 'add a heading']]],
            'sectionHeads.work.heading' => ['label' => 'Selected work heading', 'rules' => ['required' => ['Add a heading.', 'add a heading']]],
            'sectionHeads.insights.heading' => ['label' => 'Insights heading', 'rules' => ['required' => ['Add a heading.', 'add a heading']]],
            'sectionHeads.why.heading' => ['label' => 'Why Gigastack heading', 'rules' => ['required' => ['Add a heading.', 'add a heading']]],
            'whyPoints' => ['label' => 'Why Gigastack', 'rules' => ['max:4' => ['Keep it to 4 points.', 'keep it to 4']]],
            'featured.caseStudies' => ['label' => 'Featured case studies', 'rules' => ['max:2' => ['Feature up to 2 case studies.', 'feature up to 2']]],
            'featured.insights' => ['label' => 'Featured insights', 'rules' => ['max:3' => ['Pick 3 insights.', 'pick 3']]],
            'contactDetails.email' => ['label' => 'Email', 'rules' => ['nullable' => ['', ''], 'email' => ['Enter an email address like name@example.com.', 'check the address']]],
            ...$this->seoFields(),
        ];
    }

    protected function publishFields(): array
    {
        return [
            'whyPoints' => ['label' => 'Why Gigastack', 'rules' => ['size:4' => ['Add all 4 points.', 'add all 4 points']]],
            'whyPoints.*.title' => ['label' => 'Point :n', 'rules' => ['required' => ['Add the point.', 'add the point']]],
            'whyPoints.*.line' => ['label' => 'Point :n line', 'rules' => ['required' => ['Add the line.', 'add the line']]],
            'featured.insights' => ['label' => 'Featured insights', 'rules' => ['size:3' => ['Pick 3 insights.', 'pick 3']]],
        ];
    }

    /**
     * @return view-string
     */
    protected function editorView(): string
    {
        return 'livewire.content.homepage-editor';
    }

    /**
     * Chips for the published items, plus any already featured, by short name.
     *
     * @param  iterable<CaseStudy|Insight>  $items
     * @return array<string, string>
     */
    private function options(iterable $items, string $nameKey, string $path): array
    {
        /** @var list<string> $selected */
        $selected = (array) $this->value($path);
        $options = [];

        foreach ($items as $item) {
            if ($item->isPublished() || in_array($item->slug, $selected, true)) {
                $payload = $item->published ?? $item->draft;
                $options[(string) $item->slug] = (string) ($payload[$nameKey] ?? $item->title);
            }
        }

        return $options;
    }
}
