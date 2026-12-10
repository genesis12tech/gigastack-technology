<?php

namespace App\Support;

use App\Domain\Content\Models\Service;
use App\Domain\Identity\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * The admin sidebar from reference/cms: its sections, items, order, icons and sub-items.
 *
 * Who sees what follows the role descriptions on the reference user form, until C2 step 4 moves it
 * to Policies: Administrator everything, Content Editor the Content section (dashboard-content-editor),
 * Lead Manager the dashboard and leads. An item whose screen is not built yet links to "#".
 *
 * @phpstan-type SubItem array{label: string, href: string, active: bool, locked: bool}
 * @phpstan-type Item array{label: string, icon: string, href: string, active: bool, group: string|null, children: list<SubItem>}
 * @phpstan-type Section array{label: string, items: list<Item>}
 */
final class AdminNavigation
{
    /**
     * Site Settings tabs, in reference order: [tab id, label, needs `manage code`].
     *
     * @var list<array{0: string, 1: string, 2: bool}>
     */
    public const array SETTINGS_TABS = [
        ['theme', 'Theme & colours', false],
        ['brand', 'Branding & type', false],
        ['header', 'Header & menu', false],
        ['footer', 'Footer', false],
        ['home', 'Homepage & layout', false],
        ['comp', 'Buttons & forms', false],
        ['contact', 'Contact & social', false],
        ['seo', 'SEO & metadata', false],
        ['integr', 'Integrations', true],
        ['status', 'Status & privacy', false],
        ['adv', 'Advanced', true],
        ['history', 'History & backups', false],
    ];

    /**
     * @return list<Section>
     */
    public function sections(User $user): array
    {
        $role = $user->cmsRole();
        $edits = in_array($role, [Role::Administrator, Role::ContentEditor], true);
        $leads = in_array($role, [Role::Administrator, Role::LeadManager], true);
        $admin = $role === Role::Administrator;

        $sections = [
            ['label' => 'Content', 'items' => array_values(array_filter([
                $this->item('Dashboard', 'layout-dashboard', 'dashboard', 'dashboard'),
                $edits ? $this->item('Pages', 'file-text', 'pages.index', 'pages.*') : null,
                $edits ? $this->item('Services', 'layers', 'services.index', 'services.*', 'services', $this->services()) : null,
                $edits ? $this->item('Case Studies', 'briefcase', 'case-studies.index', 'case-studies.*') : null,
                $edits ? $this->item('Insights', 'newspaper', 'insights.index', 'insights.*') : null,
                $edits ? $this->item('Media', 'image', 'media.index', 'media.*') : null,
            ]))],
            ['label' => 'Operations', 'items' => $leads ? [$this->item('Leads', 'inbox', 'leads.index', 'leads.*')] : []],
            ['label' => 'Administration', 'items' => $admin ? [
                $this->item('Users & Roles', 'users', 'users.index', 'users.*'),
                $this->item('Site Settings', 'settings', 'settings.edit', 'settings.*', 'settings', $this->settingsTabs()),
            ] : []],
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

        return array_map(fn (array $tab): array => [
            'label' => $tab[1],
            'href' => $settings === '#' ? '#' : $settings.'#'.$tab[0],
            'active' => false,
            'locked' => $tab[2],
        ], self::SETTINGS_TABS);
    }

    /**
     * @param  array<string, string>  $parameters
     */
    private function href(string $route, array $parameters = []): string
    {
        return Route::has($route) ? route($route, $parameters) : '#';
    }
}
