{{--
| reference/cms alert: info and warning are polite statuses; an error interrupts (role="alert") and can take
| focus, as the validation summary does. Title in bold, then `text` or the slot (a list of links, say).
--}}
@props(['type' => 'info', 'title' => null, 'text' => null])
@php
    $icons = ['info' => 'info', 'warning' => 'triangle-alert', 'error' => 'circle-alert'];
    if (! isset($icons[$type])) {
        throw new InvalidArgumentException("Unknown alert type [{$type}]: reference/cms has info, warning and error.");
    }
    $rest = \App\View\Ui\Attributes::render(['role' => $type === 'error' ? 'alert' : 'status', 'tabindex' => $type === 'error' ? '-1' : null] + $attributes->except('class')->getAttributes());
@endphp
<div class="{{ trim('alert alert-'.$type.' '.$attributes->get('class', '')) }}" {{ $rest }}><x-icon :name="$icons[$type]" /><div class="alert-body">@if ($title)<strong>{{ $title }}</strong>@endif{{ '' }}@if ($text)<span>{{ $text }}</span>@endif{{ $slot }}</div></div>
