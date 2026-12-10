{{-- reference/cms dashboard and dashboard-content-editor. The cards and live counts arrive in C2 step 6. --}}
@php
    $user = auth()->user();
    $hour = now()->setTimezone(config('app.display_timezone'))->hour;
    $greeting = match (true) {
        $hour < 12 => 'Good morning',
        $hour < 17 => 'Good afternoon',
        default => 'Good evening',
    };
@endphp
<x-layouts.admin title="Dashboard · Gigastack Technology CMS">
      <div class="page-head">
        <div class="stack">
          <span class="eyebrow">Dashboard</span>
          <h1 class="h2">{{ $greeting }}, {{ $user->firstName() }}</h1>
          <p class="muted small">{{ $user->cmsRole()?->label() }} · choose where to start.</p>
        </div>
      </div>
</x-layouts.admin>
