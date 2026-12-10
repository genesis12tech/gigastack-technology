<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Publishing\Publishable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Publishes an item's draft: the only writer of `published`. The draft must validate against the
 * contract payload (so unverified case-study results cannot go live); published becomes a copy of
 * it and a numbered content revision is appended. Website revalidation is added with the editors (C3).
 */
final class PublishContent
{
    /**
     * @throws ValidationException
     */
    public function handle(Model&Publishable $item, User $by): void
    {
        /** @var array<string, mixed> $draft */
        $draft = $item->getAttribute('draft');
        $item->payloadClass()::validate($draft);

        DB::transaction(function () use ($item, $by, $draft): void {
            $revision = (int) $item->revisions()->max('revision') + 1;

            $item->forceFill([
                'status' => ContentStatus::Published,
                'published' => $draft,
                'published_at' => now(),
                'published_by' => $by->getKey(),
            ])->save();

            $item->revisions()->create([
                'revision' => $revision,
                'payload' => $draft,
                'published_by' => $by->getKey(),
            ]);
        });
    }
}
