{{-- reference/cms textarea: the .input frame stretched to the textarea's minimum height. --}}
@props(['id' => null, 'rows' => 4, 'value' => null])
@aware(['for' => null, 'name' => null, 'hint' => null, 'error' => null, 'required' => false, 'max' => null, 'limit' => null])
{{-- @aware comes after @props: @props unsets a variable that shares a passed attribute's name (name, required). --}}
@php
    $message = \App\View\Ui\FieldState::error($error, $name, $errors ?? null);
    $control = \App\View\Ui\FieldState::controlAttributes(['id' => $id ?? $for, 'rows' => $rows], $attributes->except('class')->getAttributes(), (bool) $required, $message, \App\View\Ui\FieldState::describedBy($for, $message ?? ($limit ? '' : null), $hint, $max === null ? null : (int) $max));
@endphp
<label class="{{ trim('input textarea'.($message !== null ? ' is-error' : '').' '.$attributes->get('class', '')) }}"><textarea {{ $control }}>{{ $value }}</textarea>@if ($message !== null || $limit)<x-icon name="circle-alert" class="icon err-icon" />@endif</label>
