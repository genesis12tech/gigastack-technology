<?php

namespace App\Http\Resources\Api;

use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A published content item, served as its stored `published` payload unchanged.
 *
 * @property Model&Publishable $resource
 */
final class PublishedPayloadResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array<string, mixed> $published */
        $published = $this->resource->getAttribute('published') ?? [];

        return $published;
    }
}
