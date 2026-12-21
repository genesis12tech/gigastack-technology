<?php

namespace App\Livewire\Content;

use App\Domain\Content\Models\Page;
use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;

/**
 * An editor for one of the fixed site pages (Homepage, About, Contact): loads the page by its key.
 */
abstract class FixedPageEditor extends ContentEditor
{
    use SplitsHighlight;

    public Page $page;

    abstract protected function key(): string;

    public function mount(): void
    {
        $this->page = Page::query()->where('key', $this->key())->firstOrFail();
        $this->authorize('update', $this->page);
        $this->loadForm();
    }

    public function item(): Model&Publishable
    {
        return $this->page;
    }

    public function noun(): string
    {
        return 'page';
    }

    public function heading(): string
    {
        return (string) ($this->page->draft['title'] ?? $this->key());
    }

    public function back(): array
    {
        return ['label' => 'Pages', 'href' => route('pages.index')];
    }

    /**
     * Add an empty item to a list on the page.
     *
     * @param  'paragraph'|'card'|'step'|'channel'  $kind
     */
    public function addTo(string $path, string $kind): void
    {
        $this->appendItem($path, match ($kind) {
            'paragraph' => [],
            'card' => ['title' => '', 'icon' => null, 'text' => ''],
            'step' => ['title' => '', 'text' => ''],
            'channel' => ['kind' => 'email', 'label' => '', 'text' => ''],
        });

        if ($kind === 'paragraph') {
            /** @var list<mixed> $items */
            $items = (array) data_get($this->form, $path, []);
            $items[array_key_last($items)] = '';
            data_set($this->form, $path, $items);
        }
    }

    protected function toForm(array $payload): array
    {
        return $this->splitHeadlines($payload);
    }

    protected function toPayload(array $draft): array
    {
        /** @var array<string, mixed> $payload */
        $payload = $this->mergePayload($draft, $this->joinHeadlines($this->form));

        return $this->numbered($payload);
    }

    /**
     * Number the page's ordered steps after a reorder ("01", "02", …).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function numbered(array $payload): array
    {
        return $payload;
    }

    /**
     * Rules for the hero every fixed page has.
     *
     * @return array<string, array{label: string, rules: array<string, array{0: string, 1: string}>}>
     */
    protected function heroFields(): array
    {
        return [
            'hero.headline' => ['label' => 'Hero headline', 'rules' => ['required' => ['Add a hero headline.', 'add a headline']]],
            'hero.image.alt' => ['label' => 'Featured image alt text', 'rules' => ['required_with:form.hero.image.url' => ['Describe the image for people who can’t see it.', 'add alt text']]],
        ];
    }

    /**
     * "Add a heading." for each required heading.
     *
     * @param  array<string, string>  $headings  payload key => label
     * @return array<string, array{label: string, rules: array<string, array{0: string, 1: string}>}>
     */
    protected function requiredText(array $headings, string $message = 'Add a heading.', string $phrase = 'add a heading'): array
    {
        return array_map(fn (string $label): array => ['label' => $label, 'rules' => ['required' => [$message, $phrase]]], $headings);
    }
}
