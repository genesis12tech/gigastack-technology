<?php

namespace App\Support;

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Leads\Enums\LeadStatus;
use App\Domain\Leads\Models\Lead;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsTab;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * The admin sidebar from reference/cms: its sections, items, order, icons and sub-items.
 *
 * Who sees what is asked of the Policies (App\Domain\Identity\Enums\Area): Administrator everything,
 * Content Editor the Content section (dashboard-content-editor), Lead Manager the dashboard and leads. An
 * item whose screen is not built yet links to "#".
 *
 * @phpstan-type SubItem array{label: string, href: string, active: bool, locked: bool}
 * @phpstan-type Item array{label: string, icon: string, href: string, active: bool, group: string|null, children: list<SubItem>, count: int}
 * @phpstan-type Section array{label: string, items: list<Item>}
 */
final class AdminNavigation
{
    /**
     * @return list<Section>
     */
    public function sections(User $user): array
    {
        $can = fn (string $model): bool => $user->can('viewAny', $model);

        $sections = [
            ['label' => 'Content', 'items' => array_values(array_filter([
                $this->item('Dashboard', 'layout-dashboard', 'dashboard', 'dashboard'),
                $can(Page::class) ? $this->item('Pages', 'file-text', 'pages.index', 'pages.*') : null,
                $can(Service::class) ? $this->item('Services', 'layers', 'services.index', 'services.*', 'services', $this->services()) : null,
                $can(CaseStudy::class) ? $this->item('Case Studies', 'briefcase', 'case-studies.index', 'case-studies.*') : null,
                $can(Insight::class) ? $this->item('Insights', 'newspaper', 'insights.index', 'insights.*') : null,
                $can(MediaAsset::class) ? $this->item('Media', 'image', 'media.index', 'media.*') : null,
            ]))],
            ['label' => 'Operations', 'items' => $can(Lead::class) ? [[...$this->item('Leads', 'inbox', 'leads.index', 'leads.*'), 'count' => Lead::query()->where('status', LeadStatus::New)->count()]] : []],
            ['label' => 'Administration', 'items' => array_values(array_filter([
                $can(User::class) ? $this->item('Users & Roles', 'users', 'users.index', 'users.*') : null,
                $can(SiteSettingsVersion::class) ? $this->item('Site Settings', 'settings', 'settings.edit', 'settings.*', 'settings', $this->settingsTabs()) : null,
            ]))],
        ];

        return array_values(array_filter($sections, fn (array $section): bool => $section['items'] !== []));
    }

    /**
     * @param  list<SubItem>  $children
     * @return Item
     */
    private function item(string $label, string $icon, string $route, string $activePattern, ?string $group = null, array $children = []): array
    {
        return [
            'label' => $label,
            'icon' => $icon,
            'href' => $this->href($route),
            'active' => request()->routeIs($activePattern),
            'group' => $group,
            'children' => $children,
            'count' => 0,
        ];
    }

    /**
     * @return list<SubItem>
     */
    private function services(): array
    {
        return array_values(Service::query()->orderBy('position')->get(['id', 'slug', 'title'])
            ->map(fn (Service $service): array => [
                'label' => $service->title,
                'href' => $this->href('services.edit', ['service' => $service->slug]),
                'active' => request()->routeIs('services.edit') && request()->route('service') === $service->slug,
                'locked' => false,
            ])->all());
    }

    /**
     * @return list<SubItem>
     */
    private function settingsTabs(): array
    {
        $settings = $this->href('settings.edit');

        return array_map(fn (SettingsTab $tab): array => [
            'label' => $tab->label(),
            'href' => $settings === '#' ? '#' : $settings.'#'.$tab->value,
            'active' => false,
            'locked' => $tab->needsCode(),
        ], SettingsTab::cases());
    }

    /**
     * @param  array<string, string>  $parameters
     */
    private function href(string $route, array $parameters = []): string
    {
        return Route::has($route) ? route($route, $parameters) : '#';
    }
}
