<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Publishing\Publishable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Takes an item off the website (reference/cms unpublish-confirm: "its link will show ‘page not found’").
 * The draft stays, so it can be published again; revisions are kept. Logged, and refreshed on the website
 * with every page that links to it, since those now leave the link out (LinkingPageTags).
 */
final class UnpublishContent
{
    public function __construct(
        private readonly RevalidateFrontend $revalidate,
        private readonly SyncMediaUsages $usages,
        private readonly LinkingPageTags $linkingPages,
    ) {}

    public function handle(Model&Publishable $item, User $by): void
    {
        DB::transaction(function () use ($item): void {
            $item->forceFill([
                'status' => ContentStatus::Draft,
                'published' => null,
                'published_at' => null,
                'published_by' => null,
            ])->save();
            $this->usages->handle($item);
        });

        activity()->performedOn($item)->causedBy($by)->event('unpublished')->log('Unpublished');

        $this->revalidate->afterResponse(array_values(array_unique([...$item->cacheTags(), ...$this->linkingPages->handle($item)])));
    }
}
