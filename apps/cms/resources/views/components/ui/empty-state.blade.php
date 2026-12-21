{{-- reference/cms empty state (list empty, no rows to export): icon badge, heading, one line, then any actions. --}}
@props(['icon' => 'file-text', 'title', 'text' => null])
<div class="empty-state"><div class="icon-badge"><x-icon :name="$icon" class="icon-xl" /></div><h2 class="h4">{{ $title }}</h2>@if ($text)<p class="muted">{{ $text }}</p>@endif{{ $slot }}</div>
