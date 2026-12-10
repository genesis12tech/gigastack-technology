<?php

namespace App\View\Ui;

use Illuminate\Support\HtmlString;

/**
 * Renders HTML attributes the way reference/cms writes them: boolean attributes bare (`required`,
 * `checked`, `disabled`), false and null left out, values escaped. Laravel's attribute bag writes
 * `required="required"` instead.
 */
final class Attributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function render(array $attributes): HtmlString
    {
        $parts = [];

        foreach ($attributes as $key => $value) {
            if ($value === null || $value === false) {
                continue;
            }

            $parts[] = $value === true ? e($key) : e($key).'="'.e(is_scalar($value) ? (string) $value : '').'"';
        }

        return new HtmlString(implode(' ', $parts));
    }
}
