// Case studies (GET /case-studies, /case-studies/{slug}) from reference/website. Copy comes from the
// website pages; the CMS case-study editor and list are cross-checked (title, slug, basics, story,
// results, sample flag). Read-only.
import { CMS_DIR, loadPage, media, txt, txtOrNull, type Media } from './dom.ts';
import { extractNavigation, hrefFor, routeFor } from './navigation.ts';
import { ctaBand, seoFromHead, showCtaBand, type CtaBand, type Seo } from './pages.ts';
import { extractSettings } from './settings.ts';

type Link = { label: string; href: string };
type Stat = { value: string; label: string };
export type ContentBlock =
  | { type: 'heading'; level: 2 | 3; text: string }
  | { type: 'paragraph'; text: string }
  | { type: 'quote'; text: string; attribution: string | null }
  | { type: 'image'; media: Media; caption: string | null }
  | { type: 'stat'; value: string; label: string };
export type CaseStudyResult = Stat & { verified: true; source: 'client' };
export type CaseStudy = {
  name: string;
  breadcrumb: Link[];
  slug: string;
  href: string;
  title: string;
  sample: boolean;
  sampleLabel: string | null;
  industry: string;
  services: { name: string; slug: string; href: string }[];
  timeline: string | null;
  labels: Record<
    'industry' | 'services' | 'timeline' | 'context' | 'challenge' | 'solution' | 'results' | 'servicesUsed' | 'nextCaseStudy' | 'readNext',
    string
  >;
  featuredImage: Media;
  context: string;
  challenge: { heading: string; text: string };
  solution: { heading: string; text: string };
  resultsHeading: string;
  results: CaseStudyResult[];
  gallery: Media[];
  blocks: ContentBlock[];
  next: { slug: string; href: string; title: string } | null;
  showCtaBand: boolean;
  ctaBand: CtaBand | null;
  seo: Seo;
};
export type CaseStudySummary = {
  slug: string;
  href: string;
  sample: boolean;
  sampleLabel: string | null;
  eyebrow: string | null;
  industry: string;
  services: string[];
  title: string;
  summary: string;
  image: Media;
  stats: Stat[];
  linkLabel: string;
};
export type CaseStudiesHub = {
  title: string;
  breadcrumb: Link[];
  eyebrow: string | null;
  headline: string;
  lead: string | null;
  empty: { heading: string; text: string | null; buttons: Link[] };
  showCtaBand: boolean;
  ctaBand: CtaBand | null;
  seo: Seo;
};
export type CaseStudyList = {
  items: CaseStudySummary[];
  filters: { industries: string[]; services: string[] };
  hub: CaseStudiesHub;
};

const LIST = 'gigastack-technology-case-studies.html';
const PREFIX = 'gigastack-technology-case-study-';
const page = (slug: string) => `${PREFIX}${slug}.html`;
/** CMS editor screens, by slug (only the accounting firm has one). */
const EDITORS: Record<string, string> = { 'accounting-firm': 'gigastack-technology-case-study-editor-accounting.html' };

const need = <T>(x: T | null | undefined, what: string): T => {
  if (x == null) throw new Error(`case-studies: missing ${what}`);
  return x;
};
const one = (root: ParentNode, sel: string): Element => need(root.querySelector(sel), sel);
const all = (root: ParentNode, sel: string): Element[] => [...root.querySelectorAll(sel)];
const link = (a: Element): Link => ({ label: txt(a), href: hrefFor(need(a.getAttribute('href'), 'href')) });
const slugOf = (href: string) => {
  const r = routeFor(href);
  return r.slice(r.lastIndexOf('/') + 1);
};

/** Reference page file -> fixture path (relative to packages/contracts/fixtures), or null. */
export function fixtureFor(file: string): string | null {
  if (file === LIST) return 'listCaseStudies/default.json';
  if (file.startsWith(PREFIX) && file.endsWith('.html')) return `getCaseStudy/${file.slice(PREFIX.length, -'.html'.length)}.json`;
  return null;
}

