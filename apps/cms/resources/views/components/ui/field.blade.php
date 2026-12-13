{{--
| reference/cms field: label (+ required mark), the control, then error, hint and character counter. The
| control reads these props with @aware to wire aria-invalid and aria-describedby. `name` takes the error
| from the validation bag; `value` seeds the counter, which then follows typing. `limit` is the message shown
| (with the frame in its error state) as soon as the text goes over `max`, as the reference SEO panel does.
--}}
@props(['for' => null, 'label' => null, 'name' => null, 'hint' => null, 'error' => null, 'required' => false, 'full' => false, 'max' => null, 'value' => null, 'limit' => null])
@php
    $message = \App\View\Ui\FieldState::error($error, $name, $errors ?? null);
    $count = \App\View\Ui\FieldState::count($value);
    $max = $max === null ? null : (int) $max;
@endphp
<div class="field{{ $full ? ' field-full' : '' }}"@if ($max !== null) x-data="{ count: {{ $count }} }" x-on:input="count = [...$event.target.value].length"@endif{{ '' }}@if ($max !== null && $limit) x-effect="$el.querySelector('.input')?.classList.toggle('is-error', {{ $message !== null ? 'true' : 'false' }} || count > {{ $max }})"@endif>@if ($label)<label class="label" for="{{ $for }}">{{ $label }}@if ($required) <span class="req" aria-hidden="true">*</span>@endif</label>@endif{{ $slot }}@if ($message !== null)<span class="error-text" id="{{ $for }}-err"><x-icon name="circle-alert" class="icon-sm" /> {{ $message }}</span>@elseif ($max !== null && $limit)<span class="error-text" id="{{ $for }}-err" x-show="count > {{ $max }}"@if ($count <= $max) style="display:none"@endif><x-icon name="circle-alert" class="icon-sm" /> {{ $limit }}</span>@endif{{ '' }}@if ($hint)<span class="hint" id="{{ $for }}-hint">{{ $hint }}</span>@endif{{ '' }}@if ($max !== null)<div class="counter-row"><span class="counter{{ $count > $max ? ' is-error' : '' }}" id="{{ $for }}-count" x-bind:class="{ 'is-error': count > {{ $max }} }"><x-icon name="circle-alert" class="icon-sm" /><span class="count-num" x-text="count + ' / {{ $max }}'">{{ $count }} / {{ $max }}</span></span></div>@endif</div>
