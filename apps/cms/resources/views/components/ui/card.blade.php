{{--
| reference/cms card. With a title it is an editor section (card card-pad field-group) with its heading and
| an optional note such as the allowed count "(4–6)"; the `actions` slot sits at the heading's right.
--}}
@props(['title' => null, 'note' => null, 'pad' => false, 'required' => false])
@php
    $classes = trim('card'.($title !== null || $pad ? ' card-pad' : '').($title !== null ? ' field-group' : '').' '.$attributes->get('class', ''));
    $rest = \App\View\Ui\Attributes::render($attributes->except('class')->getAttributes());
@endphp
<section class="{{ $classes }}"{{ $rest->isNotEmpty() ? ' ' : '' }}{{ $rest }}>@if ($title !== null)<div class="field-group-head"><h2 class="h4">{{ $title }}@if ($required) <span class="req" aria-hidden="true">*</span>@endif@if ($note) <span class="optional">{{ $note }}</span>@endif</h2>{{ $actions ?? '' }}</div>@endif{{ $slot }}</section>
