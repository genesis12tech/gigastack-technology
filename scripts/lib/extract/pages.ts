// Fixed pages (GET /pages/{key}): home, about and contact, from reference/website. The page names
// come from the CMS pages list and the featured picks from the CMS homepage editor. Read-only.
import { isDeepStrictEqual } from 'node:util';
import { CMS_DIR, loadPage, media, txt, txtOrNull, type Media } from './dom.ts';
import { hrefFor, routeFor } from './navigation.ts';
import { badgeIcon } from './services.ts';
import { extractSettings } from './settings.ts';

export type PageKey = 'home' | 'about' | 'contact';
type Link = { label: string; href: string };
/** A page's own band copy (CtaBandOverride); null fields fall back as the schema says. */
export type CtaBand = { heading: string; highlight: string | null; text: string | null; buttonLabel: string | null };
export type Seo = {
  metaTitle: string | null;
  metaDescription: string | null;
  canonicalUrl: string | null;
  socialImage: Media | null;
  noindex: boolean;
};
export type SectionHero = {
  eyebrow: string | null;
  headline: string;
  highlight: string | null;
  lead: string | null;
  buttons: Link[];
  notes: string[];
  image: Media | null;
};
export type SectionHead = { eyebrow: string | null; heading: string; intro: string | null; link: Link | null };
type ProcessStep = { number: string; title: string; text: string };
type Cards = { head: SectionHead; items: { title: string; icon: string | null; text: string }[] };
type FitCheckList = { heading: string; items: string[] };
type CaseStudyCard = {
  slug: string;
  href: string;
  sampleLabel: string | null;
  eyebrow: string | null;
  title: string;
  summary: string;
  image: Media;
  stats: { value: string; label: string }[];
  linkLabel: string;
};
type InsightCard = { slug: string; href: string; title: string; publishedOn: string; readTimeMinutes: number; image: Media; linkLabel: string };

export type HomePage = {
  key: 'home';
  title: string;
  hero: SectionHero;
  sectionHeads: { services: SectionHead; why: SectionHead; process: SectionHead; work: SectionHead; insights: SectionHead };
  services: { name: string; summary: string; href: string; linkLabel: string }[];
  whyPoints: { title: string; line: string }[];
  processSteps: ProcessStep[];
  featuredCaseStudies: CaseStudyCard[];
  insights: InsightCard[];
  contactDetails: { email: string | null; phone: string | null; whatsapp: string | null };
  showCtaBand: boolean;
  ctaBand: CtaBand | null;
  seo: Seo;
};
export type AboutPage = {
  key: 'about';
  title: string;
  hero: SectionHero;
  story: { eyebrow: string | null; heading: string; paragraphs: string[] };
  values: Cards;
  process: { head: SectionHead; steps: ProcessStep[] };
  commitments: Cards;
  team: Cards;
  founderNote: { quote: string; name: string; role: string; photo: Media } | null;
  audience: Cards;
  fitCheck: { goodFit: FitCheckList; poorFit: FitCheckList };
  showCtaBand: boolean;
  ctaBand: CtaBand | null;
  seo: Seo;
};
export type ContactPage = {
  key: 'contact';
  title: string;
  hero: SectionHero;
  nextSteps: { heading: string; steps: { title: string; text: string }[] };
  directContact: { heading: string; channels: { kind: 'email' | 'phone' | 'whatsapp'; label: string; text: string | null }[] };
  form: {
    heading: string;
    intro: string;
    spamCheckLabel: string | null;
    privacyNotice: string;
    privacyLinkLabel: string | null;
    submitLabel: string;
    keepOpenText: string;
  };
  thankYou: ThankYou;
  showCtaBand: boolean;
  ctaBand: CtaBand | null;
  seo: Seo;
};
export type ThankYou = {
  heading: string;
  thanks: string;
  thanksNamed: string;
  referenceTemplate: string;
  nextSteps: { heading: string; steps: { title: string; text: string | null }[] };
  button: Link;
  link: Link;
  seo: Seo;
};
export type Page = HomePage | AboutPage | ContactPage;

