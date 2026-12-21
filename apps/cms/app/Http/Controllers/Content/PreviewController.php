<?php

namespace App\Http\Controllers\Content;

use App\Domain\Publishing\PreviewUrl;
use App\Domain\Publishing\Publishable;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The editor's Preview: signs a fresh 10-minute link to the website's draft mode, so the link opened from
 * the editor never expires while the editor stays open.
 */
final class PreviewController extends Controller
{
    public function __invoke(string $type, string $id, PreviewUrl $preview): RedirectResponse
    {
        $class = Relation::getMorphedModel($type);
        abort_unless($class !== null && is_subclass_of($class, Publishable::class), 404);

        /** @var Model&Publishable $item */
        $item = $class::query()->findOrFail($id);
        Gate::authorize('view', $item);

        return redirect()->away($preview->to($item->previewType(), (string) $item->getKey()));
    }
}