/** Breadcrumb ancestors and the current item's text. */
function crumbs(doc: Document): { breadcrumb: Link[]; name: string } {
  const nav = one(doc, 'main nav.breadcrumb');
  return { name: txt(one(nav, '[aria-current=page]')), breadcrumb: all(nav, 'a').map(link) };
}

/**
 * SEO from <head>. A page whose title (without the " | Gigastack Technology" suffix) is over the
 * CMS 60-character limit stores a null title, so Settings.seo.defaultTitle applies; that is exactly
 * what the CMS editor shows for these pages (checked when an editor screen exists). Any other
 * problem (title off the pattern, description over 160) still throws.
 */
export function seoWithLongTitle(doc: Document, editor?: Document): Seo {
  const pattern = extractSettings().seo.titlePattern as string;
  const suffix = pattern.slice(pattern.indexOf('{page}') + '{page}'.length);
  const title = txt(doc.querySelector('head title'));
  if (!title.endsWith(suffix)) throw new Error(`SEO title off the pattern: ${title}`);
  if (title.length - suffix.length <= 60) return seoFromHead(doc);
  const seo = seoFromHead(doc, { home: true });
  const description = doc.querySelector('head meta[name=description]')?.getAttribute('content');
  if (description && seo.metaDescription === null) throw new Error(`SEO description over 160: ${description}`);
  if (editor) {
    const cms = editor.querySelector('#meta-title')?.getAttribute('value');
    if (cms !== extractSettings().seo.defaultTitle) throw new Error(`CMS meta title is not the Settings default: ${cms}`);
  }
  return seo;
}

/** Labelled column (eyebrow + h2 + text) of the story split. */
function storyPart(doc: Document, label: string): { heading: string; text: string } {
  const col = need(
    all(doc, 'main .split-2 > .stack').find((s) => txt(s.querySelector('.eyebrow')) === label),
    `story column ${label}`,
  );
  return { heading: txt(one(col, 'h2')), text: txt(one(col, 'p')) };
}

/** A section's .stack whose eyebrow reads `label`. */
function stackByEyebrow(doc: Document, label: string): Element {
  return need(
    all(doc, 'main section .stack').find((s) => txt(s.querySelector(':scope > .eyebrow')) === label),
    `section ${label}`,
  );
}

const stats = (root: Element): Stat[] =>
  all(root, '.stats > div').map((d) => ({ value: txt(one(d, '.stat-num')), label: txt(one(d, '.stat-label')) }));