const THANK_YOU = 'gigastack-technology-thank-you.html';
const FILES: Record<PageKey, string> = {
  home: 'gigastack-technology-home.html',
  about: 'gigastack-technology-about.html',
  contact: 'gigastack-technology-contact.html',
};
const ROUTES: Record<PageKey, string> = { home: '/', about: '/about', contact: '/contact' };

/** Reference page file -> fixture path (relative to packages/contracts/fixtures), or null. */
export function fixtureFor(file: string): string | null {
  // The thank-you page's copy is ContactPage.thankYou.
  if (file === THANK_YOU) return 'getPage/contact.json';
  const key = (Object.keys(FILES) as PageKey[]).find((k) => FILES[k] === file);
  return key ? `getPage/${key}.json` : null;
}

const need = <T>(x: T | null | undefined, what: string): T => {
  if (x == null) throw new Error(`pages: missing ${what}`);
  return x;
};
const one = (root: ParentNode, sel: string): Element => need(root.querySelector(sel), sel);
const all = (root: ParentNode, sel: string): Element[] => [...root.querySelectorAll(sel)];
const link = (a: Element): Link => ({ label: txt(a), href: hrefFor(need(a.getAttribute('href'), 'href')) });
const lastSegment = (route: string) => route.slice(route.lastIndexOf('/') + 1);

/** Page name as listed on the CMS pages screen, matched by its path. */
function cmsTitle(key: PageKey): string {
  const doc = loadPage('gigastack-technology-pages-list.html', CMS_DIR);
  const row = all(doc, '#rows tr').find((tr) => txt(tr.querySelector('td span span')) === ROUTES[key]);
  return txt(one(need(row, `pages-list row ${ROUTES[key]}`), 'strong'));
}

function hero(root: Element): SectionHero {
  const h1 = one(root, 'h1');
  const headline = txt(h1);
  const highlight = txtOrNull(h1.querySelector('.gradient-text'));
  if (highlight && !headline.endsWith(highlight)) throw new Error(`Highlight is not the end of the headline: ${headline}`);
  const img = root.querySelector('img.media');
  return {
    eyebrow: txtOrNull(root.querySelector('.eyebrow')),
    headline,
    highlight,
    lead: txtOrNull(root.querySelector('p.lead')),
    buttons: all(root, '.hero-actions a').map(link),
    notes: all(root, '.hero-note span').map(txt),
    image: img ? media(img) : null,
  };
}

function sectionHead(section: Element): SectionHead {
  const head = one(section, '.section-head');
  const a = head.querySelector(':scope > a');
  return {
    eyebrow: txtOrNull(head.querySelector('.eyebrow')),
    heading: txt(one(head, 'h2')),
    intro: txtOrNull(head.querySelector('p')),
    link: a ? link(a) : null,
  };
}

const steps = (root: Element): ProcessStep[] =>
  all(root, '.process-step').map((s) => ({
    number: txt(one(s, '.step-num')),
    title: txt(one(s, 'h4')),
    text: txt(one(s, 'p')),
  }));

const cards = (section: Element, sel = 'article'): Cards => ({
  head: sectionHead(section),
  items: all(section, sel).map((a) => ({ title: txt(one(a, 'h3')), icon: badgeIcon(a), text: txt(one(a, 'p')) })),
});

/** Whether the reference page shows the "Before the footer" band. */
export function showCtaBand(doc: Document): boolean {
  return doc.querySelector('main .cta-band') !== null;
}

/**
 * The page's own band copy, or null when it has no band or its copy equals Settings.footer.cta.
 * A button label equal to the Settings label is stored as null (use the Settings label).
 */
export function ctaBand(doc: Document): CtaBand | null {
  const band = doc.querySelector('main .cta-band');
  if (!band) return null;
  const { enabled: _, ...def } = extractSettings().footer.cta;
  const label = txt(one(band, 'a.btn'));
  const own = {
    heading: txt(one(band, 'h2')),
    highlight: txtOrNull(band.querySelector('h2 .accent-on-dark')),
    text: txtOrNull(band.querySelector('p')),
    buttonLabel: label,
  };
  if (isDeepStrictEqual(own, def)) return null;
  return { ...own, buttonLabel: label === def.buttonLabel ? null : label };
}

