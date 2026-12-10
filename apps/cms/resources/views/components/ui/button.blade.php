{{--
| reference/cms buttons: primary, secondary, ghost (repeater remove), danger, icon (top bar, pager, dialog
| close); sm for compact actions. A button is type="button" unless told otherwise; href makes it a link.
--}}
@props(['variant' => 'primary', 'size' => null, 'icon' => null, 'label' => null, 'href' => null, 'type' => 'button'])
@php
    if (! in_array($variant, ['primary', 'secondary', 'ghost', 'danger', 'icon'], true)) {
        throw new InvalidArgumentException("Unknown button variant [{$variant}]: reference/cms has primary, secondary, ghost, danger and icon.");
    }
    $classes = trim('btn btn-'.$variant.($size === 'sm' ? ' btn-sm' : '').' '.$attributes->get('class', ''));
    $text = trim((string) $slot);
    $rest = \App\View\Ui\Attributes::render($attributes->except('class')->getAttributes());
@endphp
@if ($href !== null)<a class="{{ $classes }}" href="{{ $href }}"@if ($label) aria-label="{{ $label }}"@endif{{ $rest->isNotEmpty() ? ' ' : '' }}{{ $rest }}>@else<button class="{{ $classes }}" type="{{ $type }}"@if ($label) aria-label="{{ $label }}"@endif{{ $rest->isNotEmpty() ? ' ' : '' }}{{ $rest }}>@endif
@if ($icon)<x-icon :name="$icon" :class="$variant === 'icon' ? 'icon' : 'icon-sm'" />@endif{{ $icon && $text !== '' ? ' ' : '' }}{{ $slot }}@if ($href !== null)</a>@else</button>@endif
