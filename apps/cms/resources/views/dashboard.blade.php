{{-- reference/cms dashboard and dashboard-content-editor: the greeting, then one card per permitted area (FR-C02). --}}
@php
    $user = auth()->user();
    $hour = now()->setTimezone(config('app.display_timezone'))->hour;
    $greeting = match (true) {
        $hour < 12 => 'Good morning',
        $hour < 17 => 'Good afternoon',
        default => 'Good evening',
    };
    $cards = app(\App\Support\DashboardCards::class)->for($user);
@endphp
<x-layouts.admin title="Dashboard · Gigastack Technology CMS">
      <div class="page-head">
        <div class="stack">
          <span class="eyebrow">Dashboard</span>
          <h1 class="h2">{{ $greeting }}, {{ $user->firstName() }}</h1>
          <p class="muted small">{{ $user->cmsRole()?->label() }} · choose where to start.</p>
        </div>
      </div>
      <div class="grid-4">
@foreach ($cards as $card)
        <article class="card task-card"><div class="task-head"><span class="icon-badge"><x-icon :name="$card['icon']" /></span>@if ($card['badge'] > 0)<span class="count" aria-label="{{ $card['badge'] }} {{ Str::plural('new lead', $card['badge']) }}">{{ $card['badge'] }}</span>@endif</div><h2 class="h4">{{ $card['title'] }}</h2><p><span class="kpi-num">{{ $card['count'] }}</span> <span class="small muted">{{ $card['unit'] }}</span></p><a class="link" href="{{ $card['href'] }}">Open <x-icon name="arrow-right" class="icon-sm arrow" /></a></article>
@endforeach
      </div>
</x-layouts.admin>