function detail(slug: string, sample: boolean, order: string[], titles: Record<string, string>): CaseStudy {
  const doc = loadPage(page(slug));
  const intro = one(doc, 'main section.intro');
  const meta = (key: string) => {
    const item = need(
      all(intro, '.meta-item').find((m) => txt(m.querySelector('.meta-key')) === key),
      `${slug} meta ${key}`,
    );
    return { key: txt(one(item, '.meta-key')), value: txtOrNull(item.querySelector('.meta-value')) };
  };
  const industry = meta('Industry');
  const servicesMeta = meta('Services');
  const timeline = meta('Timeline');
  const eyebrow = txt(one(intro, '.eyebrow'));
  if (eyebrow !== industry.value) throw new Error(`${slug}: eyebrow ${eyebrow} is not the industry ${industry.value}`);

  const used = stackByEyebrow(doc, 'Services used');
  const services = all(used, 'a.chip').map((a) => {
    const href = hrefFor(a.getAttribute('href')!);
    return { name: txt(a), slug: slugOf(a.getAttribute('href')!), href };
  });
  if (services.map((s) => s.name).join(' + ') !== servicesMeta.value) {
    throw new Error(`${slug}: Services meta ${servicesMeta.value} is not the chips joined with " + "`);
  }

  const resultsEl = stackByEyebrow(doc, 'Results');
  const nextCard = one(doc, 'main a.next-case');
  const nextSlug = slugOf(nextCard.getAttribute('href')!);
  const expectedNext = order.length > 1 ? order[(order.indexOf(slug) + 1) % order.length] : null;
  if (nextSlug !== expectedNext) throw new Error(`${slug}: next case study ${nextSlug} is not ${expectedNext} (list order)`);
  const nextTitle = txt(one(nextCard, '.h4'));
  if (nextTitle !== titles[nextSlug]) throw new Error(`${slug}: next title ${nextTitle} is not ${titles[nextSlug]}`);

  const tag = txtOrNull(intro.querySelector('.tag-sample'));
  if (Boolean(tag) !== sample) throw new Error(`${slug}: sample tag on the page (${tag}) disagrees with the CMS list`);
  const featured = one(doc, 'main img.media-video');
  const editorFile = EDITORS[slug];
  const editor = editorFile ? loadPage(editorFile, CMS_DIR) : undefined;

  const cs: CaseStudy = {
    ...crumbs(doc),
    slug,
    href: `/case-studies/${slug}`,
    title: txt(one(intro, 'h1')),
    sample,
    sampleLabel: tag,
    industry: need(industry.value, `${slug} industry`),
    services,
    timeline: timeline.value,
    labels: {
      industry: industry.key,
      services: servicesMeta.key,
      timeline: timeline.key,
      context: 'Context',
      challenge: 'Challenge',
      solution: 'Solution',
      results: 'Results',
      servicesUsed: 'Services used',
      nextCaseStudy: txt(one(nextCard, '.eyebrow')),
      readNext: txt(one(nextCard, '.link')),
    },
    featuredImage: media(featured),
    context: txt(one(stackByEyebrow(doc, 'Context'), 'p')),
    challenge: storyPart(doc, 'Challenge'),
    solution: storyPart(doc, 'Solution'),
    resultsHeading: txt(one(resultsEl, 'h2')),
    // A published result is always verified by the client (the CMS blocks publishing otherwise).
    results: stats(resultsEl).map((s) => ({ ...s, verified: true as const, source: 'client' as const })),
    gallery: all(doc, 'main .gallery img').map(media),
    blocks: [],
    next: { slug: nextSlug, href: hrefFor(nextCard.getAttribute('href')!), title: nextTitle },
    showCtaBand: showCtaBand(doc),
    ctaBand: ctaBand(doc),
    seo: seoWithLongTitle(doc, editor),
  };
  if (editor) checkEditor(cs, editor);
  return cs;
}

/** The CMS editor must hold the same basics, story and results (and every result verified). */
function checkEditor(cs: CaseStudy, ed: Document): void {
  const val = (id: string) => ed.querySelector(`#${id}`)?.getAttribute('value') ?? null;
  const area = (id: string) => txt(ed.querySelector(`textarea#${id}`));
  const pairs: [string, unknown, unknown][] = [
    ['title', cs.title, val('title')],
    ['slug', cs.slug, val('slug')],
    ['industry', cs.industry, val('industry')],
    ['services', cs.services.map((s) => s.name).join(', '), val('services')],
    ['timeline', cs.timeline, val('timeline')],
    ['context', cs.context, area('ctx')],
    ['challenge', cs.challenge.text, area('chal')],
    ['solution', cs.solution.text, area('sol')],
    ['sample', cs.sample, ed.querySelector('#sample-tag')?.getAttribute('aria-checked') === 'true'],
  ];
  const rows = all(ed, '#results input[id$="-v"]').map((v) => {
    const n = v.id.slice(0, -2);
    return { value: v.getAttribute('value'), label: val(`${n}-l`), verified: ed.querySelector(`#${n}-ok`)?.hasAttribute('checked') };
  });
  pairs.push(['results', cs.results.map((r) => [r.value, r.label, true]), rows.map((r) => [r.value, r.label, r.verified])]);
  pairs.push(['gallery', cs.gallery.length, all(ed, '[data-gallery] img').length]);
  for (const [what, site, cms] of pairs) {
    if (JSON.stringify(site) !== JSON.stringify(cms)) throw new Error(`${cs.slug}: CMS ${what} ${JSON.stringify(cms)} is not ${JSON.stringify(site)}`);
  }
}

