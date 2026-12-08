// Services (GET /services, /services/{pillar}, /services/{pillar}/{slug}) from reference/website.
// Copy comes from the website pages; the CMS service editors supply what the website cannot show
// (page layout, icon keys, the 3 results points). The tree (pillars, sub-services, order) is the
// mega menu, through navigation.ts. Read-only.
import { CMS_DIR, loadPage, media, txt, txtOrNull, type Media } from './dom.ts';
import { extractNavigation, hrefFor, routeFor } from './navigation.ts';
import { extractPage, ctaBand, seoFromHead, showCtaBand, type CtaBand, type Seo } from './pages.ts';

export const LAYOUTS = ['sections', 'sections-form', 'article'] as const;
export type Layout = (typeof LAYOUTS)[number];
const OFFERS = ['Launch', 'Optimize', 'Grow', 'Evolve'] as const;
type Offer = (typeof OFFERS)[number];
type Link = { label: string; href: string };
type Head = { eyebrow: string | null; heading: string; intro: string | null };
type Faq = { question: string; answer: string };

export type SubServiceSummary = { name: string; slug: string; href: string };
export type ServiceSummary = { name: string; slug: string; href: string; summary: string; subServices: SubServiceSummary[] };
type SectionHead = Head & { link: Link | null };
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
export type ServicesHub = {
  title: string;
  breadcrumb: Link[];
  hero: { eyebrow: string | null; headline: string; lead: string | null };
  featured: { name: string; summary: string; image: Media; points: string[]; offerLabel: string; offers: Offer[]; link: Link }[];
  catalogue: {
    head: SectionHead;
    categories: { slug: string; name: string; countLabel: string; description: string; items: string[]; link: Link }[];
  };
  strip: { heading: string; text: string | null; button: Link };
  showCtaBand: boolean;
  ctaBand: CtaBand | null;
  seo: Seo;
};
export type ServiceList = { items: ServiceSummary[]; hub: ServicesHub };
export type Service = {
  name: string;
  breadcrumb: Link[];
  slug: string;
  href: string;
  eyebrow: string | null;
  headline: string;
  highlight: string | null;
  lead: string;
  buttons: Link[];
  notes: string[];
  sectionHeads: Record<'whatYouGet' | 'services' | 'soundFamiliar' | 'offer' | 'results' | 'handover' | 'faq', SectionHead>;
  subServiceCards: { name: string; line: string; href: string; linkLabel: string }[];
  servicesHelp: { style: string; heading: string; text: string | null; button: Link } | null;
  offerCard: {
    tag: string;
    heading: string;
    bestFor: string | null;
    buttonLabel: string;
    labels: { includes: string | null; timeline: string | null; pricing: string | null };
  };
  stats: { value: string; label: string }[];
  handoverQuote: string | null;
  work: { head: SectionHead; caseStudy: CaseStudyCard } | null;
  process: SubServiceSection;
  engagement: SubServiceSection;
  stack: SubServiceSection;
  core: SubServiceSection;
  related: SubServiceSection;
  painPoints: string[];
  offer: Offer;
  timeline: string | null;
  includes: string | null;
  pricing: string | null;
  resultsPoints: string[];
  handover: string | null;
  relatedCaseStudy: string | null;
  featuredImage: Media;
  whatYouGet: { title: string; line: string }[];
  faqs: Faq[];
  subServices: SubServiceSummary[];
  showCtaBand: boolean;
  ctaBand: CtaBand | null;
  seo: Seo;
};
type IconItem = { title: string; icon: string; line: string };
export type SubServiceSection =
  | ({ type: 'capabilities'; anchor: string } & Head & { items: IconItem[]; band: { heading: string; text: string | null; button: Link } | null })
  | ({ type: 'technology' | 'tools'; anchor: string } & Head & { items: { code: string; name: string; role: string }[] })
  | ({ type: 'process'; anchor: string } & Head & { steps: { title: string; line: string }[] })
  | ({ type: 'features'; anchor: string } & Head & { items: IconItem[] })
  | ({ type: 'standards'; anchor: string | null } & Head & { items: { figure: string; label: string }[] })
  | ({ type: 'engagement'; anchor: string } & Head & {
      items: { title: string; bestFor: string; points: string[]; buttonLabel: string }[];
    })
  | ({ type: 'work'; anchor: string } & Head & { link: Link | null; caseStudy: string })
  | ({ type: 'faq'; anchor: string } & Head & { buttonLabel: string | null; items: Faq[] })
  | ({ type: 'related'; anchor: string } & Head & {
      link: Link | null;
      items: { name: string; line: string; href: string; linkLabel: string | null }[];
    })
  | ({ type: 'outcomes'; anchor: string } & Head & { items: string[] })
  | ({ type: 'offer'; anchor: string } & Head & {
      points: string[];
      linkedOffer: Offer | null;
      card: {
        tag: string;
        heading: string;
        bestFor: string | null;
        includes: string | null;
        timeline: string | null;
        pricing: string | null;
        labels: { includes: string | null; timeline: string | null; pricing: string | null };
      };
      buttonLabel: string;
    })
  | ({ type: 'enquiry'; anchor: string } & Head & { service: string });
