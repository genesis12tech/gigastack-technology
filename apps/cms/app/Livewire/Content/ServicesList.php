<?php

namespace App\Livewire\Content;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\Service;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The Services list (reference/cms services-list, FR-C05): each service in menu order with its sub-services
 * nested under it. A service shows when it or any of its sub-services matches the search and status; a
 * sub-service shows when it has the status and either it or its service matches the search. The count is
 * of services, as in the reference.
 *
 * @phpstan-type Row array{title: string, source: string, type: string, status: ContentStatus, updated: string, href: string, child: bool}
 */
#[Layout('components.layouts.admin')]
#[Title('Services · Gigastack Technology CMS')]
class ServicesList extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Service::class);
    }

    public function clear(): void
    {
        $this->reset('search', 'status');
    }

    public function render(): View
    {
        $services = Service::query()->orderBy('position')->with('subServices')->get();
        $term = mb_strtolower(trim($this->search));
        $found = fn (string $title): bool => $term === '' || str_contains(mb_strtolower($title), $term);
        $hasStatus = fn (ContentStatus $status): bool => $this->status === '' || $status->value === $this->status;
        $editable = Route::has('services.sub-services.edit');

        $rows = [];
        $shown = 0;
        foreach ($services as $service) {
            $serviceFound = $found((string) $service->title);
            $children = [];
            foreach ($service->subServices as $subService) {
                if ($hasStatus($subService->status) && ($serviceFound || $found((string) $subService->title))) {
                    $children[] = $this->row((string) $subService->title, '/services/'.$service->slug.'/'.$subService->slug, 'Sub-service', $subService->status, $subService->updated_at,
                        $editable ? route('services.sub-services.edit', ['service' => $service->slug, 'subService' => $subService->slug]) : '#', true);
                }
            }

            if (($serviceFound && $hasStatus($service->status)) || $children !== []) {
                $rows = [...$rows, $this->row((string) $service->title, $service->websitePath(), 'Service', $service->status, $service->updated_at, route('services.edit', ['service' => $service->slug]), false), ...$children];
                $shown++;
            }
        }

        return view('livewire.content.services-list', ['rows' => $rows, 'shown' => $shown, 'total' => $services->count()]);
    }

    /**
     * @return Row
     */
    private function row(string $title, string $source, string $type, ContentStatus $status, ?CarbonInterface $updated, string $href, bool $child): array
    {
        return [
            'title' => $title,
            'source' => $source,
            'type' => $type,
            'status' => $status,
            'updated' => $updated?->copy()->setTimezone((string) config('app.display_timezone'))->format('j M Y, H:i') ?? '',
            'href' => $href,
            'child' => $child,
        ];
    }
}
