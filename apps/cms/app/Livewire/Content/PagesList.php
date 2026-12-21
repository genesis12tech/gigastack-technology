<?php

namespace App\Livewire\Content;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Support\DashboardCards;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The Pages list (reference/cms pages-list, FR-C03): the fixed site pages and the legal pages, searchable by
 * title and filtered by status. Legal pages still in Draft say they are awaiting approved text.
 *
 * @phpstan-type Row array{title: string, source: string, type: string, status: ContentStatus, updated: string, href: string}
 */
#[Layout('components.layouts.admin')]
#[Title('Pages · Gigastack Technology CMS')]
class PagesList extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Page::class);
    }

    public function clear(): void
    {
        $this->reset('search', 'status');
    }

    /**
     * @return list<Row>
     */
    public function allRows(): array
    {
        $rows = [];

        $pages = Page::query()->whereIn('key', DashboardCards::LISTED_PAGES)->get()->sortBy(fn (Page $page): int|false => array_search($page->key, DashboardCards::LISTED_PAGES, true));
        foreach ($pages as $page) {
            $rows[] = $this->row((string) ($page->draft['title'] ?? $page->key), $page->websitePath(), 'Fixed page', $page->status, $page->updated_at, route('pages.'.$page->key));
        }

        foreach (LegalPage::query()->orderBy('title')->get() as $legal) {
            $source = $legal->isPublished() ? $legal->websitePath() : 'Awaiting approved text';
            $rows[] = $this->row((string) $legal->title, $source, 'Legal page', $legal->status, $legal->updated_at, route('pages.legal', $legal));
        }

        return $rows;
    }

    public function render(): View
    {
        $all = $this->allRows();
        $term = mb_strtolower(trim($this->search));
        $rows = array_values(array_filter($all, fn (array $row): bool => ($term === '' || str_contains(mb_strtolower($row['title']), $term))
            && ($this->status === '' || $row['status']->value === $this->status)));

        return view('livewire.content.pages-list', ['rows' => $rows, 'total' => count($all)]);
    }

    /**
     * @return Row
     */
    private function row(string $title, string $source, string $type, ContentStatus $status, ?CarbonInterface $updated, string $href): array
    {
        return [
            'title' => $title,
            'source' => $source,
            'type' => $type,
            'status' => $status,
            'updated' => $updated?->copy()->setTimezone((string) config('app.display_timezone'))->format('j M Y, H:i') ?? '',
            'href' => $href,
        ];
    }
}
