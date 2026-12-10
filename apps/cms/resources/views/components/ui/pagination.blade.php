{{--
| reference/cms table foot: "Showing 1–8 of 48 leads" and the pager. Pages move through Livewire's
| WithPagination (previousPage, gotoPage, nextPage); long runs collapse to 1 … 9 10 11 … 20.
--}}
@props(['paginator', 'noun' => null])
@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $paginator */
    $current = $paginator->currentPage();
    $last = max(1, $paginator->lastPage());
    $suffix = $noun ? ' '.$noun : '';
    $showing = $paginator->total() === 0
        ? 'Showing 0'.$suffix
        : 'Showing '.$paginator->firstItem().'–'.$paginator->lastItem().' of '.$paginator->total().$suffix;
    $pageArg = $paginator->getPageName() === 'page' ? '' : ", '".$paginator->getPageName()."'";
    $numbers = $last <= 7 ? range(1, $last) : array_values(array_unique(array_filter([1, $current - 1, $current, $current + 1, $last], fn ($n) => $n >= 1 && $n <= $last)));
    sort($numbers);
@endphp
<div class="table-foot"><span>{{ $showing }}</span><div class="pager"><button class="btn btn-icon" type="button" aria-label="Previous page"@if ($current <= 1) disabled{{ '' }}@else wire:click="{{ $pageArg === '' ? 'previousPage' : 'previousPage('.ltrim($pageArg, ', ').')' }}"@endif><x-icon name="chevrons-left" class="icon-sm" /></button>@foreach ($numbers as $index => $number)@if ($index > 0 && $number - $numbers[$index - 1] > 1)<span aria-hidden="true">…</span>@endif{{ '' }}@if ($number === $current)<button class="btn btn-icon is-current" type="button" aria-current="page">{{ $number }}</button>@else<button class="btn btn-icon" type="button" wire:click="gotoPage({{ $number }}{{ $pageArg }})">{{ $number }}</button>@endif{{ '' }}@endforeach<button class="btn btn-icon" type="button" aria-label="Next page"@if ($current >= $last) disabled{{ '' }}@else wire:click="{{ $pageArg === '' ? 'nextPage' : 'nextPage('.ltrim($pageArg, ', ').')' }}"@endif><x-icon name="chevrons-right" class="icon-sm" /></button></div></div>
