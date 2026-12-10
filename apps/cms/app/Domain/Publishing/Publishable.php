<?php

namespace App\Domain\Publishing;

use App\Domain\Publishing\Models\ContentRevision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\LaravelData\Data;

/**
 * A model with draft and published payloads; implemented through HasDraftAndPublished.
 *
 * @phpstan-require-extends Model
 */
interface Publishable
{
    /**
     * @return class-string<Data>
     */
    public function payloadClass(): string;

    /**
     * @return MorphMany<ContentRevision, covariant Model>
     */
    public function revisions(): MorphMany;
}