/**
 * SEO from <head>. The title is stored without the Settings title pattern suffix. Only on the
 * homepage (`home: true`) may a title off the pattern or a value over the CMS limits (60/160) be left
 * null so the Settings default applies (the homepage editor shows exactly those defaults); on any
 * other page that throws.
 */
export function seoFromHead(doc: Document, opts: { home?: boolean } = {}): Seo {
  const pattern = extractSettings().seo.titlePattern as string;
  const suffix = pattern.slice(pattern.indexOf('{page}') + '{page}'.length);
  const title = txt(doc.querySelector('head title'));
  const page = suffix && title.endsWith(suffix) ? title.slice(0, -suffix.length) : null;
  const description = doc.querySelector('head meta[name=description]')?.getAttribute('content') ?? null;
  const robots = doc.querySelector('head meta[name=robots]')?.getAttribute('content') ?? '';
  const metaTitle = page && page.length <= 60 ? page : null;
  const metaDescription = description && description.length <= 160 ? description : null;
  if (!opts.home) {
    if (title && metaTitle === null) throw new Error(`SEO title off the pattern or over 60: ${title}`);
    if (description && metaDescription === null) throw new Error(`SEO description over 160: ${description}`);
  }
  return {
    metaTitle,
    metaDescription,
    canonicalUrl: doc.querySelector('head link[rel=canonical]')?.getAttribute('href') ?? null,
    socialImage: null,
    noindex: /noindex/.test(robots),
  };
}

/** Labels of the pressed buttons in a CMS homepage-editor picker group, in order. */
function picked(group: 'fc' | 'fi'): string[] {
  const doc = loadPage('gigastack-technology-page-editor-homepage.html', CMS_DIR);
  return all(one(doc, `[aria-labelledby=${group}]`), 'button')
    .filter((b) => b.getAttribute('aria-pressed') === 'true')
    .map(txt);
}

/**
 * Card index for each CMS pick: the one card whose title contains the pick's label (case-insensitive;
 * the picker shows short names such as "Accounting firm"). Throws unless exactly one card matches.
 */
export function matchPicks(picks: string[], titles: string[]): number[] {
  return picks.map((p) => {
    const hits = titles.flatMap((t, i) => (t.toLowerCase().includes(p.toLowerCase()) ? [i] : []));
    if (hits.length !== 1) throw new Error(`CMS pick "${p}" does not match exactly one card (${hits.length})`);
    return hits[0];
  });
}

/** Contact channel kind from its href. */
export function channelKind(href: string): 'email' | 'phone' | 'whatsapp' {
  if (href.startsWith('mailto:')) return 'email';
  if (href.startsWith('tel:')) return 'phone';
  if (/^https:\/\/(wa\.me\/|[a-z.]*whatsapp\.com\/)/.test(href)) return 'whatsapp';
  throw new Error(`Unknown contact channel: ${href}`);
}

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
function insightMeta(meta: string): { publishedOn: string; readTimeMinutes: number } {
  const m = /^(\d{1,2}) ([A-Z][a-z]{2}) (\d{4}) · (\d+) min read$/.exec(meta);
  if (!m || !MONTHS.includes(m[2])) throw new Error(`Unexpected insight meta: ${meta}`);
  const mm = String(MONTHS.indexOf(m[2]) + 1).padStart(2, '0');
  return { publishedOn: `${m[3]}-${mm}-${m[1].padStart(2, '0')}`, readTimeMinutes: Number(m[4]) };
}

