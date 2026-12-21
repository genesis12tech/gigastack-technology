<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Content\Models\LegalPage;
use App\Domain\Settings\Data\Contract\NavigationData;
use App\Domain\Settings\Data\Contract\SettingsData;
use App\Domain\Settings\Data\MenuItemData;
use App\Domain\Settings\Data\MenuLinkData;
use App\Domain\Settings\Data\SiteSettingsData;

/**
 * The draft as the website reads it (FR-C15): the contract's Settings and Navigation payloads, each
 * checked by its contract-generated Data class before anything is published. Hidden menu items, and
 * legal pages that are switched off, are left out (the API also skips unpublished legal pages). LegacySettings is the inverse.
 */
final class BuildPublicSettings
{
    /** Footer switch => [legal page slug, label when the page has no title]. */
    public const array LEGAL = [
        'privacy' => ['privacy-policy', 'Privacy Policy'],
        'terms' => ['terms', 'Terms & Conditions'],
        'cookies' => ['cookie-policy', 'Cookie Policy'],
    ];

    public function __construct(private readonly GenerateTheme $theme) {}

    /**
     * @return array{settings: array<string, mixed>, navigation: array<string, mixed>}
     */
    public function handle(SiteSettingsData $s): array
    {
        $settings = $this->settings($s);
        $navigation = $this->navigation($s);

        SettingsData::validate($settings);
        NavigationData::validate($navigation);

        return ['settings' => $settings, 'navigation' => $navigation];
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(SiteSettingsData $s): array
    {
        $files = $s->files->toArray();
        $or = fn (string $value): ?string => trim($value) === '' ? null : $value;
        $colours = [
            'primary' => self::hex($s->theme->primary), 'accent' => self::hex($s->theme->accent), 'secondary' => self::hex($s->theme->secondary),
            'page' => self::hex($s->theme->page), 'surface' => self::hex($s->theme->surface), 'text' => self::hex($s->theme->text), 'muted' => self::hex($s->theme->muted),
        ];

        return [
            'brand' => [
                'name' => $s->brand->name,
                'tagline' => $s->brand->tagline,
                'taglineHighlight' => $s->brand->taglineHighlight,
                'colors' => [
                    'primary' => $colours['primary'], 'accent' => $colours['accent'], 'secondary' => $colours['secondary'],
                    'pageBackground' => $colours['page'], 'surface' => $colours['surface'], 'text' => $colours['text'], 'mutedText' => $colours['muted'],
                ],
                'darkMode' => $s->theme->dark,
                'logos' => ['main' => $files['logo'], 'alternate' => $files['logoAlt'], 'footer' => $files['logoFoot']],
                'icons' => ['favicon' => $files['fav'], 'touchIcon' => $files['touch']],
            ],
            'theme' => [
                'tokens' => $this->theme->handle($colours),
                'fonts' => [
                    'heading' => $s->brand->headFont, 'body' => $s->brand->bodyFont, 'headingWeight' => $s->brand->headWeight,
                    'baseSize' => $s->brand->base, 'headingScale' => $s->brand->scale,
                ],
                'sizes' => [
                    'h1' => ['desktop' => $s->brand->h1d, 'tablet' => $s->brand->h1t, 'mobile' => $s->brand->h1m],
                    'body' => ['desktop' => $s->brand->bodyd, 'tablet' => $s->brand->bodyt, 'mobile' => $s->brand->bodym],
                ],
                'radius' => $s->brand->radius,
                'shadows' => $s->brand->shadow,
                'spacing' => $s->brand->density,
                'overrides' => [
                    'headerBackground' => self::hexOrNull($s->adv->oHeader), 'footerBackground' => self::hexOrNull($s->adv->oFooter),
                    'linkText' => self::hexOrNull($s->adv->oLink), 'cardBorder' => self::hexOrNull($s->adv->oCard),
                ],
                'customCss' => $or($s->adv->css),
            ],
            'header' => [
                'layout' => $s->header->layout,
                'height' => $s->header->height,
                'sticky' => $s->header->sticky,
                'transparentOverHero' => $s->header->transparent,
                'button' => ['label' => $s->header->ctaLabel, 'href' => $s->header->ctaLink, 'style' => $s->header->ctaStyle],
                'mobileMenu' => ['opensAs' => $s->header->mobile, 'showContacts' => $s->header->mobileContact],
                'announcement' => [
                    'enabled' => $s->header->announce,
                    'message' => $s->header->announceText,
                    'href' => $or($s->header->announceLink),
                    'style' => $s->header->announceStyle,
                    'startsOn' => $or($s->header->announceStart),
                    'endsOn' => $or($s->header->announceEnd),
                    'dismissible' => $s->header->announceDismiss,
                ],
            ],
            'footer' => [
                'layout' => $s->footer->layout,
                'background' => $s->footer->bg,
                'description' => $s->footer->desc,
                'showSocial' => $s->footer->social,
                'contactColumn' => $s->footer->contactCol,
                'copyright' => $s->footer->copyright,
                'legalLinks' => ['privacy' => $s->footer->privacy, 'terms' => $s->footer->terms, 'cookies' => $s->footer->cookies],
                'backToTop' => $s->footer->backTop,
                'cta' => [
                    'enabled' => $s->footer->ctaBand, 'heading' => $s->footer->ctaHeading, 'highlight' => $s->footer->ctaHighlight,
                    'text' => $s->footer->ctaText, 'buttonLabel' => $s->footer->ctaButton,
                ],
                'newsletter' => ['enabled' => $s->footer->newsletter, 'heading' => $s->footer->newsHeading],
            ],
            'homepage' => [
                'hero' => [
                    'background' => $s->home->heroBg,
                    'image' => $files['hero'],
                    'video' => $or($s->home->video) ?? ($files['videoFile']['url'] ?? null),
                    'overlay' => $s->home->overlay,
                ],
                'sections' => array_map(fn ($section): array => [
                    'key' => $section->key, 'label' => $section->label, 'visible' => $section->visible, 'background' => $section->bg,
                ], $s->home->sections),
            ],
            'layout' => [
                'contentWidth' => $s->home->container,
                'sectionSpacing' => ['s' => 'small', 'm' => 'medium', 'l' => 'large'][$s->home->space],
                'pageBanner' => $s->home->banner,
            ],
            'components' => [
                'buttons' => ['primaryStyle' => $s->comp->btnStyle, 'size' => $s->comp->btnSize, 'hover' => $s->comp->btnHover, 'corners' => $s->comp->btnRadius],
                'formFields' => ['style' => $s->comp->inputStyle, 'labels' => $s->comp->labelPos],
                'messages' => ['success' => $s->comp->success, 'error' => $s->comp->error, 'required' => $s->comp->required],
                'floating' => ['whatsapp' => $s->comp->whatsapp, 'backToTop' => $s->comp->backTop],
                'popups' => ['width' => $s->comp->modalWidth, 'tooltips' => $s->comp->tooltip],
            ],
            'contact' => [
                'company' => ['name' => $s->contact->company, 'hours' => $s->contact->hours, 'address' => $s->contact->address, 'mapUrl' => $or($s->contact->map)],
                'channels' => ['email' => $s->contact->email, 'phone' => $s->contact->phone, 'whatsapp' => $s->contact->whatsapp],
                'social' => [
                    'linkedin' => $or($s->contact->linkedin), 'instagram' => $or($s->contact->instagram), 'facebook' => $or($s->contact->facebook),
                    'x' => $or($s->contact->x), 'youtube' => $or($s->contact->youtube),
                ],
            ],
            'seo' => [
                'titlePattern' => $s->seo->pattern,
                'defaultTitle' => $s->seo->title,
                'defaultDescription' => $s->seo->desc,
                'socialImage' => $files['og'],
                'twitterCard' => $s->seo->card,
                'openGraph' => $s->seo->og,
                'indexing' => $s->seo->index,
                'sitemap' => $s->seo->sitemap,
                'business' => ['type' => $s->seo->orgType, 'legalName' => $s->seo->legal],
                'notFound' => [
                    'heading' => $s->seo->h404,
                    'text' => $s->seo->t404,
                    'buttons' => array_map(fn ($link): array => $link->toArray(), $s->seo->notFoundButtons),
                    'link' => $s->seo->notFoundLink?->toArray(),
                ],
            ],
            'integrations' => [
                'analytics' => ['ga4' => $or($s->integr->ga), 'gtm' => $or($s->integr->gtm), 'metaPixel' => $or($s->integr->pixel), 'consentGate' => $s->integr->consentGate],
                'verification' => ['google' => $or($s->integr->gsc), 'bing' => $or($s->integr->bing)],
                'scripts' => ['head' => $or($s->integr->head), 'body' => $or($s->integr->body)],
            ],
            'status' => [
                'maintenance' => ['enabled' => $s->status->maint, 'message' => $s->status->maintMsg, 'expectedBack' => $or($s->status->maintUntil)],
                'accessibility' => ['reduceMotion' => $s->status->motion, 'underlineLinks' => $s->status->underline],
            ],
            'cookies' => [
                'enabled' => $s->status->cookie,
                'bannerText' => $s->status->cookieMsg,
                'style' => $s->status->cookieStyle,
                'categories' => ['essential' => true, 'analytics' => $s->status->cAnalytics, 'marketing' => $s->status->cMarketing],
            ],
            'region' => ['language' => $s->status->lang, 'timeZone' => $s->status->tz, 'dateFormat' => $s->status->date, 'timeFormat' => $s->status->time],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function navigation(SiteSettingsData $s): array
    {
        /** @var list<MenuItemData> $visible */
        $visible = array_values(array_filter($s->menu, fn (MenuItemData $item): bool => $item->visible));
        $links = fn (MenuItemData $item): array => array_values(array_filter($item->children, fn (MenuLinkData $link): bool => $link->visible));
        $mega = current(array_filter($visible, fn (MenuItemData $item): bool => $item->display === 'mega')) ?: null;

        return [
            'header' => [
                'items' => array_map(fn (MenuItemData $item): array => [
                    'label' => $item->label,
                    'href' => $item->url,
                    'display' => $item->display,
                    'newTab' => $item->newTab,
                    'children' => $item->display === 'mega' ? [] : array_map(fn (MenuLinkData $link): array => ['label' => $link->label, 'href' => $link->url], $links($item)),
                ], $visible),
            ],
            'megaMenu' => [
                'pillars' => $mega === null ? [] : array_map(fn (MenuLinkData $pillar): array => [
                    'label' => $pillar->label,
                    'tagline' => $pillar->desc,
                    'href' => $pillar->url,
                    'children' => array_map(fn ($link): array => $link->toArray(), $pillar->links),
                ], $links($mega)),
                'note' => $s->header->megaNote,
                'allServices' => $s->header->megaAll->toArray(),
            ],
            'footer' => [
                'columns' => array_map(fn ($column): array => [
                    'heading' => $column->heading,
                    'links' => array_map(fn ($link): array => ['label' => $link->label, 'href' => $link->url], $column->links),
                ], $s->footer->cols),
            ],
            'legal' => $this->legal($s),
        ];
    }

    /**
     * Legal links whose footer switch is on, in footer order, labelled with the page's title when it has
     * one. Whether the page is Published is decided when the API serves the link (PublicSettings), so a
     * page published later appears without publishing the settings again.
     *
     * @return list<array{label: string, href: string}>
     */
    private function legal(SiteSettingsData $s): array
    {
        $wanted = array_filter(self::LEGAL, fn (string $switch): bool => (bool) $s->footer->{$switch}, ARRAY_FILTER_USE_KEY);
        $titles = LegalPage::query()->whereIn('slug', array_column($wanted, 0))->pluck('title', 'slug');

        $links = [];
        foreach ($wanted as [$slug, $label]) {
            $links[] = ['label' => (string) ($titles->get($slug) ?: $label), 'href' => '/'.$slug];
        }

        return $links;
    }

    private static function hex(string $value): string
    {
        $value = strtoupper(ltrim(trim($value), '#'));

        return '#'.(strlen($value) === 3 ? $value[0].$value[0].$value[1].$value[1].$value[2].$value[2] : $value);
    }

    private static function hexOrNull(string $value): ?string
    {
        return trim($value) === '' ? null : self::hex($value);
    }
}
