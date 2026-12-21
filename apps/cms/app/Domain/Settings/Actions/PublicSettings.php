<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Publishing\Actions\HideUnservableLinks;
use App\Domain\Settings\Models\SiteSettingsVersion;

/**
 * The published site settings and navigation as the API serves them (FR-A01): the payloads stored when the
 * settings were published, or built from the settings for a version stored before they were kept. A
 * navigation legal link is dropped while its legal page is not Published, and any other list link (the
 * mega menu's services and sub-services) while its page is not served. Null until first published.
 */
final class PublicSettings
{
    public function __construct(
        private readonly BuildPublicSettings $build,
        private readonly HideUnservableLinks $hideUnservableLinks,
    ) {}

    /**
     * @return array{settings: array<string, mixed>, navigation: array<string, mixed>}|null
     */
    public function handle(): ?array
    {
        $version = SiteSettingsVersion::currentPublished();
        if ($version === null) {
            return null;
        }

        $public = $version->public ?? $this->build->handle($version->settings());

        $hidden = LegalPage::query()->where('status', '!=', ContentStatus::Published)->pluck('slug')
            ->map(fn (string $slug): string => '/'.$slug)->all();
        /** @var list<array{label: string, href: string}> $legal */
        $legal = $public['navigation']['legal'] ?? [];
        $public['navigation']['legal'] = array_values(array_filter($legal, fn (array $link): bool => ! in_array($link['href'], $hidden, true)));

        /** @var array{settings: array<string, mixed>, navigation: array<string, mixed>} $public */
        $public = $this->hideUnservableLinks->handle($public);

        return $public;
    }
}
