<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\MediaReferences;
use App\Domain\Publishing\PayloadModels;
use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Brings the Media objects for a library image up to date in every payload that uses it (FR-C08): once
 * its WebP sizes exist, srcset lists them. With $fromUrl, objects pointing at that address (a website
 * image, /images/…) move to the library image. Each keeps its alt text. Draft and published are both
 * rewritten, so this is a Publishing Action; the website refreshes the published items that changed.
 */
final class RelinkMedia
{
    public function __construct(
        private readonly SyncMediaUsages $usages,
        private readonly RevalidateFrontend $revalidate,
    ) {}

    /**
     * @return int how many items changed
     */
    public function handle(MediaAsset $asset, ?string $fromUrl = null): int
    {
        $byUrl = [$asset->url() => $asset];
        if ($fromUrl !== null) {
            $byUrl[$fromUrl] = $asset;
        }

        return $this->relink($this->items($asset, $fromUrl), $byUrl);
    }

    /**
     * Moves website images to their library copies in one pass over every payload (the seeder's import).
     *
     * @param  array<string, MediaAsset>  $byUrl  website address => library image
     * @return int how many items changed
     */
    public function fromWebsite(array $byUrl): int
    {
        return $byUrl === [] ? 0 : $this->relink($this->allItems(), $byUrl);
    }

    /**
     * @param  iterable<Model&Publishable>  $items
     * @param  array<string, MediaAsset>  $byUrl
     */
    private function relink(iterable $items, array $byUrl): int
    {
        $changed = 0;
        $tags = [];

        foreach ($items as $item) {
            $publishedTags = DB::transaction(function () use ($item, $byUrl, &$changed): array {
                // Read again under a lock: an editor may have saved since the item was loaded.
                $item = $item::query()->whereKey($item->getKey())->lockForUpdate()->first();
                if (! $item instanceof Publishable) {
                    return [];
                }

                $updates = [];
                foreach (['draft', 'published'] as $column) {
                    $payload = $item->getAttribute($column);
                    if (! is_array($payload)) {
                        continue;
                    }
                    $new = MediaReferences::replace($payload, fn (array $media): array => isset($byUrl[$media['url']])
                        ? $byUrl[$media['url']]->toMedia(is_string($media['alt']) ? $media['alt'] : '')
                        : $media);
                    if ($new !== $payload) {
                        $updates[$column] = $new;
                    }
                }
                if ($updates === []) {
                    return [];
                }

                $item->forceFill($updates)->save();
                $this->usages->handle($item);
                $changed++;

                return array_key_exists('published', $updates) ? $item->cacheTags() : [];
            });

            $tags = [...$tags, ...$publishedTags];
        }

        if ($tags !== []) {
            $this->revalidate->afterResponse(array_values(array_unique($tags)));
        }

        return $changed;
    }

    /**
     * @return iterable<Model&Publishable>
     */
    private function allItems(): iterable
    {
        foreach (PayloadModels::ALL as $model) {
            yield from $model::query()->lazyById();
        }
    }

    /**
     * Every payload item when moving from a website path; otherwise the items recorded as using the image.
     *
     * @return iterable<Model&Publishable>
     */
    private function items(MediaAsset $asset, ?string $fromUrl): iterable
    {
        if ($fromUrl !== null) {
            yield from $this->allItems();

            return;
        }

        $seen = [];
        foreach ($asset->usages()->with('usable')->get() as $usage) {
            $item = $usage->usable;
            $key = $usage->usable_type.'|'.$usage->usable_id;
            if ($item instanceof Model && $item instanceof Publishable && ! isset($seen[$key])) {
                $seen[$key] = true;
                yield $item;
            }
        }
    }
}
