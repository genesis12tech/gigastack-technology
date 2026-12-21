<?php

namespace App\Http\Resources\Api;

use App\Domain\Publishing\Models\Redirect;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Redirect $resource
 */
final class RedirectResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array{from: string, to: string, type: int}
     */
    public function toArray(Request $request): array
    {
        return ['from' => $this->resource->from_path, 'to' => $this->resource->to_path, 'type' => $this->resource->type];
    }
}
