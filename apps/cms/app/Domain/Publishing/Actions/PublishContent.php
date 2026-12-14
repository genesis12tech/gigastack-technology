<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\Service;
use App\Domain\Publishing\Publishable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Publishes an item's draft: the only writer of `published`. The draft must validate against the
 * contract payload (so unverified case-study results cannot go live); published becomes a copy of it,
 * a numbered content revision is appended and the publish is logged. A changed published address gets
 * a 301 from the old one; a service that moves takes its sub-services and the addresses stored in other
 * payloads with it (MoveServiceAddress). The website refreshes the item after the response.
 */
final class PublishContent
{
    public function __construct(
        private readonly RevalidateFrontend $revalidate,
        private readonly RecordRedirect $redirect,
        private readonly MoveServiceAddress $moveService,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Model&Publishable $item, User $by): void
    {
        /** @var array<string, mixed> $draft */
        $draft = $item->getAttribute('draft');
        $item->payloadClass()::validate($draft);

        $oldPath = $item->isPublished() ? $item->websitePath() : null;
        $oldTags = $item->isPublished() ? $item->cacheTags() : [];

        /** @var list<string> $movedTags */
        $movedTags = DB::transaction(function () use ($item, $by, $draft, $oldPath): array {
            $revision = (int) $item->revisions()->max('revision') + 1;

            $item->forceFill([
                ...$item->draftColumns($draft),
                ...(array_key_exists('slug', $item->getAttributes()) && is_string($draft['slug'] ?? null) ? ['slug' => $draft['slug']] : []),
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

            $newPath = $item->websitePath();
            $moved = $oldPath !== null && $oldPath !== $newPath;
            $tags = [];
            if ($moved) {
                $this->redirect->handle($oldPath, $newPath);
                $tags = ['redirects', ...($item instanceof Service ? $this->moveService->handle($item, $oldPath, $newPath, $by) : [])];
            }

            activity()->performedOn($item)->causedBy($by)->event('published')
                ->withProperties(['revision' => $revision, ...($moved ? ['from' => $oldPath, 'to' => $newPath] : [])])
                ->log('Published');

            return $tags;
        });

        $this->revalidate->afterResponse(array_values(array_unique([...$oldTags, ...$item->cacheTags(), ...$movedTags])));
    }
}
