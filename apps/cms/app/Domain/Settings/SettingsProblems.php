<?php

namespace App\Domain\Settings;

use App\Domain\Settings\Data\SiteSettingsData;

/**
 * What stops the draft from being published (FR-C15), as the reference's validate() lists it: required
 * fields, character limits, sizes, formats, the menu, footer and redirect rows. A draft with problems
 * still saves. Contrast (ContrastCheck) and custom CSS (CustomCssCheck) add their own.
 *
 * @phpstan-type Problem array{tab: string, field: ?string, message: string}
 */
final class SettingsProblems
{
    /** Required fields (reference data-req): key => label. */
    private const array REQUIRED = [
        'brand.name' => 'Website name',
        'header.announceText' => 'Message',
        'comp.success' => 'After a form is sent',
        'comp.error' => 'If sending fails',
        'comp.required' => 'Required field missing',
        'contact.company' => 'Registered company name',
        'contact.email' => 'Email',
        'seo.title' => 'Homepage & fallback title',
        'seo.desc' => 'Fallback meta description',
        'seo.legal' => 'Legal name',
        'seo.h404' => 'Heading',
        'status.maintMsg' => 'Message',
        'status.cookieMsg' => 'Banner text',
    ];

    /** Required only while their switch is on (reference data-show). */
    private const array SHOWN_WHEN = [
        'header.announceText' => 'header.announce',
        'header.announceLink' => 'header.announce',
        'header.announceEnd' => 'header.announce',
        'status.maintMsg' => 'status.maint',
        'status.cookieMsg' => 'status.cookie',
        'footer.ctaHeading' => 'footer.ctaBand',
        'footer.ctaButton' => 'footer.ctaBand',
        'footer.newsHeading' => 'footer.newsletter',
    ];

    /** Character limits (reference data-limit). */
    private const array LIMITS = [
        'header.ctaLabel' => 24, 'header.announceText' => 90, 'footer.desc' => 160, 'footer.ctaHeading' => 60,
        'footer.ctaButton' => 24, 'footer.newsHeading' => 80, 'comp.success' => 200, 'comp.error' => 200,
        'seo.title' => 60, 'seo.desc' => 160, 'status.maintMsg' => 200, 'status.cookieMsg' => 200,
    ];

    /** Sizes in px (reference NUM). */
    private const array SIZES = [
        'brand.h1d' => [24, 96], 'brand.h1t' => [20, 80], 'brand.h1m' => [20, 64],
        'brand.bodyd' => [14, 22], 'brand.bodyt' => [14, 22], 'brand.bodym' => [14, 20],
    ];

    /** Social links (reference SOCIAL): key => [domain, label]. */
    private const array SOCIAL = [
        'contact.linkedin' => ['linkedin.com', 'LinkedIn'], 'contact.instagram' => ['instagram.com', 'Instagram'],
        'contact.facebook' => ['facebook.com', 'Facebook'], 'contact.x' => ['x.com', 'X'], 'contact.youtube' => ['youtube.com', 'YouTube'],
    ];

    private const array COLOURS = ['primary', 'accent', 'secondary', 'page', 'surface', 'text', 'muted'];

