{{-- reference/cms select: the .input frame with a native select and the chevron. Options as value => label, or a slot. --}}
@props(['id' => null, 'options' => [], 'value' => null])
@aware(['for' => null, 'name' => null, 'hint' => null, 'error' => null, 'required' => false])
{{-- @aware comes after @props: @props unsets a variable that shares a passed attribute's name (name, required). --}}
@php
    $message = \App\View\Ui\FieldState::error($error, $name, $errors ?? null);
    $control = \App\View\Ui\FieldState::controlAttributes(['id' => $id ?? $for], $attributes->except('class')->getAttributes(), (bool) $required, $message, \App\View\Ui\FieldState::describedBy($for, $message, $hint, null));
@endphp
<label class="{{ trim('input select'.($message !== null ? ' is-error' : '').' '.$attributes->get('class', '')) }}"><select {{ $control }}>@forelse ($options as $optionValue => $optionLabel)<option value="{{ $optionValue }}"@if ($value !== null && (string) $optionValue === (string) $value) selected{{ '' }}@endif>{{ $optionLabel }}</option>@empty{{ $slot }}@endforelse</select><x-icon name="chevron-down" /></label>
