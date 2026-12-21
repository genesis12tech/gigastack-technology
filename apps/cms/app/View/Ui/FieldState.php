<?php

namespace App\View\Ui;

use Illuminate\Support\HtmlString;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * What <x-ui.field> and the control inside it agree on: the error to show, the ids the control is
 * described by, and the character count. Both compute it from the field's props (the control reads them
 * with @aware), so they never disagree.
 */
final class FieldState
{
    /**
     * The explicit error, else the first validation error for the field's name.
     */
    public static function error(?string $error, ?string $name, ViewErrorBag|MessageBag|null $errors): ?string
    {
        if ($error !== null && $error !== '') {
            return $error;
        }

        if ($name === null || $errors === null) {
            return null;
        }

        $message = $errors->first($name);

        return $message === '' ? null : $message;
    }

    /**
     * The ids for aria-describedby, in reading order: error, hint, counter.
     */
    public static function describedBy(?string $for, ?string $error, ?string $hint, ?int $max): ?string
    {
        if ($for === null) {
            return null;
        }

        $ids = array_filter([
            $error !== null ? "{$for}-err" : null,
            $hint !== null && $hint !== '' ? "{$for}-hint" : null,
            $max !== null ? "{$for}-count" : null,
        ]);

        return $ids === [] ? null : implode(' ', $ids);
    }

    /**
     * Characters, not bytes, as a person counts them.
     */
    public static function count(?string $value): int
    {
        return mb_strlen($value ?? '');
    }

    /**
     * The control's attributes in a fixed order: id, type, what the caller passed (value, placeholder,
     * wire:model…), then required and the ARIA wiring.
     *
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $passed
     */
    public static function controlAttributes(array $first, array $passed, bool $required, ?string $error, ?string $describedBy): HtmlString
    {
        return Attributes::render($first + $passed + [
            'required' => $required,
            'aria-invalid' => $error !== null ? 'true' : null,
            'aria-describedby' => $describedBy,
        ]);
    }
}