    /**
     * @return list<Problem>
     */
    public static function find(SiteSettingsData $settings): array
    {
        $d = $settings->toArray();
        $problems = [];
        $add = function (string $key, string $message) use (&$problems): void {
            $problems[] = ['tab' => explode('.', $key)[0] === 'menu' ? 'header' : explode('.', $key)[0], 'field' => $key, 'message' => $message];
        };
        $shown = fn (string $key): bool => ! isset(self::SHOWN_WHEN[$key]) || (bool) data_get($d, self::SHOWN_WHEN[$key]);

        foreach (self::COLOURS as $colour) {
            if (! self::isHex((string) $d['theme'][$colour])) {
                $add("theme.{$colour}", 'Use a hex colour like #9601EF');
            }
        }
        foreach (['oHeader', 'oFooter', 'oLink', 'oCard'] as $override) {
            $value = trim((string) $d['adv'][$override]);
            if ($value !== '' && ! self::isHex($value)) {
                $add("adv.{$override}", 'Use a hex colour like #9601EF');
            }
        }

        foreach (self::REQUIRED as $key => $label) {
            if ($shown($key) && trim((string) data_get($d, $key)) === '') {
                $add($key, "{$label} is required");
            }
        }

        foreach (self::LIMITS as $key => $limit) {
            $length = mb_strlen((string) data_get($d, $key));
            if ($shown($key) && $length > $limit && trim((string) data_get($d, $key)) !== '') {
                $add($key, "Keep it to {$limit} characters ({$length} now)");
            }
        }

        foreach (self::rules($d) as $key => $message) {
            if ($message !== '' && $shown($key)) {
                $add($key, $message);
            }
        }

        foreach (self::SOCIAL as $key => [$domain, $label]) {
            $value = (string) data_get($d, $key);
            if ($value !== '' && (! str_starts_with($value, 'https://') || ! str_contains($value, $domain))) {
                $add($key, "This doesn’t look like a {$label} address — use the full https:// link");
            }
        }

        foreach (self::SIZES as $key => [$min, $max]) {
            $value = (int) data_get($d, $key);
            if ($value < $min || $value > $max) {
                $add($key, "Use {$min}–{$max} px");
            } elseif ($key === 'brand.bodym' && $value < 15) {
                $add($key, 'Mobile body text must be at least 15 px');
            }
        }

        return [...$problems, ...self::menuProblems($d), ...self::footerProblems($d), ...self::redirectProblems($d), ...self::fileProblems($d), ...self::cssProblems($d)];
    }

    public static function isHex(string $value): bool
    {
        return (bool) preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', trim($value));
    }

    public static function isLink(string $url): bool
    {
        return (bool) preg_match('#^(/|\#|https://|mailto:|tel:)#', trim($url));
    }

    /**
     * The reference RULES, key => message ('' when fine).
     *
     * @param  array<string, mixed>  $d
     * @return array<string, string>
     */
    private static function rules(array $d): array
    {
        $v = fn (string $key): string => (string) data_get($d, $key);
        $start = $v('header.announceStart');
        $end = $v('header.announceEnd');

        return [
            'contact.email' => $v('contact.email') !== '' && ! preg_match('/^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i', $v('contact.email')) ? 'Use a valid email, e.g. hello@company.com' : '',
            'contact.phone' => $v('contact.phone') !== '' && ! preg_match('/^\+?[0-9 ()-]{7,20}$/', $v('contact.phone')) ? 'Use digits, spaces and an optional + only' : '',
            'contact.whatsapp' => $v('contact.whatsapp') !== '' && ! preg_match('/^\+[0-9 ]{7,20}$/', $v('contact.whatsapp')) ? 'Start with + and the country code, e.g. +91 98300 00000' : '',
            'contact.map' => $v('contact.map') !== '' && ! str_starts_with($v('contact.map'), 'https://') ? 'Use a full link starting with https://' : '',
            'integr.ga' => $v('integr.ga') !== '' && ! preg_match('/^G-[A-Z0-9]{6,12}$/', $v('integr.ga')) ? 'A GA4 ID looks like G-7QX2LM4K9P' : '',
            'integr.gtm' => $v('integr.gtm') !== '' && ! preg_match('/^GTM-[A-Z0-9]{5,9}$/', $v('integr.gtm')) ? 'A container ID looks like GTM-K8X4P2Q' : '',
            'integr.pixel' => $v('integr.pixel') !== '' && ! preg_match('/^\d{15,16}$/', $v('integr.pixel')) ? 'A Meta Pixel ID is 15 or 16 digits' : '',
            'header.ctaLink' => $v('header.ctaLabel') !== '' && ! self::isLink($v('header.ctaLink')) ? 'Start with / or https://' : '',
            'header.announceLink' => $v('header.announceLink') !== '' && ! self::isLink($v('header.announceLink')) ? 'Start with / or https://' : '',
            'header.announceEnd' => $end !== '' && $start !== '' && $end < $start ? 'Must be after the start date' : '',
            'seo.pattern' => ! str_contains($v('seo.pattern'), '{page}') ? 'Include {page} so every page gets its own title' : '',
            'footer.copyright' => trim($v('footer.copyright')) === '' ? 'Add a copyright line' : '',
            'integr.head' => preg_match('/<script[^>]*src=["\']http:/i', $v('integr.head')) ? 'Scripts must load over https://' : '',
        ];
    }