export type SubService = {
  name: string;
  breadcrumb: Link[];
  slug: string;
  pillar: string;
  href: string;
  layout: Layout;
  hero: { eyebrow: string | null; headline: string; highlight: string | null; lead: string; buttons: Link[]; notes: string[] };
  featuredImage: Media;
  sections: SubServiceSection[];
  showCtaBand: boolean;
  ctaBand: CtaBand | null;
  seo: Seo;
};

const PREFIX = 'gigastack-technology-service-';
const HUB = 'gigastack-technology-services.html';
const page = (slug: string) => `${PREFIX}${slug}.html`;
const editor = (slug: string) => loadPage(`gigastack-technology-service-editor-${slug}.html`, CMS_DIR);

const need = <T>(x: T | null | undefined, what: string): T => {
  if (x == null) throw new Error(`services: missing ${what}`);
  return x;
};
const one = (root: ParentNode, sel: string): Element => need(root.querySelector(sel), sel);
const all = (root: ParentNode, sel: string): Element[] => [...root.querySelectorAll(sel)];
const link = (a: Element): Link => ({ label: txt(a), href: hrefFor(need(a.getAttribute('href'), 'href')) });
const slugOf = (href: string) => {
  const r = routeFor(href);
  return r.slice(r.lastIndexOf('/') + 1);
};

/** The menu tree: pillars in menu order, each with its sub-service slugs in menu order. */
function tree(): { slug: string; label: string; href: string; children: string[] }[] {
  return extractNavigation().megaMenu.pillars.map((p) => ({
    label: p.label,
    slug: p.href.split('/').pop()!,
    href: p.href,
    children: p.children.map((c) => c.href.split('/').pop()!),
  }));
}

/** Reference page file -> fixture path (relative to packages/contracts/fixtures), or null. */
export function fixtureFor(file: string): string | null {
  if (!file.startsWith(PREFIX) || !file.endsWith('.html')) return null;
  const slug = file.slice(PREFIX.length, -'.html'.length);
  for (const p of tree()) {
    if (p.slug === slug) return `getService/${slug}.json`;
    if (p.children.includes(slug)) return `getSubService/${slug}.json`;
  }
  return null;
}

/** Whole <h1> text, and the gradient phrase inside it (null when missing or blank). */
export function headlineParts(h1: Element): { headline: string; highlight: string | null } {
  const headline = txt(h1);
  const highlight = txtOrNull(h1.querySelector('.gradient-text'));
  if (highlight && !headline.includes(highlight)) throw new Error(`Highlight not in the headline: ${headline}`);
  return { headline, highlight };
}

/** Breadcrumb's last item: the page name. */
const pageName = (doc: Document) => txt(need(one(doc, 'main nav.breadcrumb').lastElementChild, 'breadcrumb item'));
/** Breadcrumb ancestors (every item but the current page). */
const breadcrumb = (doc: Document): Link[] => all(one(doc, 'main nav.breadcrumb'), 'a').map(link);

