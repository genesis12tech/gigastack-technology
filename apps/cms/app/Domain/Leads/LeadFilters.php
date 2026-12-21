<?php

namespace App\Domain\Leads;

use App\Domain\Leads\Enums\LeadService;
use App\Domain\Leads\Enums\LeadStatus;
use App\Domain\Leads\Models\Lead;
use Illuminate\Database\Eloquent\Builder;

/**
 * The lead inbox filters (reference/cms lead-inbox, FR-C12): status, period, service and search. The
 * inbox, the export count and the CSV all filter through this one object, so an export is exactly what
 * the inbox shows (FR-C13). Unknown values fall back to the defaults.
 */
final class LeadFilters
{
    public const string DEFAULT_PERIOD = '30';

    /** The date range menu, as the reference words it. */
    public const array PERIODS = ['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', '0' => 'All time'];

    private function __construct(
        public readonly string $status,
        public readonly string $period,
        public readonly string $service,
        public readonly string $q,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        $value = fn (string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';

        return new self(
            LeadStatus::tryFrom($value('status')) !== null ? $value('status') : '',
            array_key_exists($value('period'), self::PERIODS) ? $value('period') : self::DEFAULT_PERIOD,
            LeadService::tryFrom($value('service')) !== null ? $value('service') : '',
            $value('q'),
        );
    }

    /**
     * @param  Builder<Lead>  $query
     * @return Builder<Lead>
     */
    public function apply(Builder $query): Builder
    {
        return $query
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->period !== '0', fn (Builder $query) => $query->where('created_at', '>=', now()->subDays((int) $this->period)))
            ->when($this->service !== '', fn (Builder $query) => $query->where('service', $this->service))
            ->when($this->q !== '', function (Builder $query): void {
                $term = '%'.addcslashes($this->q, '%_\\').'%';
                $query->where(fn (Builder $query) => $query->where('name', 'like', $term)->orWhere('company', 'like', $term)->orWhere('reference', 'like', $term));
            })
            ->orderByDesc('created_at')
            ->orderByDesc('reference');
    }

    /**
     * The filters as the export dialog's chips ("Filters applied").
     *
     * @return list<string>
     */
    public function chips(): array
    {
        return array_values(array_filter([
            $this->status !== '' ? 'Status: '.LeadStatus::from($this->status)->label() : null,
            self::PERIODS[$this->period],
            $this->service !== '' ? 'Service: '.LeadService::from($this->service)->label() : null,
            $this->q !== '' ? 'Search: '.$this->q : null,
        ]));
    }

    /**
     * The filters that differ from the defaults, for an address.
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        return array_filter(
            ['status' => $this->status, 'period' => $this->period === self::DEFAULT_PERIOD ? '' : $this->period, 'service' => $this->service, 'q' => $this->q],
            fn (string $value): bool => $value !== '',
        );
    }
}
