<?php

namespace App\Support;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Leads\Enums\LeadStatus;
use App\Domain\Leads\Models\Lead;
use App\Domain\Media\Models\MediaAsset;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * The dashboard cards (reference/cms dashboard and dashboard-content-editor, FR-C02): one per area the
 * Policies let the user open, in reference order, each counted from the database on every visit.
 *
 * @phpstan-type Card array{title: string, icon: string, count: string, unit: string, href: string, badge: int}
 */
final class DashboardCards
{
    /**
     * The fixed pages the Pages list shows (reference/cms pages-list), with the legal pages.
     */
    public const array LISTED_PAGES = ['home', 'about', 'contact'];

    /**
     * @return list<Card>
     */
    public function for(User $user): array
    {
        $cards = [
            [Page::class, fn (): array => $this->card('Pages', 'file-text', 'pages.index', $this->pages(), 'page')],
            [Service::class, fn (): array => $this->card('Services', 'layers', 'services.index', Service::query()->count(), 'service')],
            [CaseStudy::class, fn (): array => $this->published('Case Studies', 'briefcase', 'case-studies.index', CaseStudy::class)],
            [Insight::class, fn (): array => $this->published('Insights', 'newspaper', 'insights.index', Insight::class)],
            [MediaAsset::class, fn (): array => $this->card('Media', 'image', 'media.index', MediaAsset::query()->count(), 'file')],
            [Lead::class, fn (): array => $this->leads()],
            [User::class, fn (): array => $this->card('Users & Roles', 'users', 'users.index', User::query()->count(), 'user')],
        ];

        return array_values(array_map(
            fn (array $card): array => $card[1](),
            array_filter($cards, fn (array $card): bool => $user->can('viewAny', $card[0])),
        ));
    }

    private function pages(): int
    {
        return Page::query()->whereIn('key', self::LISTED_PAGES)->count() + LegalPage::query()->count();
    }

    /**
     * @param  class-string<Model>  $model
     * @return Card
     */
    private function published(string $title, string $icon, string $route, string $model): array
    {
        $total = $model::query()->count();
        $published = $model::query()->where('status', ContentStatus::Published)->count();

        return [...$this->card($title, $icon, $route, 0, ''), 'count' => "{$published} of {$total}", 'unit' => 'published'];
    }

    /**
     * @return Card
     */
    private function leads(): array
    {
        $new = Lead::query()->where('status', LeadStatus::New)->count();

        return [...$this->card('Leads', 'inbox', 'leads.index', $new, ''), 'unit' => 'new', 'badge' => $new];
    }

    /**
     * @return Card
     */
    private function card(string $title, string $icon, string $route, int $count, string $noun): array
    {
        return [
            'title' => $title,
            'icon' => $icon,
            'count' => (string) $count,
            'unit' => $noun === '' ? '' : Str::plural($noun, $count),
            'href' => Route::has($route) ? route($route) : '#',
            'badge' => 0,
        ];
    }
}