function home(): HomePage {
  const doc = loadPage(FILES.home);
  const section = (id: string) => one(doc, `main section#${id}`);
  const rows = all(section('work'), '.case-row');
  const insightCards = all(section('insights'), '.insight-card');
  const cases = matchPicks(picked('fc'), rows.map((r) => txt(one(r, 'h3'))));
  const insights = matchPicks(picked('fi'), insightCards.map((c) => txt(one(c, 'h3'))));
  if (cases.length > 2) throw new Error('More than 2 featured case studies');
  if (insights.length !== 3) throw new Error('Featured insights must be exactly 3');

  return {
    key: 'home',
    title: cmsTitle('home'),
    hero: hero(one(doc, 'main section.hero')),
    sectionHeads: {
      services: sectionHead(section('services')),
      why: sectionHead(section('why-gigastack')),
      process: sectionHead(section('how-we-work')),
      work: sectionHead(section('work')),
      insights: sectionHead(section('insights')),
    },
    services: all(section('services'), 'article').map((a) => {
      const l = one(a, 'a');
      return { name: txt(one(a, 'h3')), summary: txt(one(a, 'p')), href: hrefFor(l.getAttribute('href')!), linkLabel: txt(l) };
    }),
    whyPoints: all(section('why-gigastack'), 'article').map((a) => ({ title: txt(one(a, 'h3')), line: txt(one(a, 'p')) })),
    processSteps: steps(section('how-we-work')),
    featuredCaseStudies: cases.map((i) => {
      const row = rows[i];
      const a = one(row, 'a.link');
      const href = hrefFor(a.getAttribute('href')!);
      return {
        slug: lastSegment(routeFor(a.getAttribute('href')!)),
        href,
        sampleLabel: txtOrNull(row.querySelector('.tag-sample')),
        eyebrow: txtOrNull(row.querySelector('.eyebrow')),
        title: txt(one(row, 'h3')),
        summary: txt(one(row, 'p')),
        image: media(one(row, 'img')),
        stats: all(row, '.stats > div').map((s) => ({ value: txt(one(s, '.stat-num')), label: txt(one(s, '.stat-label')) })),
        linkLabel: txt(a),
      };
    }),
    insights: insights.map((i) => {
      const card = insightCards[i];
      const a = one(card, 'a.link');
      return {
        slug: lastSegment(routeFor(a.getAttribute('href')!)),
        href: hrefFor(a.getAttribute('href')!),
        title: txt(one(card, 'h3')),
        ...insightMeta(txt(one(card, '.meta'))),
        image: media(one(card, 'img')),
        linkLabel: txt(a),
      };
    }),
    // The homepage shows no contact details of its own: null = Settings.contact.channels.
    contactDetails: { email: null, phone: null, whatsapp: null },
    showCtaBand: showCtaBand(doc),
    ctaBand: ctaBand(doc),
    seo: seoFromHead(doc, { home: true }),
  };
}

/** About "Who we work with" fit check: the ticked column, then the crossed one. */
function fitCheck(root: Element): AboutPage['fitCheck'] {
  const [goodFit, poorFit] = all(root, 'article').map((a) => ({ heading: txt(one(a, 'h3')), items: all(a, 'li').map(txt) }));
  if (!poorFit || !one(root, 'article:last-child .check-list').matches('.is-no')) throw new Error('About fit check is not two columns, ticks then crosses');
  return { goodFit, poorFit };
}

function about(): AboutPage {
  const doc = loadPage(FILES.about);
  const sections = all(doc, 'main > section');
  const [heroEl, storyEl, valuesEl, processEl, commitmentsEl, teamEl, audienceEl] = sections;
  if (
    !heroEl.matches('.hero') ||
    !storyEl.querySelector('.split-2') ||
    !processEl.querySelector('.process') ||
    teamEl?.id !== 'team' ||
    audienceEl?.id !== 'who-we-work-with'
  ) {
    throw new Error('About page sections are not in the expected order');
  }
  return {
    key: 'about',
    title: cmsTitle('about'),
    hero: hero(heroEl),
    story: {
      eyebrow: txtOrNull(storyEl.querySelector('.eyebrow')),
      heading: txt(one(storyEl, 'h2')),
      paragraphs: all(storyEl, '.text-block p').map(txt),
    },
    values: cards(valuesEl),
    process: { head: sectionHead(processEl), steps: steps(processEl) },
    commitments: cards(commitmentsEl),
    team: cards(teamEl, '.grid-4 > article'),
    // The reference keeps the founder note in an inert <template> until the founder has written it.
    founderNote: null,
    audience: cards(audienceEl, '.grid-4 > article'),
    fitCheck: fitCheck(one(audienceEl, '.fit-check')),
    showCtaBand: showCtaBand(doc),
    ctaBand: ctaBand(doc),
    seo: seoFromHead(doc),
  };
}

