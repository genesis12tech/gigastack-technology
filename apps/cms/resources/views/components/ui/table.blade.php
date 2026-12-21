{{--
| reference/cms list table (pages list, lead inbox). `actions` adds the screen-reader-only Actions heading.
| `loading` (the message to announce) shows skeleton rows (lead inbox loading); `is-empty` shows the empty
| row across every column.
--}}
@props(['columns' => [], 'actions' => false, 'empty' => null, 'isEmpty' => false, 'loading' => null, 'skeletonRows' => 5])
@php
    $span = count($columns) + ($actions ? 1 : 0);
    $sizes = ['sm', 'lg', 'md'];
    $rest = \App\View\Ui\Attributes::render(array_filter(['aria-busy' => $loading !== null ? 'true' : null, 'aria-label' => $loading] + $attributes->getAttributes(), fn ($value) => $value !== null));
@endphp
@if ($loading !== null)<p class="sr-only" role="status">{{ $loading }}</p>@endif<table class="table"{{ $rest->isNotEmpty() ? ' ' : '' }}{{ $rest }}><thead><tr>@foreach ($columns as $column)<th>{{ $column }}</th>@endforeach{{ '' }}@if ($actions)<th><span class="sr-only">Actions</span></th>@endif</tr></thead><tbody>@if ($loading !== null)@for ($row = 0; $row < $skeletonRows; $row++)<tr class="skeleton-row" aria-hidden="true">@for ($cell = 0; $cell < $span; $cell++)<td><span class="skeleton skeleton-{{ $sizes[$cell % 3] }}"></span></td>@endfor</tr>@endfor{{ '' }}@elseif ($isEmpty)<tr class="empty-row"><td colspan="{{ $span }}">{{ $empty }}</td></tr>@else{{ $slot }}@endif</tbody></table>
