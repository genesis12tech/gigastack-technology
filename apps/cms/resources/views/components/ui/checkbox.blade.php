{{-- reference/cms check row (case study results "Verified by client"): a real checkbox, drawn by the .checkbox box. --}}
@props(['id'])
<label class="check-row"><input {{ \App\View\Ui\Attributes::render(['type' => 'checkbox', 'class' => 'checkbox-input', 'id' => $id] + $attributes->getAttributes()) }}><span class="checkbox" aria-hidden="true"><x-icon name="check" class="icon-sm" /></span> {{ $slot }}</label>
