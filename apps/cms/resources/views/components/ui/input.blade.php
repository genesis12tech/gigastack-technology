{{-- reference/cms text input: the .input frame (a label, so clicking anywhere in it focuses the input), optional leading icon. --}}
@props(['id' => null, 'type' => 'text', 'icon' => null])
@aware(['for' => null, 'name' => null, 'hint' => null, 'error' => null, 'required' => false, 'max' => null, 'limit' => null])
{{-- @aware comes after @props: @props unsets a variable that shares a passed attribute's name (name, required). --}}
@php
    $message = \App\View\Ui\FieldState::error($error, $name, $errors ?? null);
    $control = \App\View\Ui\FieldState::controlAttributes(['id' => $id ?? $for, 'type' => $type], $attributes->except('class')->getAttributes(), (bool) $required, $message, \App\View\Ui\FieldState::describedBy($for, $message ?? ($limit ? '' : null), $hint, $max === null ? null : (int) $max));
@endphp
<label class="{{ trim('input'.($message !== null ? ' is-error' : '').' '.$attributes->get('class', '')) }}">@if ($icon)<x-icon :name="$icon" />@endif<input {{ $control }}>@if ($message !== null || $limit)<x-icon name="circle-alert" class="icon err-icon" />@endif</label>
