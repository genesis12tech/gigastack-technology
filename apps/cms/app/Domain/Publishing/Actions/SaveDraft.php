<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Saves the editor's draft. Nothing changes on the website until Publish; the list columns (title)
 * follow the draft so lists show what editors are working on. Where the draft uses library images is recorded (FR-C08).
 */
final class SaveDraft
{
    public function __construct(private readonly SyncMediaUsages $usages) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(Model&Publishable $item, array $payload): void
    {
        DB::transaction(function () use ($item, $payload): void {
            $item->forceFill([...$item->draftColumns($payload), 'draft' => $payload])->save();
            $this->usages->handle($item);
        });
    }
}