function head(section: Element): Head {
  const stack = one(section, '.section-head .stack, .split .stack, .faq-split .stack, .standards .stack, .contact-grid > .stack');
  return {
    eyebrow: txtOrNull(stack.querySelector('.eyebrow')),
    heading: txt(one(stack, 'h2')),
    intro: txtOrNull(stack.querySelector(':scope > p')),
  };
}
const headLink = (section: Element): Link | null => {
  const a = section.querySelector('.section-head > a.link');
  return a ? link(a) : null;
};

/** dl.kv value by its dt label (apostrophes ignored), or null. */
function kv(card: Element, label: string): string | null {
  const norm = (s: string) => s.replace(/[’']/g, "'");
  const dt = all(card, 'dl.kv dt').find((d) => norm(txt(d)) === norm(label));
  return dt ? txt(dt.nextElementSibling) : null;
}

function offerName(s: string): Offer {
  const o = OFFERS.find((x) => x.toLowerCase() === s.toLowerCase());
  if (!o) throw new Error(`Unknown offer: ${s}`);
  return o;
}

const faqItems = (section: Element): Faq[] =>
  all(section, '.faq-item').map((i) => ({ question: txt(one(i, '.faq-q')), answer: txt(one(i, '.faq-a')) }));

/** Icon keys selected in a CMS editor repeater (`<prefix>N-i` selects), in order. */
function cmsIconKeys(ed: Document, prefix: string): string[] {
  return all(ed, 'select')
    .filter((s) => new RegExp(`^${prefix}\\d+-i$`).test(s.id))
    .map((s) => need(s.querySelector('option[selected]')?.getAttribute('value'), `${s.id} icon`));
}

/** An icon's SVG drawing, normalised: child elements with sorted attributes; classes and extra spaces dropped. */
export function svgKey(svg: Element): string {
  return [...svg.querySelectorAll('*')]
    .map((e) => {
      const attrs = [...e.attributes]
        .filter((a) => a.name !== 'class')
        .map((a) => `${a.name}=${a.value.replace(/\s+/g, ' ').trim()}`)
        .sort();
      return `<${e.tagName.toLowerCase()} ${attrs.join(' ')}>`;
    })
    .join('');
}

const ICON_SOURCES: [string, string][] = [
  ['#what-we-build article', 'cap'],
  ['#included article', 'inc'],
  ['#core li.feature-tile', 'core'],
];
let registry: Map<string, Map<string, number>> | null = null;

/**
 * SVG drawing -> icon key, learned from every sub-service page whose CMS editor names each tile's
 * icon (matched by position). Editors may name one drawing differently (e.g. `dash` and `dashboard`),
 * so each drawing counts every key it was given.
 */
function iconRegistry(): Map<string, Map<string, number>> {
  if (registry) return registry;
  const reg = new Map<string, Map<string, number>>();
  for (const p of tree()) {
    for (const slug of p.children) {
      const doc = loadPage(page(slug));
      const ed = editor(slug);
      for (const [sel, prefix] of ICON_SOURCES) {
        const tiles = all(doc, `main ${sel}`);
        if (!tiles.length) continue;
        const keys = cmsIconKeys(ed, prefix);
        if (keys.length !== tiles.length) throw new Error(`${slug}: ${tiles.length} ${prefix} tiles but ${keys.length} CMS icons`);
        tiles.forEach((t, i) => {
          const k = svgKey(one(t, '.icon-badge svg'));
          const uses = reg.get(k) ?? new Map<string, number>();
          uses.set(keys[i], (uses.get(keys[i]) ?? 0) + 1);
          reg.set(k, uses);
        });
      }
    }
  }
  return (registry = reg);
}

/**
 * Icon keys for a page's tiles. When the CMS editor has icon selects, the counts must match (by
 * position). A pillar editor has none, so each tile's SVG is looked up among drawings whose key is
 * known; an unknown drawing throws.
 */
function icons(ed: Document, prefix: string, tiles: Element[]): string[] {
  const keys = cmsIconKeys(ed, prefix);
  if (keys.length) {
    if (keys.length !== tiles.length) throw new Error(`${tiles.length} ${prefix} tiles but ${keys.length} CMS icons`);
    return keys;
  }
  return tiles.map((t) => {
    // Most used key for this drawing; ties go to the alphabetically first key.
    const uses = [...(iconRegistry().get(svgKey(one(t, '.icon-badge svg'))) ?? new Map<string, number>())];
    const k = uses.sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0]))[0]?.[0];
    if (!k) throw new Error(`No known icon key for the ${prefix} tile "${txt(one(t, 'h3, strong'))}"`);
    return k;
  });
}

