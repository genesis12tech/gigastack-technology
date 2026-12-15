<?php

namespace App\Domain\Settings;

/**
 * The contract's Settings (and Navigation) payloads read into the Site Settings draft shape. The
 * defaults are built this way from the fixtures, and versions stored before C7 hold the contract
 * shape. BuildPublicSettings is the inverse.
 */
final class LegacySettings
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function isContractShape(array $data): bool
    {
        return isset($data['brand']['colors']) || isset($data['homepage']) || isset($data['components']);
    }

    /**
     * The draft-shaped values the payloads hold. Without navigation, the menu and footer columns are
     * left out (the defaults supply them).
     *
     * @param  array<string, mixed>  $s
     * @param  array<string, mixed>|null  $nav
     * @param  bool  $leaveOutMissing  a stored version: a text or colour it doesn't hold is left out, so the defaults supply it
     * @return array<string, mixed>
     */
    public static function toDraft(array $s, ?array $nav = null, bool $leaveOutMissing = false): array
    {
        $get = fn (string $path, mixed $default = null): mixed => data_get($s, $path) ?? $default;
        $missing = $leaveOutMissing ? null : '';
        $text = fn (string $path): ?string => $get($path) === null ? $missing : (string) $get($path);
        $colors = (array) $get('brand.colors', []);

        $draft = [
            'theme' => [
                'palette' => SettingsDefaults::paletteId($colors),
                'primary' => $colors['primary'] ?? $missing,
                'accent' => $colors['accent'] ?? $missing,
                'secondary' => $colors['secondary'] ?? $missing,
                'page' => $colors['pageBackground'] ?? $missing,
                'surface' => $colors['surface'] ?? $missing,
                'text' => $colors['text'] ?? $missing,
                'muted' => $colors['mutedText'] ?? $missing,
                'dark' => $get('brand.darkMode', 'toggle'),
            ],
            'brand' => [
                'name' => $text('brand.name'),
                'tagline' => $text('brand.tagline'),
                'taglineHighlight' => $text('brand.taglineHighlight'),
                'headFont' => $get('theme.fonts.heading'),
                'bodyFont' => $get('theme.fonts.body'),
                'headWeight' => $get('theme.fonts.headingWeight'),
                'base' => $get('theme.fonts.baseSize'),
                'scale' => $get('theme.fonts.headingScale'),
                'h1d' => $get('theme.sizes.h1.desktop'),
                'h1t' => $get('theme.sizes.h1.tablet'),
                'h1m' => $get('theme.sizes.h1.mobile'),
                'bodyd' => $get('theme.sizes.body.desktop'),
                'bodyt' => $get('theme.sizes.body.tablet'),
                'bodym' => $get('theme.sizes.body.mobile'),
                'radius' => $get('theme.radius'),
                'shadow' => $get('theme.shadows'),
                'density' => $get('theme.spacing'),
            ],
            'header' => [
                'layout' => $get('header.layout'),
                'height' => $get('header.height'),
                'sticky' => $get('header.sticky'),
                'transparent' => $get('header.transparentOverHero'),
                'ctaLabel' => $text('header.button.label'),
                'ctaLink' => $text('header.button.href'),
                'ctaStyle' => $get('header.button.style'),
                'mobile' => $get('header.mobileMenu.opensAs'),
                'mobileContact' => $get('header.mobileMenu.showContacts'),
                'announce' => $get('header.announcement.enabled'),
                'announceText' => $text('header.announcement.message'),
                'announceLink' => $text('header.announcement.href'),
                'announceStyle' => $get('header.announcement.style'),
                'announceStart' => $text('header.announcement.startsOn'),
                'announceEnd' => $text('header.announcement.endsOn'),
                'announceDismiss' => $get('header.announcement.dismissible'),
            ],
            'footer' => [
                'layout' => $get('footer.layout'),
                'bg' => $get('footer.background'),
                'desc' => $text('footer.description'),
                'contactCol' => $get('footer.contactColumn'),
                'social' => $get('footer.showSocial'),
                'copyright' => $text('footer.copyright'),
                'privacy' => $get('footer.legalLinks.privacy'),
                'terms' => $get('footer.legalLinks.terms'),
                'cookies' => $get('footer.legalLinks.cookies'),
                'newsletter' => $get('footer.newsletter.enabled'),
                'newsHeading' => $text('footer.newsletter.heading'),
                'ctaBand' => $get('footer.cta.enabled'),
                'ctaHeading' => $text('footer.cta.heading'),
                'ctaHighlight' => $text('footer.cta.highlight'),
                'ctaText' => $text('footer.cta.text'),
                'ctaButton' => $text('footer.cta.buttonLabel'),
                'backTop' => $get('footer.backToTop'),
            ],
            'home' => [
                'heroBg' => $get('homepage.hero.background'),
                'video' => $text('homepage.hero.video'),
                'overlay' => $get('homepage.hero.overlay'),
                'heroColour' => 'wash',
                'container' => $get('layout.contentWidth'),
                'space' => ['small' => 's', 'medium' => 'm', 'large' => 'l'][$get('layout.sectionSpacing', 'medium')] ?? 'm',
                'banner' => $get('layout.pageBanner'),
                'sections' => array_map(fn (array $section): array => [
                    'key' => $section['key'], 'label' => $section['label'], 'visible' => $section['visible'], 'bg' => $section['background'],
                ], (array) $get('homepage.sections', [])),
            ],
            'comp' => [
                'btnStyle' => $get('components.buttons.primaryStyle'),
                'btnSize' => $get('components.buttons.size'),
                'btnHover' => $get('components.buttons.hover'),
                'btnRadius' => $get('components.buttons.corners'),
                'inputStyle' => $get('components.formFields.style'),
                'labelPos' => $get('components.formFields.labels'),
                'success' => $text('components.messages.success'),
                'error' => $text('components.messages.error'),
                'required' => $text('components.messages.required'),
                'whatsapp' => $get('components.floating.whatsapp'),
                'backTop' => $get('components.floating.backToTop'),
                'modalWidth' => $get('components.popups.width'),
                'tooltip' => $get('components.popups.tooltips'),
            ],
            'contact' => [
                'company' => $text('contact.company.name'),
                'email' => $text('contact.channels.email'),
                'phone' => $text('contact.channels.phone'),
                'whatsapp' => $text('contact.channels.whatsapp'),
                'address' => $text('contact.company.address'),
                'hours' => $text('contact.company.hours'),
                'map' => $text('contact.company.mapUrl'),
                'linkedin' => $text('contact.social.linkedin'),
                'instagram' => $text('contact.social.instagram'),
                'facebook' => $text('contact.social.facebook'),
                'x' => $text('contact.social.x'),
                'youtube' => $text('contact.social.youtube'),
            ],
            'seo' => [
                'pattern' => $text('seo.titlePattern'),
                'title' => $text('seo.defaultTitle'),
                'desc' => $text('seo.defaultDescription'),
                'og' => $get('seo.openGraph'),
                'card' => $get('seo.twitterCard'),
                'index' => $get('seo.indexing'),
                'sitemap' => $get('seo.sitemap'),
                'orgType' => $get('seo.business.type'),
                'legal' => $text('seo.business.legalName'),
                'h404' => $text('seo.notFound.heading'),
                't404' => $text('seo.notFound.text'),
                'notFoundButtons' => (array) $get('seo.notFound.buttons', []),
                'notFoundLink' => $get('seo.notFound.link'),
            ],
            'integr' => [
                'ga' => $text('integrations.analytics.ga4'),
                'gtm' => $text('integrations.analytics.gtm'),
                'pixel' => $text('integrations.analytics.metaPixel'),
                'consentGate' => $get('integrations.analytics.consentGate'),
                'gsc' => $text('integrations.verification.google'),
                'bing' => $text('integrations.verification.bing'),
                'head' => $text('integrations.scripts.head'),
                'body' => $text('integrations.scripts.body'),
            ],
            'status' => [
                'maint' => $get('status.maintenance.enabled'),
                'maintMsg' => $text('status.maintenance.message'),
                'maintUntil' => $text('status.maintenance.expectedBack'),
                'cookie' => $get('cookies.enabled'),
                'cookieMsg' => $text('cookies.bannerText'),
                'cookieStyle' => $get('cookies.style'),
                'cAnalytics' => $get('cookies.categories.analytics'),
                'cMarketing' => $get('cookies.categories.marketing'),
                'lang' => $get('region.language'),
                'tz' => $get('region.timeZone'),
                'date' => $get('region.dateFormat'),
                'time' => $get('region.timeFormat'),
                'motion' => $get('status.accessibility.reduceMotion'),
                'underline' => $get('status.accessibility.underlineLinks'),
            ],
            'adv' => [
                'css' => $text('theme.customCss'),
                'oHeader' => $text('theme.overrides.headerBackground'),
                'oFooter' => $text('theme.overrides.footerBackground'),
                'oLink' => $text('theme.overrides.linkText'),
                'oCard' => $text('theme.overrides.cardBorder'),
            ],
            'files' => [
                'logo' => $get('brand.logos.main'),
                'logoAlt' => $get('brand.logos.alternate'),
                'logoFoot' => $get('brand.logos.footer'),
                'fav' => $get('brand.icons.favicon'),
                'touch' => $get('brand.icons.touchIcon'),
                'hero' => $get('homepage.hero.image'),
                'og' => $get('seo.socialImage'),
            ],
        ];

        $draft = self::withoutNulls($draft);

        return $nav === null ? $draft : array_replace_recursive($draft, self::navigationToDraft($nav));
    }

    /**
     * @param  array<string, mixed>  $nav
     * @return array<string, mixed>
     */
    private static function navigationToDraft(array $nav): array
    {
        $pillars = (array) data_get($nav, 'megaMenu.pillars', []);
        $menu = [];

        foreach ((array) data_get($nav, 'header.items', []) as $i => $item) {
            $id = 'm'.($i + 1);
            $links = $item['display'] === 'mega'
                ? array_map(fn (array $pillar): array => ['label' => $pillar['label'], 'url' => $pillar['href'], 'desc' => (string) ($pillar['tagline'] ?? ''), 'links' => $pillar['children'] ?? []], $pillars)
                : array_map(fn (array $link): array => ['label' => $link['label'], 'url' => $link['href'], 'desc' => '', 'links' => []], $item['children'] ?? []);

            $menu[] = [
                'id' => $id,
                'label' => $item['label'],
                'url' => $item['href'],
                'visible' => true,
                'newTab' => (bool) $item['newTab'],
                'display' => $item['display'],
                'cols' => '3',
                'children' => array_map(fn (array $link, int $j): array => ['id' => $id.($j + 1), 'visible' => true, 'newTab' => false, ...$link], $links, array_keys($links)),
            ];
        }

        return [
            'menu' => $menu,
            'header' => [
                'megaNote' => (string) data_get($nav, 'megaMenu.note', ''),
                'megaAll' => (array) data_get($nav, 'megaMenu.allServices', ['label' => '', 'href' => '']),
            ],
            'footer' => [
                'cols' => array_map(fn (array $column, int $i): array => [
                    'id' => 'f'.($i + 1),
                    'heading' => $column['heading'],
                    'links' => array_map(fn (array $link): array => ['label' => $link['label'], 'url' => $link['href']], $column['links']),
                ], (array) data_get($nav, 'footer.columns', []), array_keys((array) data_get($nav, 'footer.columns', []))),
            ],
        ];
    }

    /**
     * Drops null values from the tab parts, so the defaults fill what a payload lacks. Media
     * objects under files keep their null, which means "no file".
     *
     * @param  array<string, mixed>  $draft
     * @return array<string, mixed>
     */
    private static function withoutNulls(array $draft): array
    {
        foreach ($draft as $tab => $values) {
            if ($tab !== 'files') {
                $draft[$tab] = array_filter($values, fn (mixed $value): bool => $value !== null);
            }
        }

        return $draft;
    }
}
