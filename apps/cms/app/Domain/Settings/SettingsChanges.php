<?php

namespace App\Domain\Settings;

use Illuminate\Support\Arr;

/**
 * What changed between two versions of the settings, by dotted key, for the activity log. Custom
 * scripts and CSS are logged as changed without their content.
 */
final class SettingsChanges
{
    public const array REDACTED = ['integr.head', 'integr.body', 'adv.css'];

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{old: mixed, new: mixed, redacted?: true}>
     */
    public static function between(array $before, array $after): array
    {
        $old = Arr::dot($before);
        $new = Arr::dot($after);
        $changes = [];

        foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $key) {
            $from = $old[$key] ?? null;
            $to = $new[$key] ?? null;
            if ($from === $to) {
                continue;
            }
            $changes[(string) $key] = in_array($key, self::REDACTED, true)
                ? ['old' => null, 'new' => null, 'redacted' => true]
                : ['old' => $from, 'new' => $to];
        }
        ksort($changes);

        return $changes;
    }
}