function selected(ed: Document, id: string): Element | null {
  return ed.querySelector(`select#${id} option[selected]`);
}

function section(el: Element, ed: Document): SubServiceSection {
  const id = el.id;
  if (id === 'what-we-build' || id === 'included') {
    const arts = all(el, 'article');
    const ic = icons(ed, id === 'included' ? 'inc' : 'cap', arts);
    const strip = el.querySelector('.strip');
    return {
      type: 'capabilities',
      anchor: id,
      ...head(el),
      items: arts.map((a, i) => ({ title: txt(one(a, 'h3')), icon: ic[i], line: txt(one(a, 'p')) })),
      band: strip ? { heading: txt(one(strip, 'h3')), text: txtOrNull(strip.querySelector('p')), button: link(one(strip, 'a')) } : null,
    };
  }
  if (id === 'stack' || id === 'tools') {
    return {
      type: id === 'stack' ? 'technology' : 'tools',
      anchor: id,
      ...head(el),
      items: all(el, 'li.tech-tile').map((li) => ({
        code: txt(one(li, '.tech-mono')),
        name: txt(one(li, 'strong')),
        role: txt(one(li, '.small.muted')),
      })),
    };
  }
  if (id === 'process' || id === 'approach') {
    return {
      type: 'process',
      anchor: id,
      ...head(el),
      steps: all(el, '.process-step').map((s) => ({ title: txt(one(s, 'h3, h4')), line: txt(one(s, 'p')) })),
    };
  }
  if (id === 'core') {
    const tiles = all(el, 'li.feature-tile');
    const ic = icons(ed, 'core', tiles);
    return {
      type: 'features',
      anchor: id,
      ...head(el),
      items: tiles.map((t, i) => ({ title: txt(one(t, 'strong')), icon: ic[i], line: txt(one(t, '.small.muted')) })),
    };
  }
  if (el.querySelector('.standards')) {
    return {
      type: 'standards',
      anchor: id || null,
      ...head(el),
      items: all(el, '.stats > div').map((d) => ({ figure: txt(one(d, '.stat-num')), label: txt(one(d, '.stat-label')) })),
    };
  }
  if (id === 'engagement') {
    return {
      type: 'engagement',
      anchor: id,
      ...head(el),
      items: all(el, 'article').map((a) => ({
        title: txt(one(a, 'h3')),
        bestFor: txt(one(a, 'p')),
        points: all(a, 'li').map(txt),
        buttonLabel: txt(one(a, 'a')),
      })),
    };
  }
  if (id === 'work') {
    return { type: 'work', anchor: id, ...head(el), link: headLink(el), caseStudy: slugOf(one(el, '.case-row a.link').getAttribute('href')!) };
  }
  if (id === 'faq') {
    const btn = el.querySelector('.faq-split .stack a');
    return { type: 'faq', anchor: id, ...head(el), buttonLabel: btn ? txt(btn) : null, items: faqItems(el) };
  }
  if (id === 'related') {
    const cards = all(el, 'article, a.rel-tile');
    return {
      type: 'related',
      anchor: id,
      ...head(el),
      link: headLink(el),
      items: cards.map((c) => {
        const a = c.matches('a') ? c : one(c, 'a');
        return {
          name: txt(one(c, 'h3, strong')),
          line: txt(one(c, 'p, .small.muted')),
          href: hrefFor(a.getAttribute('href')!),
          linkLabel: c.matches('a') ? null : txt(a),
        };
      }),
    };
  }
  if (id === 'outcomes') {
    return { type: 'outcomes', anchor: id, ...head(el), items: all(el, '.card li').map(txt) };
  }
  if (id === 'offer') {
    const card = one(el, '.offer-card');
    const linked = all(ed, 'select').find((s) => s.querySelector('option[value=grow]'));
    const pick = linked?.querySelector('option[selected]');
    return {
      type: 'offer',
      anchor: id,
      ...head(el),
      points: all(el, '.split > .stack li').map(txt),
      linkedOffer: pick ? offerName(txt(pick)) : null,
      card: {
        tag: txt(one(card, '.tag')),
        heading: txt(one(card, 'h3')),
        bestFor: txtOrNull(card.querySelector('.offer-head p')),
        includes: kv(card, 'Includes'),
        timeline: kv(card, 'Typical timeline'),
        pricing: kv(card, "How it's priced"),
        labels: kvLabels(card),
      },
      buttonLabel: txt(one(card, 'a')),
    };
  }
  if (id === 'enquiry-section') {
    return {
      type: 'enquiry',
      anchor: id,
      eyebrow: txtOrNull(one(el, '.contact-grid > .stack .eyebrow')),
      heading: txt(one(el, '.contact-grid > .stack h2')),
      intro: txtOrNull(el.querySelector('.contact-grid > .stack p.lead')),
      service: need(one(el, 'select#f-service option[selected]').getAttribute('value'), 'pre-selected service'),
    };
  }
  throw new Error(`Unknown sub-service section: ${id || el.className}`);
}

