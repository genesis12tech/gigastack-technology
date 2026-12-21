<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\MediaReferences;
use App\Domain\Publishing\Publishable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Publishes an item's draft: the only writer of `published`. The draft must validate against the
 * contract payload (so unverified case-study results cannot go live); published becomes a copy of it,
 * a numbered content revision is appended and the publish is logged. A changed published address gets
 * a 301 from the old one, and the addresses other payloads store for it move too (a service takes its
 * sub-services with it, MoveContentAddress). The website refreshes the item after the response, with every
 * page that links to it (LinkingPageTags), since a link left out while it was off the website comes back.
 */
final class PublishContent
{
    public function __construct(
        private readonly RevalidateFrontend $revalidate,
        private readonly RecordRedirect $redirect,
        private readonly MoveContentAddress $move,
        private readonly SyncMediaUsages $usages,
        private readonly LinkingPageTags $linkingPages,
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
            $this->refuseRemovedImages($draft);
            $revision = (int) $item->revisions()->max('revision') + 1;

            $item->forceFill([
                ...$item->draftColumns($draft),
                ...$item->publishColumns($draft),
                ...(array_key_exists('slug', $item->getAttributes()) && is_string($draft['slug'] ?? null) ? ['slug' => $draft['slug']] : []),
                'status' => ContentStatus::Published,
                'published' => $draft,
                'published_at' => now(),
                'published_by' => $by->getKey(),
            ])->save();

            $this->usages->handle($item);

            $item->revisions()->create([
                'revision' => $revision,
                'payload' => $draft,
                'published_by' => $by->getKey(),
            ]);

            $item->unsetRelations();
            $newPath = $item->websitePath();
            $moved = $oldPath !== null && $oldPath !== $newPath;
            $tags = [];
            if ($moved) {
                $this->redirect->handle($oldPath, $newPath);
                $tags = ['redirects', ...$this->move->handle($item, $oldPath, $newPath, $by)];
            }

            activity()->performedOn($item)->causedBy($by)->event('published')
                ->withProperties(['revision' => $revision, ...($moved ? ['from' => $oldPath, 'to' => $newPath] : [])])
                ->log('Published');

            return $tags;
        });

        $linkingTags = $this->linkingPages->handle($item, $oldPath !== null ? [$oldPath] : []);

        $this->revalidate->afterResponse(array_values(array_unique([...$oldTags, ...$item->cacheTags(), ...$movedTags, ...$linkingTags])));
    }

    /**
     * An image removed from the library (in its Undo window, or already purged) cannot go live: its files
     * are, or will be, deleted. The images are locked until the publish commits, so a removal waits for it
     * and then sees the published use (RemoveMedia).
     *
     * @param  array<string, mixed>  $draft
     *
     * @throws ValidationException
     */
    private function refuseRemovedImages(array $draft): void
    {
        $errors = [];
        foreach (MediaReferences::find($draft) as $path => $media) {
            $url = (string) $media['url'];
            if (MediaAsset::isLibraryUrl($url) && (MediaAsset::findByUrl($url, lock: true)?->trashed() ?? true)) {
                $errors[$path] = 'The image in '.MediaReferences::label($path).' was removed. Choose another image.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
