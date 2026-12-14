<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Publishing\Publishable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * A published service moved to a new address (its slug changed). Every sub-service address contains the
 * service's, so each published sub-service gets a 301 too, and the addresses stored inside content payloads
 * (the service's own links, sub-service breadcrumbs and section links, homepage service cards, case-study
 * service links…) are rewritten in both draft and published. Called by PublishContent inside its
 * transaction; returns the cache tags of every item it changed.
 *
 * Navigation, the sitemap and the services list are built from model slugs by the API (C8), not stored.
 */
final class MoveServiceAddress
{
    /** @var list<class-string<Model&Publishable>> */
    private const array PAYLOAD_MODELS = [Page::class, LegalPage::class, Service::class, SubService::class, CaseStudy::class, Insight::class];

    public function __construct(private readonly RecordRedirect $redirect) {}

    /**
     * @return list<string> cache tags of the items whose stored addresses changed
     */
    public function handle(Service $service, string $from, string $to, User $by): array
    {
        $service->unsetRelation('subServices');
        $redirected = [];
        foreach ($service->subServices as $subService) {
            if ($subService->isPublished()) {
                $this->redirect->handle($from.'/'.$subService->slug, $to.'/'.$subService->slug);
                $redirected[] = $subService->slug;
            }
        }

        $tags = [];
        $rewritten = 0;
        foreach (self::PAYLOAD_MODELS as $model) {
            foreach ($model::query()->lazyById() as $item) {
                $changes = [];
                foreach (['draft', 'published'] as $column) {
                    $payload = $item->getAttribute($column);
                    if (is_array($payload)) {
                        $moved = self::moveAddresses($payload, $from, $to);
                        if ($moved !== $payload) {
                            $changes[$column] = $moved;
                        }
                    }
                }

                if ($changes !== []) {
                    $item->forceFill($changes)->save();
                    $tags = [...$tags, ...$item->cacheTags()];
                    $rewritten++;
                }
            }
        }

        activity()->performedOn($service)->causedBy($by)->event('moved')
            ->withProperties(['from' => $from, 'to' => $to, 'redirected_sub_services' => $redirected, 'payloads_rewritten' => $rewritten])
            ->log('Moved service address');

        return array_values(array_unique($tags));
    }

    /**
     * Every string that is the old address, or an address under it (/old/…, /old#…), now starts with the
     * new one. /services/web-design-x is a different address and is left alone.
     */
    public static function moveAddresses(mixed $value, string $from, string $to): mixed
    {
        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => self::moveAddresses($item, $from, $to), $value);
        }

        if (is_string($value) && ($value === $from || str_starts_with($value, $from.'/') || str_starts_with($value, $from.'#'))) {
            return $to.substr($value, strlen($from));
        }

        return $value;
    }
}