/** A page link as a site route: reference file names become their routes. */
function pageLink(a: Element): Link {
  return { label: txt(a), href: hrefFor(a.getAttribute('href')!) };
}

/**
 * The thank-you page (ContactPage.thankYou). The named thanks line and the reference line exist only in
 * the page's inline script, so they are read from there; a script change that drops them fails here.
 */
function thankYou(): ThankYou {
  const doc = loadPage(THANK_YOU);
  const card = one(doc, 'main .ty-card');
  const script = all(doc, 'script').map((el) => el.textContent ?? '').find((t) => t.includes('ty-thanks')) ?? '';
  const named = /"(Thanks, )"\+d\.name\+"([^"]+)"/.exec(script);
  const ref = /"(Reference: )"\+d\.ref\b/.exec(script);
  if (!named || !ref) throw new Error(`${THANK_YOU}: the thanks or reference line is no longer in the script`);
  const heading = one(card, 'h2');
  return {
    heading: txt(one(card, 'h1')),
    thanks: txt(one(card, '#ty-thanks')),
    thanksNamed: `${named[1]}{name}${named[2]}`,
    referenceTemplate: `${ref[1]}{reference}`,
    nextSteps: {
      heading: txt(heading),
      steps: all(card, 'ol.steps li').map((li) => ({ title: txt(one(li, 'strong')), text: txtOrNull(li.querySelector('.muted')) })),
    },
    button: pageLink(one(card, '.ty-links .btn')),
    link: pageLink(one(card, '.ty-links .link')),
    seo: seoFromHead(doc),
  };
}

function contact(): ContactPage {
  const doc = loadPage(FILES.contact);
  const s = extractSettings();
  const intro = one(doc, 'main .contact-grid > .stack');
  const headingBefore = (sel: string) => {
    const el = one(intro, sel).previousElementSibling;
    if (!el?.matches('h2')) throw new Error(`No heading before ${sel}`);
    return txt(el);
  };
  const form = one(doc, 'form#enquiry');
  const sub = one(form, '.form-sub').cloneNode(true) as Element;
  for (const r of sub.querySelectorAll('.req')) r.textContent = '*';
  for (const r of sub.querySelectorAll('.sr-only')) r.remove();
  const notice = one(form, '.notice');

  const known: Record<string, string | null> = { email: s.contact.channels.email, phone: s.contact.channels.phone };
  return {
    key: 'contact',
    title: cmsTitle('contact'),
    hero: hero(intro),
    nextSteps: {
      heading: headingBefore('ol.steps'),
      steps: all(intro, 'ol.steps li').map((li) => ({ title: txt(one(li, 'strong')), text: txt(one(li, '.muted')) })),
    },
    directContact: {
      heading: headingBefore('.channels'),
      channels: all(intro, '.channels a.channel').map((a) => {
        const href = a.getAttribute('href')!;
        const kind = channelKind(href);
        const value = txt(one(a, '.channel-value'));
        return { kind, label: txt(one(a, '.channel-label')), text: value === known[kind] ? null : value };
      }),
    },
    form: {
      heading: txt(one(form, '#enq-title')),
      intro: txt(sub),
      spamCheckLabel: txtOrNull(form.querySelector('#captcha')),
      privacyNotice: txt(notice),
      privacyLinkLabel: txtOrNull(notice.querySelector('a')),
      submitLabel: txt(one(form, '.send-label')),
      keepOpenText: txt(one(form, '#keep-open')),
    },
    thankYou: thankYou(),
    showCtaBand: showCtaBand(doc),
    ctaBand: ctaBand(doc),
    seo: seoFromHead(doc),
  };
}

export function extractPage(key: 'home'): HomePage;
export function extractPage(key: 'about'): AboutPage;
export function extractPage(key: 'contact'): ContactPage;
export function extractPage(key: PageKey): Page;
export function extractPage(key: PageKey): Page {
  if (key === 'home') return home();
  if (key === 'about') return about();
  return contact();
}