/**
 * Pages whose website <title> breaks the CMS 60-character limit. The strict check would throw, so
 * the CMS editor's meta title is used instead, without its own " | Gigastack…" suffix.
 */
export const SEO_TITLE_FROM_CMS = new Set(['e-commerce']);

function seo(doc: Document, slug: string): Seo {
  if (!SEO_TITLE_FROM_CMS.has(slug)) return seoFromHead(doc);
  const base = seoFromHead(doc, { home: true });
  const cms = need(editor(slug).querySelector('#meta-title')?.getAttribute('value'), `${slug} CMS meta title`);
  return { ...base, metaTitle: cms.replace(/ \| Gigastack.*$/, '') };
}

function subService(slug: string, pillar: string, pillarLabel: string): SubService {
  const doc = loadPage(page(slug));
  const ed = editor(slug);
  const heroEl = one(doc, 'main section.hero');
  const layout = need(selected(ed, 'layout')?.getAttribute('value'), `${slug} layout`) as Layout;
  if (!LAYOUTS.includes(layout)) throw new Error(`${slug}: unknown layout ${layout}`);
  const hasForm = doc.querySelector('main #enquiry-section') !== null;
  if ((layout === 'sections-form') !== hasForm) throw new Error(`${slug}: layout ${layout} disagrees with the page`);
  const parent = txtOrNull(selected(ed, 'parent'));
  if (parent !== pillarLabel) throw new Error(`${slug}: CMS parent ${parent} is not the menu pillar ${pillarLabel}`);
  const name = pageName(doc);
  const bodies = all(doc, 'main > section').filter((s) => !s.matches('.hero') && !s.querySelector('.cta-band'));
  return {
    name,
    breadcrumb: breadcrumb(doc),
    slug,
    pillar,
    href: `/services/${pillar}/${slug}`,
    layout,
    hero: {
      eyebrow: txtOrNull(heroEl.querySelector('.eyebrow')),
      ...headlineParts(one(heroEl, 'h1')),
      lead: txt(one(heroEl, 'p.lead')),
      buttons: all(heroEl, '.hero-actions a').map(link),
      notes: all(heroEl, '.hero-note span').map(txt),
    },
    featuredImage: media(one(heroEl, 'img.media-hero')),
    sections: bodies.map((s) => section(s, ed)),
    showCtaBand: showCtaBand(doc),
    ctaBand: ctaBand(doc),
    seo: seo(doc, slug),
  };
}

/** Heading block of a pillar section: eyebrow, h2, first paragraph and its link or button. */
function sectionHead(section: Element, opts: { intro?: boolean } = {}): SectionHead {
  const h = head(section);
  const a = section.querySelector('.section-head > a.link') ?? section.querySelector('.split > .stack > a, .faq-split > .stack > a');
  return { ...h, intro: opts.intro === false ? null : h.intro, link: a ? link(a) : null };
}

