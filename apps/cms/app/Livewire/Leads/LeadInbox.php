<?php

namespace App\Livewire\Leads;

use App\Domain\Leads\Enums\LeadService;
use App\Domain\Leads\Enums\LeadStatus;
use App\Domain\Leads\LeadFilters;
use App\Domain\Leads\Models\Lead;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The lead inbox (reference/cms lead-inbox, -empty, -loading; FR-C12): status cards, the filters kept in
 * the address, 8 leads a page, newest first, and a dot on leads nobody has opened yet.
 */
#[Layout('components.layouts.admin')]
#[Title('Leads · Gigastack Technology CMS')]
class LeadInbox extends Component
{
    use WithPagination;

    public const int PER_PAGE = 8;

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: LeadFilters::DEFAULT_PERIOD)]
    public string $period = LeadFilters::DEFAULT_PERIOD;

    #[Url(except: '')]
    public string $service = '';

    #[Url(except: '')]
    public string $q = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Lead::class);
        $this->normalise();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'period', 'service', 'q'], true)) {
            $this->normalise();
            $this->resetPage();
        }
    }

    public function clear(): void
    {
        $this->reset('status', 'service', 'q');
        $this->period = LeadFilters::DEFAULT_PERIOD;
        $this->resetPage();
    }

    public function filters(): LeadFilters
    {
        return LeadFilters::fromArray(['status' => $this->status, 'period' => $this->period, 'service' => $this->service, 'q' => $this->q]);
    }

    public function render(): View
    {
        $this->authorize('viewAny', Lead::class);

        $filters = $this->filters();
        $leads = $filters->apply(Lead::query())->paginate(self::PER_PAGE);

        return view('livewire.leads.lead-inbox', [
            'leads' => $leads,
            'exportCount' => $leads->total(),
            'exportChips' => $filters->chips(),
            'exportUrl' => route('leads.export', $filters->toQuery()),
            'hasLeads' => Lead::query()->exists(),
            'cards' => $this->cards(),
            'statuses' => ['' => 'All statuses', ...LeadStatus::options()],
            'periods' => LeadFilters::PERIODS,
            'services' => LeadService::options(),
        ]);
    }

    /**
     * The status cards: New and In Progress overall; Qualified and Closed since the month began in India.
     *
     * @return array<string, int>
     */
    private function cards(): array
    {
        $monthStart = Carbon::now((string) config('app.display_timezone'))->startOfMonth()->utc();
        $thisMonth = fn (LeadStatus $status): int => Lead::query()->where('status', $status)->where('status_changed_at', '>=', $monthStart)->count();

        return [
            'New' => Lead::query()->where('status', LeadStatus::New)->count(),
            'In Progress' => Lead::query()->where('status', LeadStatus::InProgress)->count(),
            'Qualified this month' => $thisMonth(LeadStatus::Qualified),
            'Closed this month' => $thisMonth(LeadStatus::Closed),
        ];
    }

    /**
     * Filters typed into the address are cut back to what the inbox knows.
     */
    private function normalise(): void
    {
        $filters = $this->filters();
        $this->status = $filters->status;
        $this->period = $filters->period;
        $this->service = $filters->service;
    }
}