/** Titles of the CMS case-studies list, with whether each is a sample ("Case study · Sample"). */
function cmsList(): Map<string, boolean> {
  const doc = loadPage('gigastack-technology-case-studies-list.html', CMS_DIR);
  return new Map(
    all(doc, '#rows tr[data-status=published]').map((tr) => [txt(one(tr, 'strong')), /· Sample$/.test(txt(tr.querySelectorAll('td')[1]))]),
  );
}

function hub(doc: Document): CaseStudiesHub {
  const intro = one(doc, 'main section.intro');
  const empty = one(doc, 'main #case-empty');
  return {
    title: crumbs(doc).name,
    breadcrumb: crumbs(doc).breadcrumb,
    eyebrow: txtOrNull(intro.querySelector('.eyebrow')),
    headline: txt(one(intro, 'h1')),
    lead: txtOrNull(intro.querySelector('p.lead')),
    empty: {
      heading: txt(one(empty, 'h2')),
      text: txtOrNull(empty.querySelector('p')),
      buttons: all(empty, '.hero-actions a').map(link),
    },
    showCtaBand: showCtaBand(doc),
    ctaBand: ctaBand(doc),
    seo: seoFromHead(doc),
  };
}

export function extractCaseStudies(): { list: CaseStudyList; items: Record<string, CaseStudy> } {
  const doc = loadPage(LIST);
  const rows = all(doc, 'main #case-list article.case-row');
  const cms = cmsList();
  const order = rows.map((r) => slugOf(one(r, 'a.link').getAttribute('href')!));
  const titles = Object.fromEntries(rows.map((r, i) => [order[i], txt(one(r, 'h3'))]));
  const items: Record<string, CaseStudy> = {};
  const summaries: CaseStudySummary[] = rows.map((row, i) => {
    const slug = order[i];
    const title = titles[slug];
    const sample = need(cms.get(title), `CMS list row for ${title}`);
    const cs = (items[slug] = detail(slug, sample, order, titles));
    const a = one(row, 'a.link');
    const card: CaseStudySummary = {
      slug,
      href: hrefFor(a.getAttribute('href')!),
      sample,
      sampleLabel: txtOrNull(row.querySelector('.tag-sample')),
      eyebrow: txtOrNull(row.querySelector('.eyebrow')),
      industry: cs.industry,
      services: cs.services.map((s) => s.slug),
      title,
      summary: txt(one(row, 'p')),
      image: media(one(row, 'img')),
      stats: stats(row),
      linkLabel: txt(a),
    };
    if (card.title !== cs.title) throw new Error(`${slug}: card title is not the page h1`);
    if (card.eyebrow && !card.eyebrow.startsWith(`${cs.industry} · `)) throw new Error(`${slug}: card eyebrow does not start with the industry`);
    if (card.image.alt !== cs.featuredImage.alt) throw new Error(`${slug}: card image alt differs from the featured image`);
    const firstTwo = cs.results.slice(0, 2).map(({ value, label }) => ({ value, label }));
    if (JSON.stringify(card.stats) !== JSON.stringify(firstTwo)) throw new Error(`${slug}: card stats are not the first two results`);
    return card;
  });
  if (cms.size !== summaries.length) throw new Error(`CMS lists ${cms.size} published case studies, the website ${summaries.length}`);

  const menu = extractNavigation().megaMenu.pillars.map((p) => p.href.split('/').pop()!);
  const used = new Set(summaries.flatMap((s) => s.services));
  const unknown = [...used].filter((s) => !menu.includes(s));
  if (unknown.length) throw new Error(`Case-study services not in the menu: ${unknown.join(', ')}`);
  return {
    list: {
      items: summaries,
      filters: {
        industries: [...new Set(summaries.map((s) => s.industry))],
        services: menu.filter((s) => used.has(s)),
      },
      hub: hub(doc),
    },
    items,
  };
}

/** GET /case-studies/{slug} for an unknown or unpublished case study. */
export function notFound() {
  return {
    type: 'https://gigastacktechnology.in/problems/not-found',
    title: 'Not found',
    status: 404,
    detail: 'No published case study has this slug.',
    errors: {},
  };
}