function caseStudyCard(row: Element): CaseStudyCard {
  const a = one(row, 'a.link');
  return {
    slug: slugOf(a.getAttribute('href')!),
    href: hrefFor(a.getAttribute('href')!),
    sampleLabel: txtOrNull(row.querySelector('.tag-sample')),
    eyebrow: txtOrNull(row.querySelector('.eyebrow')),
    title: txt(one(row, 'h3')),
    summary: txt(one(row, 'p')),
    image: media(one(row, 'img')),
    stats: all(row, '.stats > div').map((s) => ({ value: txt(one(s, '.stat-num')), label: txt(one(s, '.stat-label')) })),
    linkLabel: txt(a),
  };
}

function service(slug: string, children: SubServiceSummary[]): Service {
  const doc = loadPage(page(slug));
  const ed = editor(slug);
  const heroEl = one(doc, 'main section.hero');
  const offerCard = one(doc, '#matching-offer .offer-card');
  const workEl = doc.querySelector('main #work');
  const work = doc.querySelector('#work .case-row a.link');
  const handover = all(doc, '#handover .stack > p').map(txt);
  const results = ['n13', 'n14', 'n15'].map((id) => need(ed.querySelector(`input#${id}`)?.getAttribute('value'), `${slug} results ${id}`));
  const sec = (id: string) => one(doc, `main section#${id}`);
  const grid = sec('services');
  const help = grid.querySelector('.strip, article.card-help');
  return {
    name: pageName(doc),
    breadcrumb: breadcrumb(doc),
    slug,
    href: `/services/${slug}`,
    eyebrow: txtOrNull(heroEl.querySelector('.eyebrow')),
    ...headlineParts(one(heroEl, 'h1')),
    lead: txt(one(heroEl, 'p.lead')),
    buttons: all(heroEl, '.hero-actions a').map(link),
    notes: all(heroEl, '.hero-note span').map(txt),
    sectionHeads: {
      whatYouGet: sectionHead(sec('what-you-get')),
      services: sectionHead(grid),
      soundFamiliar: sectionHead(sec('sound-familiar')),
      offer: sectionHead(sec('matching-offer')),
      results: sectionHead(sec('measuring-results')),
      handover: sectionHead(sec('handover'), { intro: false }),
      faq: sectionHead(sec('faq')),
    },
    subServiceCards: all(grid, 'article:not(.card-help)').map((a) => {
      const l = one(a, 'a');
      return { name: txt(one(a, 'h3')), line: txt(one(a, 'p')), href: hrefFor(l.getAttribute('href')!), linkLabel: txt(l) };
    }),
    servicesHelp: help
      ? {
          style: help.matches('article') ? 'card' : 'strip',
          heading: txt(one(help, 'h3')),
          text: txtOrNull(help.querySelector('p')),
          button: link(one(help, 'a')),
        }
      : null,
    offerCard: {
      tag: txt(one(offerCard, '.tag')),
      heading: txt(one(offerCard, 'h3')),
      bestFor: txtOrNull(offerCard.querySelector('.offer-head p')),
      buttonLabel: txt(one(offerCard, 'a')),
      labels: kvLabels(offerCard),
    },
    stats: all(sec('measuring-results'), '.stats > div').map((d) => ({ value: txt(one(d, '.stat-num')), label: txt(one(d, '.stat-label')) })),
    handoverQuote: txtOrNull(doc.querySelector('#handover blockquote')),
    work: workEl ? { head: sectionHead(workEl), caseStudy: caseStudyCard(one(workEl, '.case-row')) } : null,
    process: section(sec('process'), ed),
    engagement: section(sec('engagement'), ed),
    stack: section(sec('stack'), ed),
    core: section(sec('core'), ed),
    related: section(sec('related'), ed),
    painPoints: all(doc, '#sound-familiar .chip').map(txt),
    // The CMS "Offer" select; the website card tag says "Brand" on Branding, which is not an offer.
    offer: offerName(txt(need(selected(ed, 'offer'), `${slug} CMS offer`))),
    timeline: kv(offerCard, 'Typical timeline'),
    includes: kv(offerCard, 'Includes'),
    pricing: kv(offerCard, "How it's priced"),
    resultsPoints: results,
    handover: handover.length ? handover.join('\n\n') : null,
    relatedCaseStudy: work ? slugOf(work.getAttribute('href')!) : null,
    featuredImage: media(one(heroEl, 'img.media-hero')),
    whatYouGet: all(doc, '#what-you-get article').map((a) => ({ title: txt(one(a, 'h3')), line: txt(one(a, 'p')) })),
    faqs: faqItems(one(doc, '#faq')),
    subServices: children,
    showCtaBand: showCtaBand(doc),
    ctaBand: ctaBand(doc),
    seo: seoFromHead(doc),
  };
}