    /**
     * @param  array<string, mixed>  $d
     * @return list<Problem>
     */
    private static function menuProblems(array $d): array
    {
        $problems = [];
        foreach ($d['menu'] as $item) {
            foreach ([$item, ...$item['children']] as $link) {
                if (trim($link['label']) === '') {
                    $problems[] = ['tab' => 'header', 'field' => 'menu.'.$link['id'], 'message' => 'A menu item has no label'];
                } elseif (! self::isLink($link['url'])) {
                    $problems[] = ['tab' => 'header', 'field' => 'menu.'.$link['id'], 'message' => '“'.$link['label'].'” needs a link starting with / or https://'];
                } elseif ($link !== $item && $item['display'] === 'mega' && ! preg_match('#^/services/[a-z0-9-]+$#', $link['url'])) {
                    $problems[] = ['tab' => 'header', 'field' => 'menu.'.$link['id'], 'message' => '“'.$link['label'].'” needs a link to a service page, like /services/web-design'];
                }
            }
        }

        return $problems;
    }

    /**
     * @param  array<string, mixed>  $d
     * @return list<Problem>
     */
    private static function footerProblems(array $d): array
    {
        $problems = [];
        foreach ($d['footer']['cols'] as $i => $column) {
            if ($d['footer']['layout'] === 'columns' && trim($column['heading']) === '') {
                $problems[] = ['tab' => 'footer', 'field' => 'footer.cols.'.$i, 'message' => 'Footer column '.($i + 1).' needs a heading'];
            }
            foreach ($column['links'] as $link) {
                if (trim($link['label']) === '' || ! self::isLink($link['url'])) {
                    $problems[] = ['tab' => 'footer', 'field' => 'footer.cols.'.$i, 'message' => 'Footer link “'.($link['label'] !== '' ? $link['label'] : 'untitled').'” needs text and a link starting with /'];
                }
            }
        }

        return $problems;
    }

    /**
     * @param  array<string, mixed>  $d
     * @return list<Problem>
     */
    private static function redirectProblems(array $d): array
    {
        $problems = [];
        $seen = [];
        foreach ($d['seo']['redirects'] as $i => $redirect) {
            $message = match (true) {
                ! preg_match('#^/\S*$#', $redirect['from']) => 'Start the old address with /',
                in_array($redirect['from'], $seen, true) => 'This address already has a redirect',
                ! self::isLink($redirect['to']) || $redirect['to'] === '#' => 'Start with / or https://',
                $redirect['to'] === $redirect['from'] => 'Can’t redirect a page to itself',
                default => null,
            };
            $seen[] = $redirect['from'];
            if ($message !== null) {
                $problems[] = ['tab' => 'seo', 'field' => 'seo.redirects.'.$i, 'message' => 'Redirect '.($i + 1).': '.$message];
            }
        }

        return $problems;
    }

    /**
     * @param  array<string, mixed>  $d
     * @return list<Problem>
     */
    private static function cssProblems(array $d): array
    {
        return array_map(
            fn (array $problem): array => ['tab' => 'adv', 'field' => 'adv.css', 'message' => CustomCssCheck::message($problem)],
            CustomCssCheck::problems((string) data_get($d, 'adv.css')),
        );
    }

    /**
     * @param  array<string, mixed>  $d
     * @return list<Problem>
     */
    private static function fileProblems(array $d): array
    {
        return $d['files']['logo'] === null ? [['tab' => 'brand', 'field' => 'files.logo', 'message' => 'Upload a main logo']] : [];
    }
}
