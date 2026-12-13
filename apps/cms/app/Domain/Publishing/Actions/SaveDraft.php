<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;

/**
 * Saves the editor's draft. Nothing changes on the website until Publish; the list columns (title)
 * follow the draft so lists show what editors are working on.
 */
final class SaveDraft
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(Model&Publishable $item, array $payload): void
    {
        $item->forceFill([...$item->draftColumns($payload), 'draft' => $payload])->save();
    }
}
