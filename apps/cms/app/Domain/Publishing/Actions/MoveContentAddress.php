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
 * A published item moved to a new address (its slug, or a sub-service's parent, changed). The addresses
 * stored inside content payloads (a service's own links and its sub-service cards, sub-service breadcrumbs,
 * section and related links, homepage service cards, case-study service links…) are rewritten in both draft
 * and published.
 *
 * - A service: every sub-service address contains the service's, so each published sub-service gets a 301.
 * - A sub-service that changed parent: its entries in the parent services' sub-service lists and cards move
 *   from the old parent to the new one.
 *
 * Called by PublishContent inside its transaction; returns the cache tags of every item it changed.
 * Navigation, the sitemap and the services list are built from model slugs by the API (C8), not stored.
 */
final class MoveContentAddress
{
    /** @var list<class-string<Model&Publishable>> */
    private const array PAYLOAD_MODELS = [Page::class, LegalPage::class, Service::class, SubService::class, CaseStudy::class, Insight::class];

    /** The service payload lists that hold one entry per sub-service, by address. */
    private const array SUB_SERVICE_LISTS = ['subServices', 'subServiceCards'];

    public function __construct(private readonly RecordRedirect $redirect) {}

    /**
     * @return list<string> cache tags of the items whose stored payloads changed
     */
    public function handle(Model&Publishable $item, string $from, string $to, User $by): array
    {
        $redirected = $item instanceof Service ? $this->redirectSubServices($item, $from, $to) : [];

        $tags = [];
        $rewritten = 0;
        foreach (self::PAYLOAD_MODELS as $model) {
            foreach ($model::query()->lazyById() as $other) {
                if ($this->rewrite($other, fn (array $payload): array => self::moveAddresses($payload, $from, $to))) {
                    $tags = [...$tags, ...$other->cacheTags()];
                    $rewritten++;
                }
            }
        }

        if ($item instanceof SubService) {
            $tags = [...$tags, ...$this->moveCards($item, $to)];
        }

        activity()->performedOn($item)->causedBy($by)->event('moved')
            ->withProperties(['from' => $from, 'to' => $to, 'redirected_sub_services' => $redirected, 'payloads_rewritten' => $rewritten])
            ->log('Moved address');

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

    /**
     * @return list<string> the slugs of the sub-services that got a 301
     */
    private function redirectSubServices(Service $service, string $from, string $to): array
    {
        $service->unsetRelation('subServices');
        $redirected = [];
        foreach ($service->subServices as $subService) {
            if ($subService->isPublished()) {
                $this->redirect->handle($from.'/'.$subService->slug, $to.'/'.$subService->slug);
                $redirected[] = (string) $subService->slug;
            }
        }

        return $redirected;
    }

    /**
     * A sub-service under a new parent: its entries (already at the new address) leave every other
     * service's lists and join the new parent's, after its other entries.
     *
     * @return list<string>
     */
    private function moveCards(SubService $subService, string $to): array
    {
        $tags = [];
        $taken = [];
        foreach (Service::query()->whereKeyNot($subService->service_id)->get() as $service) {
            $changed = $this->rewrite($service, function (array $payload) use ($to, &$taken): array {
                foreach (self::SUB_SERVICE_LISTS as $list) {
                    $kept = [];
                    foreach (is_array($payload[$list] ?? null) ? $payload[$list] : [] as $entry) {
                        if (is_array($entry) && ($entry['href'] ?? null) === $to) {
                            $taken[$list] ??= $entry;
                        } else {
                            $kept[] = $entry;
                        }
                    }
                    if (array_key_exists($list, $payload)) {
                        $payload[$list] = $kept;
                    }
                }

                return $payload;
            });
            if ($changed) {
                $tags = [...$tags, ...$service->cacheTags()];
            }
        }

        $parent = Service::query()->find($subService->service_id);
        if ($parent !== null && $taken !== []) {
            $this->rewrite($parent, function (array $payload) use ($to, $taken): array {
                foreach ($taken as $list => $entry) {
                    $entries = is_array($payload[$list] ?? null) ? $payload[$list] : [];
                    if (! in_array($to, array_column($entries, 'href'), true)) {
                        $payload[$list] = [...$entries, $entry];
                    }
                }

                return $payload;
            });
            $tags = [...$tags, ...$parent->cacheTags()];
        }

        return $tags;
    }

    /**
     * Apply a change to an item's draft and published payloads; true when either changed.
     *
     * @param  callable(array<string, mixed>): array<string, mixed>  $change
     */
    private function rewrite(Model&Publishable $item, callable $change): bool
    {
        $changes = [];
        foreach (['draft', 'published'] as $column) {
            $payload = $item->getAttribute($column);
            if (is_array($payload)) {
                $changed = $change($payload);
                if ($changed !== $payload) {
                    $changes[$column] = $changed;
                }
            }
        }

        if ($changes === []) {
            return false;
        }

        $item->forceFill($changes)->save();

        return true;
    }
}
