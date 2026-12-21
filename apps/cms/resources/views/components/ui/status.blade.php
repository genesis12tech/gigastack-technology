{{--
| reference/cms status pill. Takes a status enum (ContentStatus, LeadStatus: its value is the colour, its
| label() the text) or a user status name: enabled, disabled, invited.
--}}
@props(['status'])
@php
    $labels = ['draft' => 'Draft', 'published' => 'Published', 'new' => 'New', 'progress' => 'In Progress', 'qualified' => 'Qualified', 'closed' => 'Closed', 'enabled' => 'Enabled', 'disabled' => 'Disabled', 'invited' => 'Invited'];
    $value = $status instanceof \BackedEnum ? (string) $status->value : (string) $status;
    if (! isset($labels[$value])) {
        throw new InvalidArgumentException("Unknown status [{$value}]: reference/cms has a colour for ".implode(', ', array_keys($labels)).'.');
    }
    $label = $status instanceof \BackedEnum && method_exists($status, 'label') ? $status->label() : $labels[$value];
@endphp
<span class="status status-{{ $value }}">{{ $label }}</span>
