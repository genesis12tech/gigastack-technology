<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Publishing\Publishable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Takes an item off the website (reference/cms unpublish-confirm: "its link will show ‘page not found’").
 * The draft stays, so it can be published again; revisions are kept. Logged, and refreshed on the website.
 */
final class UnpublishContent
{
    public function __construct(private readonly RevalidateFrontend $revalidate) {}

    public function handle(Model&Publishable $item, User $by): void
    {
        $item->forceFill([
            'status' => ContentStatus::Draft,
            'published' => null,
            'published_at' => null,
            'published_by' => null,
        ])->save();

        activity()->performedOn($item)->causedBy($by)->event('unpublished')->log('Unpublished');

        $this->revalidate->afterResponse($item->cacheTags());
    }
}
