<?php

namespace App\Livewire\Dev;

use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Every component of the library in every state, for review and the browser tests. Registered only in
 * the local and testing environments (routes/web.php); it touches no data.
 */
#[Layout('components.layouts.admin')]
#[Title('Components · Gigastack Technology CMS')]
final class ComponentGallery extends Component
{
    use WithPagination;

    public const int MIN_ITEMS = 4;

    public const int MAX_ITEMS = 6;

    public int $items = 4;

    public bool $imageRemoved = false;

    public bool $showSample = true;

    public bool $published = false;

    public function publish(): void
    {
        $this->published = true;
        $this->dispatch('toast', message: 'Published. The website updates within a minute.');
    }

    public function removeImage(): void
    {
        $this->imageRemoved = true;
        $this->dispatch('toast', message: 'Image removed', undo: 'image-restore');
    }

    #[On('image-restore')]
    public function restoreImage(): void
    {
        $this->imageRemoved = false;
        $this->dispatch('toast', message: 'Image restored');
    }

    public function addItem(): void
    {
        $this->items = min(self::MAX_ITEMS, $this->items + 1);
    }

    public function removeItem(int $number): void
    {
        $this->items = max(self::MIN_ITEMS, $this->items - 1);
    }

    public function render(): View
    {
        $leads = collect(range(1, 48))->map(fn (int $number): array => [
            'id' => sprintf('LD-%04d', $number),
            'name' => 'Enquiry '.$number,
            'status' => ['new', 'progress', 'qualified', 'closed'][$number % 4],
        ]);
        $page = $this->getPage();

        return view('livewire.dev.component-gallery', [
            'leads' => new LengthAwarePaginator($leads->forPage($page, 8)->values(), $leads->count(), 8, $page),
        ]);
    }
}
