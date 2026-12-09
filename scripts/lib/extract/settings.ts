// Settings (GET /settings). Two read-only sources, website first:
// 1. reference/website: tokens, contact channels, footer, CTA band, cookie notice, 404 text, logo, and
//    whether a feature is shown at all (theme toggle, social icons, floating buttons, back-to-top).
// 2. reference/cms site-settings `window.SS_DATA.defaults`: every value the website does not show
//    (fonts, sizes, styles, announcement, messages, SEO defaults, integrations, region).
import { readFileSync, readdirSync } from 'node:fs';
import { parseTokens, withComponentTokens, type Tokens } from './tokens.ts';
import { CMS_DIR, WEBSITE_DIR, loadPage, media, txt, txtOrNull, type Media } from './dom.ts';
import { hrefFor } from './navigation.ts';

const NOT_FOUND = 'gigastack-technology-404.html';
const HOME = 'gigastack-technology-home.html';

// eslint-disable-next-line @typescript-eslint/no-explicit-any
type Json = any;

/** packages/tokens/tokens.json and Settings.theme.tokens: the website :root and dark blocks plus the component tokens. */
export function referenceTokens(): Tokens {
  // Read once: extractSettings runs many times per extract and test file, and each read builds two large DOMs.
  if (!cachedTokens) {
    const website = readFileSync(new URL(HOME, WEBSITE_DIR), 'utf8');
    const cms = readFileSync(new URL('gigastack-technology-site-settings.html', CMS_DIR), 'utf8');
    cachedTokens = withComponentTokens(parseTokens(website), { website, cms });
  }
  return structuredClone(cachedTokens);
}
let cachedTokens: Tokens | undefined;

/** The CMS screen's own defaults object (reference/cms/gigastack-technology-site-settings.html). */
export function cmsDefaults(): Json {
  const html = readFileSync(new URL('gigastack-technology-site-settings.html', CMS_DIR), 'utf8');
  const m = /window\.SS_DATA=(\{.*?\});?\s*<\/script>/s.exec(html);
  if (!m) throw new Error('window.SS_DATA not found in the CMS site-settings page');
  return JSON.parse(m[1]).defaults;
}

const blank = (s: string | undefined | null): string | null => (s == null || s === '' ? null : s);
const int = (s: string | number): number => {
  const n = Number(s);
  if (!Number.isInteger(n)) throw new Error(`Not an integer: ${s}`);
  return n;
};
const SPACE: Record<string, string> = { s: 'small', m: 'medium', l: 'large' };

/**
 * The site-wide "Before the footer" band is the one most pages share. Service pages carry their own
 * band copy, and home/services use a straight apostrophe variant: those belong to the page fixtures.
 */
function defaultBand(): Element {
  const files = readdirSync(WEBSITE_DIR)
    .filter((f) => f.startsWith('gigastack-technology-') && f.endsWith('.html'))
    .sort();
  const byText = new Map<string, { band: Element; count: number }>();
  for (const f of files) {
    const band = loadPage(f).querySelector('main .cta-band');
    if (!band) continue;
    const key = txt(band);
    const seen = byText.get(key);
    if (seen) seen.count++;
    else byText.set(key, { band, count: 1 });
  }
  const best = [...byText.values()].sort((a, b) => b.count - a.count)[0];
  if (!best) throw new Error('No .cta-band in reference/website');
  return best.band;
}
const digits = (s: string) => s.replace(/\D/g, '');
const navLink = (a: Element): { label: string; href: string } => ({ label: txt(a), href: hrefFor(a.getAttribute('href') ?? '') });

