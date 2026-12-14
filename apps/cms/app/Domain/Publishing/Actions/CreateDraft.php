<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Publishing\Publishable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Creates a new item from its first saved draft (FR-C10: new items save as Draft until published). Nothing
 * is live yet, so the columns the website files it under (slug, parent, layout, topic) are set from the
 * draft straight away; later changes to them move with publishing. New services and sub-services go last
 * in their menu.
 */
final class CreateDraft
{
    public function __construct(private readonly SyncMediaUsages $usages) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(Model&Publishable $item, array $payload, User $by): void
    {
        DB::transaction(function () use ($item, $payload, $by): void {
            $item->forceFill([
                'slug' => $payload['slug'] ?? null,
                'status' => ContentStatus::Draft,
                ...$item->draftColumns($payload),
                ...$item->publishColumns($payload),
                'draft' => $payload,
            ]);

            if ($item instanceof Service) {
                $item->setAttribute('position', (int) Service::query()->max('position') + 1);
            }
            if ($item instanceof SubService) {
                $item->setAttribute('position', (int) SubService::query()->where('service_id', $item->getAttribute('service_id'))->max('position') + 1);
            }

            $item->save();
            $this->usages->handle($item);

            activity()->performedOn($item)->causedBy($by)->event('created')->log('Created draft');
        });
    }
}
