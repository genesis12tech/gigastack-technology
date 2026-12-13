<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Publishing\Models\Redirect;
use App\Domain\Publishing\Publishable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Publishes an item's draft: the only writer of `published`. The draft must validate against the
 * contract payload (so unverified case-study results cannot go live); published becomes a copy of it,
 * a numbered content revision is appended and the publish is logged. A changed published address gets
 * a 301 from the old one. The website refreshes the item after the response.
 */
final class PublishContent
{
    public function __construct(private readonly RevalidateFrontend $revalidate) {}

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

        $moved = DB::transaction(function () use ($item, $by, $draft, $oldPath): bool {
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
            if ($moved) {
                $this->redirect($oldPath, $newPath);
            }

            activity()->performedOn($item)->causedBy($by)->event('published')
                ->withProperties(['revision' => $revision, ...($moved ? ['from' => $oldPath, 'to' => $newPath] : [])])
                ->log('Published');

            return $moved;
        });

        $this->revalidate->afterResponse(array_values(array_unique([...$oldTags, ...$item->cacheTags(), ...($moved ? ['redirects'] : [])])));
    }

    /**
     * A 301 from the old address. Redirects that pointed at the old address now point at the new one (no
     * chains), and one from the new address is dropped (no loops).
     */
    private function redirect(string $from, string $to): void
    {
        Redirect::query()->where('to_path', $from)->update(['to_path' => $to]);
        Redirect::query()->where('from_path', $to)->delete();
        Redirect::query()->updateOrCreate(['from_path' => $from], ['to_path' => $to, 'type' => 301]);
    }
}
