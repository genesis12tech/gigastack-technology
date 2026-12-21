<?php

namespace App\Livewire\Content;

use App\Domain\Content\Enums\ContentStatus;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * A content list (reference/cms case-studies-list, insights-list): the page head with its Add button, search
 * by title, a status filter and Clear, then the table. Each list names its items and builds its rows.
 *
 * @phpstan-type Row array{title: string, type: string, status: ContentStatus, updated: string, href: string}
 * @phpstan-type Head array{heading: string, intro: string, empty: string, add: array{label: string, href: string}|null}
 */
abstract class ItemsList extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    public function clear(): void
    {
        $this->reset('search', 'status');
    }

    /**
     * @return Head
     */
    abstract protected function head(): array;

    /**
     * @return list<Row>
     */
    abstract public function allRows(): array;

    public function render(): View
    {
        $all = $this->allRows();
        $term = mb_strtolower(trim($this->search));
        $rows = array_values(array_filter($all, fn (array $row): bool => ($term === '' || str_contains(mb_strtolower($row['title']), $term))
            && ($this->status === '' || $row['status']->value === $this->status)));

        return view('livewire.content.items-list', ['rows' => $rows, 'total' => count($all), ...$this->head()]);
    }

    /**
     * @return Row
     */
    protected function row(string $title, string $type, ContentStatus $status, ?CarbonInterface $updated, string $href): array
    {
        return [
            'title' => $title,
            'type' => $type,
            'status' => $status,
            'updated' => $updated?->copy()->setTimezone((string) config('app.display_timezone'))->format('j M Y, H:i') ?? '',
            'href' => $href,
        ];
    }
}
