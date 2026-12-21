<?php

namespace App\Http\Controllers\Api;

use App\Domain\Content\Models\Page;
use App\Domain\Publishing\PayloadModels;
use App\Domain\Publishing\PreviewUrl;
use App\Http\Problem;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /preview/{type}/{id}: the draft of one item, behind the signed ten-minute link from the CMS Preview
 * button (FR-A03). Never cached.
 */
final class PreviewController
{
    private const array PREVIEWABLE_PAGES = ['home', 'about', 'contact'];

    public function __invoke(Request $request, PreviewUrl $previews, string $type, string $id): JsonResponse
    {
        $expires = $request->query('expires');
        $signature = $request->query('signature');

        if (! is_string($expires) || filter_var($expires, FILTER_VALIDATE_INT) === false
            || ! is_string($signature) || $signature === ''
            || ! $previews->isValid($type, $id, (int) $expires, $signature)) {
            return $this->noStore(Problem::response(403, Problem::TYPE_BASE.'forbidden', 'Forbidden', 'This preview link is invalid or has expired.'));
        }

        $model = Relation::getMorphedModel($type);
        $item = is_string($model) && in_array($model, PayloadModels::ALL, true) ? $model::query()->find($id) : null;

        if ($item === null
            || ($item instanceof Page && ! in_array($item->key, self::PREVIEWABLE_PAGES, true))) {
            return $this->noStore(Problem::response(404, Problem::TYPE_BASE.'not-found', 'Not found', 'Nothing to preview at this address.'));
        }

        return $this->noStore(new JsonResponse($item->getAttribute('draft') ?? (object) []));
    }

    private function noStore(JsonResponse $response): JsonResponse
    {
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