export function extractServices(): { list: ServiceList; services: Record<string, Service>; subServices: Record<string, SubService> } {
  const home = extractPage('home').services;
  const services: Record<string, Service> = {};
  const subServices: Record<string, SubService> = {};
  const items: ServiceSummary[] = [];
  for (const p of tree()) {
    for (const c of p.children) subServices[c] = subService(c, p.slug, p.label);
    const children = p.children.map((c) => ({ name: subServices[c].name, slug: c, href: subServices[c].href }));
    services[p.slug] = service(p.slug, children);
    const card = need(
      home.find((h) => h.href === p.href),
      `home card for ${p.slug}`,
    );
    items.push({ name: services[p.slug].name, slug: p.slug, href: p.href, summary: card.summary, subServices: children });
  }
  return { list: { items, hub: hub() }, services, subServices };
}

/** The Services hub page (gigastack-technology-services.html). */
function hub(): ServicesHub {
  const doc = loadPage(HUB);
  const [introEl, featuredEl, catalogueEl, stripEl] = all(doc, 'main > section');
  if (!introEl.matches('.intro') || !catalogueEl.querySelector('.svc-cats') || !stripEl.querySelector('.strip')) {
    throw new Error('Services hub sections are not in the expected order');
  }
  const strip = one(stripEl, '.strip');
  return {
    title: pageName(doc),
    breadcrumb: breadcrumb(doc),
    hero: {
      eyebrow: txtOrNull(introEl.querySelector('.eyebrow')),
      headline: txt(one(introEl, 'h1')),
      lead: txtOrNull(introEl.querySelector('p.lead')),
    },
    featured: all(featuredEl, 'article.service-card').map((c) => {
      const line = one(c, '.offer-line');
      return {
        name: txt(one(c, 'h2')),
        summary: txt(one(c, 'p')),
        image: media(one(c, 'img')),
        points: all(c, '.check-list li').map(txt),
        offerLabel: [...line.childNodes].filter((n) => n.nodeType === 3).map((n) => n.textContent!.trim()).join(' ').trim(),
        offers: all(line, '.tag-offer').map((t) => offerName(txt(t))),
        link: link(one(c, 'a.link')),
      };
    }),
    catalogue: {
      head: sectionHead(catalogueEl),
      categories: all(catalogueEl, 'article.svc-cat').map((c) => ({
        slug: c.id,
        name: txt(one(c, 'h3')),
        countLabel: txt(one(c, '.svc-count')),
        description: txt(one(c, 'p')),
        items: all(c, '.svc-list li').map(txt),
        link: link(one(c, 'a.link')),
      })),
    },
    strip: { heading: txt(one(strip, 'h2')), text: txtOrNull(strip.querySelector('p')), button: link(one(strip, 'a')) },
    showCtaBand: showCtaBand(doc),
    ctaBand: ctaBand(doc),
    // The website title (80 chars) is over 60: null, so the Settings default applies, as on home.
    seo: seoFromHead(doc, { home: true }),
  };
}

/** GET /services/{pillar}[/{slug}] for an unknown or unpublished page. */
export function notFound(kind: 'service' | 'sub-service') {
  return {
    type: 'https://gigastacktechnology.in/problems/not-found',
    title: 'Not found',
    status: 404,
    detail: kind === 'service' ? 'No published service has this slug.' : 'No published sub-service page has this slug under this service.',
    errors: {},
  };
}

/** The offer card's key-fact labels as the page writes them (apostrophes vary), or null when absent. */
function kvLabels(card: Element): { includes: string | null; timeline: string | null; pricing: string | null } {
  const find = (re: RegExp) => txtOrNull(all(card, 'dl.kv dt').find((d) => re.test(txt(d))));
  return { includes: find(/^Includes$/), timeline: find(/^Typical timeline$/), pricing: find(/^How it[’']s priced$/) };
}