export function extractSettings() {
  const D = cmsDefaults();
  const site = loadPage(NOT_FOUND);
  const home = loadPage(HOME);
  const tokens = referenceTokens();
  const L = tokens.light;

  const header = site.querySelector('header.site-header')!;
  const footer = site.querySelector('footer.site-footer')!;
  const brandCol = footer.querySelector('.footer-grid > div')!;
  const contactLinks = [...footer.querySelectorAll('.footer-grid a')];
  const hrefStarting = (p: string) => contactLinks.find((a) => a.getAttribute('href')!.startsWith(p));
  const email = hrefStarting('mailto:')!;
  const tel = hrefStarting('tel:')!;
  const wa = hrefStarting('https://wa.me/');
  const phone = txt(tel);
  // The website only shows a wa.me link; it is the same number as the phone line.
  if (wa && digits(wa.getAttribute('href')!) !== digits(phone)) throw new Error('WhatsApp number differs from phone');

  const headerBtn = header.querySelector('.header-actions a.btn')!;
  const band = defaultBand();
  const cookie = site.querySelector('#cookie-notice p')!.cloneNode(true) as Element;
  for (const a of cookie.querySelectorAll('a')) a.remove();
  const legal = [...footer.querySelectorAll('.footer-base a')].map((a) => hrefFor(a.getAttribute('href')!));
  const copyright = txt(footer.querySelector('.footer-base > span'));
  const year = /\b20\d\d\b/.exec(copyright);
  const has = (doc: Document, sel: string) => doc.querySelector(sel) !== null;

  return {
    brand: {
      name: D.brand.name as string,
      tagline: txtOrNull(footer.querySelector('.footer-tagline')),
      taglineHighlight: txtOrNull(footer.querySelector('.footer-tagline .accent-on-dark')),
      colors: {
        primary: L['--color-primary'],
        accent: L['--color-accent'],
        secondary: L['--color-secondary'],
        pageBackground: L['--color-surface-page'],
        surface: L['--color-surface-card'],
        text: L['--color-text-primary'],
        mutedText: L['--color-text-secondary'],
      },
      // The website has a header theme switch and follows prefers-color-scheme, i.e. "Device + toggle".
      darkMode: has(site, '[data-theme-toggle]') ? 'toggle' : D.theme.dark,
      logos: {
        main: media(header.querySelector('img.logo')!) as Media,
        alternate: null as Media | null,
        footer: null as Media | null,
      },
      icons: { favicon: null as Media | null, touchIcon: null as Media | null },
    },
    theme: {
      tokens,
      fonts: {
        heading: D.brand.headFont,
        body: D.brand.bodyFont,
        headingWeight: int(D.brand.headWeight),
        baseSize: int(D.brand.base),
        headingScale: Number(D.brand.scale),
      },
      sizes: {
        h1: { desktop: int(D.brand.h1d), tablet: int(D.brand.h1t), mobile: int(D.brand.h1m) },
        body: { desktop: int(D.brand.bodyd), tablet: int(D.brand.bodyt), mobile: int(D.brand.bodym) },
      },
      radius: D.brand.radius,
      shadows: D.brand.shadow,
      spacing: D.brand.density,
      overrides: {
        headerBackground: blank(D.adv.oHeader),
        footerBackground: blank(D.adv.oFooter),
        linkText: blank(D.adv.oLink),
        cardBorder: blank(D.adv.oCard),
      },
      customCss: blank(D.adv.css),
    },
    header: {
      layout: D.header.layout,
      height: int(D.header.height),
      sticky: D.header.sticky as boolean,
      transparentOverHero: D.header.transparent as boolean,
      button: {
        label: txtOrNull(headerBtn),
        href: hrefFor(headerBtn.getAttribute('href')!),
        style: D.header.ctaStyle,
      },
      mobileMenu: {
        opensAs: D.header.mobile,
        showContacts: has(site, '#drawer .drawer-contacts'),
      },
      announcement: {
        enabled: has(site, '.announcement, .announce-bar'),
        message: D.header.announceText as string,
        href: blank(D.header.announceLink),
        style: D.header.announceStyle,
        startsOn: blank(D.header.announceStart),
        endsOn: blank(D.header.announceEnd),
        dismissible: D.header.announceDismiss as boolean,
      },
    },
    footer: {
      layout: D.footer.layout,
      background: D.footer.bg,
      description: txtOrNull(brandCol.querySelector(':scope > p:not(.footer-tagline)')),
      showSocial: contactLinks.some((a) => /linkedin|instagram|facebook|x\.com|youtube/.test(a.getAttribute('href')!)),
      contactColumn: email.closest('.footer-grid > div') !== brandCol,
      copyright: year ? copyright.replace(year[0], '{year}') : copyright,
      legalLinks: {
        privacy: legal.includes('/privacy-policy'),
        terms: legal.includes('/terms'),
        cookies: legal.includes('/cookie-policy'),
      },
      backToTop: has(site, '.back-to-top, a[href="#top"]'),
      cta: {
        enabled: true,
        heading: txt(band.querySelector('h2')),
        highlight: txtOrNull(band.querySelector('h2 .accent-on-dark')),
        text: txtOrNull(band.querySelector('p')),
        buttonLabel: txt(band.querySelector('a.btn')),
      },
      newsletter: {
        enabled: D.footer.newsletter as boolean,
        heading: D.footer.newsHeading as string,
      },
    },
    homepage: {
      hero: {
        background: D.home.heroBg,
        image: media(home.querySelector('main img.media-hero')!) as Media | null,
        video: blank(D.home.video),
        overlay: int(D.home.overlay),
      },
      sections: (D.home.sections as Json[]).map((s) => ({
        key: s.key as string,
        label: s.label as string,
        visible: s.visible as boolean,
        background: s.bg as string,
      })),
    },
    layout: {
      contentWidth: int(D.home.container),
      sectionSpacing: SPACE[D.home.space],
      pageBanner: D.home.banner,
    },
    components: {
      buttons: {
        primaryStyle: D.comp.btnStyle,
        size: D.comp.btnSize,
        hover: D.comp.btnHover,
        corners: D.comp.btnRadius,
      },
      formFields: { style: D.comp.inputStyle, labels: D.comp.labelPos },
      messages: {
        success: D.comp.success as string,
        error: D.comp.error as string,
        required: D.comp.required as string,
      },
      floating: {
        whatsapp: has(site, '.whatsapp-float, .wa-float, .fab-whatsapp'),
        backToTop: has(site, '.back-to-top, .to-top'),
      },
      popups: { width: int(D.comp.modalWidth), tooltips: D.comp.tooltip },
    },
    contact: {
      company: {
        name: D.contact.company as string,
        hours: blank(D.contact.hours),
        address: blank(D.contact.address),
        mapUrl: blank(D.contact.map),
      },
      channels: {
        email: txt(email),
        phone: blank(phone),
        whatsapp: wa ? phone : null,
      },
      social: {
        linkedin: blank(D.contact.linkedin),
        instagram: blank(D.contact.instagram),
        facebook: blank(D.contact.facebook),
        x: blank(D.contact.x),
        youtube: blank(D.contact.youtube),
      },
    },
    seo: {
      titlePattern: D.seo.pattern as string,
      defaultTitle: D.seo.title as string,
      defaultDescription: D.seo.desc as string,
      socialImage: null as Media | null,
      twitterCard: D.seo.card,
      openGraph: D.seo.og as boolean,
      indexing: D.seo.index as boolean,
      sitemap: D.seo.sitemap as boolean,
      business: { type: D.seo.orgType, legalName: D.seo.legal as string },
      notFound: {
        heading: txt(site.querySelector('main h1')),
        text: txtOrNull(site.querySelector('main h1 ~ p')),
        buttons: [...site.querySelectorAll('main .hero-actions a')].map(navLink),
        link: navLink(site.querySelector('main .notfound > a.link')!),
      },
    },
    integrations: {
      analytics: {
        // The website loads no tags; a placeholder ID served by the mock would fire real ones.
        ga4: null as string | null,
        gtm: null as string | null,
        metaPixel: null as string | null,
        consentGate: D.integr.consentGate as boolean,
      },
      verification: { google: null as string | null, bing: null as string | null },
      scripts: { head: blank(D.integr.head), body: blank(D.integr.body) },
    },
    status: {
      maintenance: {
        enabled: D.status.maint as boolean,
        message: D.status.maintMsg as string,
        expectedBack: blank(D.status.maintUntil),
      },
      accessibility: {
        reduceMotion: D.status.motion as boolean,
        underlineLinks: D.status.underline as boolean,
      },
    },
    cookies: {
      enabled: has(site, '#cookie-notice'),
      bannerText: txt(cookie),
      style: D.status.cookieStyle,
      categories: { essential: true, analytics: D.status.cAnalytics as boolean, marketing: D.status.cMarketing as boolean },
    },
    region: {
      language: site.documentElement.getAttribute('lang') ?? D.status.lang,
      timeZone: D.status.tz,
      dateFormat: D.status.date,
      timeFormat: D.status.time,
    },
  };
}

export type Settings = ReturnType<typeof extractSettings>;

/** The 404 page's heading and text live in the settings fixture (seo.notFound). */
export function fixtureFor(file: string): string | null {
  return file === NOT_FOUND ? 'getSettings/default.json' : null;
}
