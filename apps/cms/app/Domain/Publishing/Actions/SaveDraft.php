<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\MediaReferences;
use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Saves the editor's draft. Nothing changes on the website until Publish; the list columns (title)
 * follow the draft so lists show what editors are working on. Library images are saved as they are now
 * (the WebP sizes made since the editor chose one), keeping their alt text, and where the draft uses them
 * is recorded (FR-C08).
 */
final class SaveDraft
{
    public function __construct(private readonly SyncMediaUsages $usages) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(Model&Publishable $item, array $payload): void
    {
        $payload = MediaReferences::replace($payload, fn (array $media): array => MediaAsset::findByUrl((string) $media['url'])
            ?->toMedia(is_string($media['alt']) ? $media['alt'] : '') ?? $media);

        DB::transaction(function () use ($item, $payload): void {
            $item->forceFill([...$item->draftColumns($payload), 'draft' => $payload])->save();
            $this->usages->handle($item);
        });
    }
}
