<?php

namespace App\Support;

use App\Models\User;
use Spatie\Activitylog\Models\Activity;

/**
 * The Activity panel on the user form (reference/cms user-edit): what happened to the account, newest first,
 * dated in India ("3 Sep 2026, 14:05").
 */
final class UserActivity
{
    /**
     * @return list<array{text: string, when: string}>
     */
    public static function for(User $user): array
    {
        $tz = (string) config('app.display_timezone');

        return array_values(Activity::query()
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->getKey())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (Activity $entry): array => [
                'text' => (string) $entry->description,
                'when' => $entry->created_at?->copy()->setTimezone($tz)->format('j M Y, H:i') ?? '',
            ])
            ->all());
    }
}
