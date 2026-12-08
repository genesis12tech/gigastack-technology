// Insights (GET /insights, /insights/{slug}) from reference/website. Copy comes from the website
// pages; the CMS article editor and insights list are cross-checked (title, slug, topic, read time,
// related service). Read-only.
import { CMS_DIR, loadPage, media, txt, txtOrNull, type Media } from './dom.ts';
import { hrefFor, routeFor } from './navigation.ts';
import { ctaBand, seoFromHead, showCtaBand, type CtaBand, type Seo } from './pages.ts';
import { seoWithLongTitle, type ContentBlock } from './case-studies.ts';

type Link = { label: string; href: string };
export type Topic = 'web-design' | 'development' | 'marketing';
export type Insight = {
  name: string;
  breadcrumb: Link[];
  slug: string;
  href: string;
  title: string;
  topic: Topic;
  publishedOn: string;
  readTimeMinutes: number;
  author: string | null;
  featuredImage: Media;
  blocks: ContentBlock[];
  relatedService: { slug: string; name: string; summary: string; href: string; linkLabel: string } | null;
  labels: { onThisPage: string; relatedService: string };
  showCtaBand: boolean;
  ctaBand: CtaBand | null;
  seo: Seo;
};
export type InsightSummary = {
  slug: string;
  href: string;
  topic: Topic;
  title: string;
  publishedOn: string;
  readTimeMinutes: number;
  image: Media;
  linkLabel: string;
};
export type InsightsHub = {
  title: string;
  breadcrumb: Link[];
  eyebrow: string | null;
  headline: string;
  lead: string | null;
  filterLabel: string;
  allTopicsLabel: string;
  empty: { heading: string; text: string | null; link: Link | null };
  showCtaBand: boolean;
  ctaBand: CtaBand | null;
  seo: Seo;
};
export type InsightList = { items: InsightSummary[]; topics: Topic[]; hub: InsightsHub };

const LIST = 'gigastack-technology-insights.html';
const PREFIX = 'gigastack-technology-insight-';
const page = (slug: string) => `${PREFIX}${slug}.html`;
/** CMS article editor screens, by slug (only one exists). */
const EDITORS: Record<string, string> = { 'enquiry-form-fixes': 'gigastack-technology-article-editor.html' };
/** Topic labels as the website and the CMS "Topic" select write them (InsightTopic x-enum-labels). */
export const TOPIC_LABELS: Record<Topic, string> = { 'web-design': 'Web design', development: 'Development', marketing: 'Marketing' };

const need = <T>(x: T | null | undefined, what: string): T => {
  if (x == null) throw new Error(`insights: missing ${what}`);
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
  if (file === LIST) return 'listInsights/default.json';
  if (file.startsWith(PREFIX) && file.endsWith('.html')) return `getInsight/${file.slice(PREFIX.length, -'.html'.length)}.json`;
  return null;
}

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

/** The rendered meta line: "14 Oct 2026 · 6 min read" plus " · <author>" when there is one. */
export function metaLine(publishedOn: string, readTimeMinutes: number, author: string | null): string {
  const [y, m, d] = publishedOn.split('-').map(Number);
  const base = `${d} ${MONTHS[m - 1]} ${y} · ${readTimeMinutes} min read`;
  return author ? `${base} · ${author}` : base;
}

/** Parses a meta line back into its parts; throws on any other shape. */
function parseMeta(meta: string): { publishedOn: string; readTimeMinutes: number; author: string | null } {
  const m = /^(\d{1,2}) ([A-Z][a-z]{2}) (\d{4}) · (\d+) min read(?: · (.+))?$/.exec(meta);
  if (!m || !MONTHS.includes(m[2])) throw new Error(`Unexpected insight meta: ${meta}`);
  const out = {
    publishedOn: `${m[3]}-${String(MONTHS.indexOf(m[2]) + 1).padStart(2, '0')}-${m[1].padStart(2, '0')}`,
    readTimeMinutes: Number(m[4]),
    author: m[5] ?? null,
  };
  if (metaLine(out.publishedOn, out.readTimeMinutes, out.author) !== meta) throw new Error(`Meta line does not round-trip: ${meta}`);
  return out;
}

function topicOf(label: string): Topic {
  const t = (Object.keys(TOPIC_LABELS) as Topic[]).find((k) => TOPIC_LABELS[k] === label);
  if (!t) throw new Error(`Unknown topic label: ${label}`);
  return t;
}

function crumbs(doc: Document): { breadcrumb: Link[]; name: string } {
  const nav = one(doc, 'main nav.breadcrumb');
  return { name: txt(one(nav, '[aria-current=page]')), breadcrumb: all(nav, 'a').map(link) };
}

/** The article body (article.prose) as content blocks; anything else throws. */
function blocks(prose: Element): ContentBlock[] {
  return [...prose.children].map((el): ContentBlock => {
    if (el.matches('p')) return { type: 'paragraph', text: txt(el) };
    if (el.matches('h2, h3')) return { type: 'heading', level: el.matches('h2') ? 2 : 3, text: txt(el) };
    if (el.matches('blockquote')) {
      return { type: 'quote', text: txt(one(el, 'span')), attribution: txtOrNull(el.querySelector('cite, footer')) };
    }
    throw new Error(`Unknown article block <${el.tagName.toLowerCase()} class="${el.className}">`);
  });
}

function detail(slug: string, topicFromList: Topic): Insight {
  const doc = loadPage(page(slug));
  const intro = one(doc, 'main section.intro');
  const topic = topicOf(txt(one(intro, '.eyebrow')));
  if (topic !== topicFromList) throw new Error(`${slug}: eyebrow topic ${topic} is not the card data-topic ${topicFromList}`);
  const body = blocks(one(doc, 'main article.prose'));
  const toc = one(doc, 'main nav.toc');
  const tocLinks = all(toc, 'a').map(txt);
  const headings = body.flatMap((b) => (b.type === 'heading' ? [b.text] : []));
  if (JSON.stringify(tocLinks) !== JSON.stringify(headings)) throw new Error(`${slug}: "On this page" is not the heading list`);

  const relatedStack = need(
    all(doc, 'main section .stack').find((s) => txt(s.querySelector(':scope > .eyebrow')) === 'Related service'),
    `${slug} related service`,
  );
  const cards = all(relatedStack, 'article.service-card');
  if (cards.length > 1) throw new Error(`${slug}: more than one related service`);
  const related = cards[0]
    ? (() => {
        const a = one(cards[0], 'a.link');
        return {
          slug: slugOf(a.getAttribute('href')!),
          name: txt(one(cards[0], 'h3')),
          summary: txt(one(cards[0], 'p')),
          href: hrefFor(a.getAttribute('href')!),
          linkLabel: txt(a),
        };
      })()
    : null;

  const editorFile = EDITORS[slug];
  const editor = editorFile ? loadPage(editorFile, CMS_DIR) : undefined;
  const insight: Insight = {
    ...crumbs(doc),
    slug,
    href: `/insights/${slug}`,
    title: txt(one(intro, 'h1')),
    topic,
    ...parseMeta(txt(one(intro, '.meta'))),
    featuredImage: media(one(doc, 'main img.media-video')),
    blocks: body,
    relatedService: related,
    labels: { onThisPage: txt(one(toc, '.eyebrow')), relatedService: txt(one(relatedStack, ':scope > .eyebrow')) },
    showCtaBand: showCtaBand(doc),
    ctaBand: ctaBand(doc),
    seo: seoWithLongTitle(doc, editor),
  };
  if (editor) checkEditor(insight, editor);
  return insight;
}

/** The CMS article editor must hold the same title, slug, topic, read time and related service. */
function checkEditor(i: Insight, ed: Document): void {
  const pairs: [string, unknown, unknown][] = [
    ['title', i.title, ed.querySelector('#title')?.getAttribute('value')],
    ['slug', i.slug, ed.querySelector('#slug')?.getAttribute('value')],
    ['topic', TOPIC_LABELS[i.topic], txt(ed.querySelector('#topic option[selected]'))],
    ['read time', `${i.readTimeMinutes} min read`, ed.querySelector('#readtime')?.getAttribute('value')],
    ['related service', i.relatedService?.name ?? null, txtOrNull(ed.querySelector('#service option[selected]'))],
  ];
  for (const [what, site, cms] of pairs) {
    if (site !== cms) throw new Error(`${i.slug}: CMS ${what} ${JSON.stringify(cms)} is not ${JSON.stringify(site)}`);
  }
}

/** Published titles of the CMS insights list with their topic label ("Article · Web design"). */
function cmsList(): Map<string, string> {
  const doc = loadPage('gigastack-technology-insights-list.html', CMS_DIR);
  return new Map(
    all(doc, '#rows tr[data-status=published]').map((tr) => [txt(one(tr, 'strong')), txt(tr.querySelectorAll('td')[1]).replace(/^Article · /, '')]),
  );
}

function hub(doc: Document): InsightsHub {
  const intro = one(doc, 'main section.intro');
  const chips = one(doc, 'main .chips[role=group]');
  const empty = one(doc, 'main #insight-empty');
  const emptyLink = empty.querySelector('a.link');
  return {
    title: crumbs(doc).name,
    breadcrumb: crumbs(doc).breadcrumb,
    eyebrow: txtOrNull(intro.querySelector('.eyebrow')),
    headline: txt(one(intro, 'h1')),
    lead: txtOrNull(intro.querySelector('p.lead')),
    filterLabel: need(chips.getAttribute('aria-label'), 'topic chips label'),
    allTopicsLabel: txt(one(chips, '[data-topic=all]')),
    empty: {
      heading: txt(one(empty, 'h2')),
      text: txtOrNull(empty.querySelector('p')),
      link: emptyLink ? link(emptyLink) : null,
    },
    showCtaBand: showCtaBand(doc),
    ctaBand: ctaBand(doc),
    seo: seoFromHead(doc),
  };
}

export function extractInsights(): { list: InsightList; items: Record<string, Insight> } {
  const doc = loadPage(LIST);
  const topics = all(doc, 'main .chips[role=group] [data-topic]')
    .filter((a) => a.getAttribute('data-topic') !== 'all')
    .map((a) => {
      const t = a.getAttribute('data-topic') as Topic;
      if (TOPIC_LABELS[t] !== txt(a)) throw new Error(`Topic chip ${t} reads "${txt(a)}", not "${TOPIC_LABELS[t]}"`);
      return t;
    });
  const cms = cmsList();
  const items: Record<string, Insight> = {};
  const summaries: InsightSummary[] = all(doc, 'main #insight-list article.insight-card').map((card) => {
    const a = one(card, 'a.link');
    const slug = slugOf(a.getAttribute('href')!);
    const topic = card.getAttribute('data-topic') as Topic;
    if (!topics.includes(topic)) throw new Error(`${slug}: card topic ${topic} is not a chip`);
    const d = (items[slug] = detail(slug, topic));
    const meta = parseMeta(txt(one(card, '.meta')));
    const s: InsightSummary = {
      slug,
      href: hrefFor(a.getAttribute('href')!),
      topic,
      title: txt(one(card, 'h3')),
      publishedOn: meta.publishedOn,
      readTimeMinutes: meta.readTimeMinutes,
      image: media(one(card, 'img')),
      linkLabel: txt(a),
    };
    if (meta.author !== null) throw new Error(`${slug}: card meta has an author`);
    const same = [s.title, s.publishedOn, s.readTimeMinutes, s.image.alt].join('|') === [d.title, d.publishedOn, d.readTimeMinutes, d.featuredImage.alt].join('|');
    if (!same) throw new Error(`${slug}: card disagrees with the article page`);
    if (cms.get(s.title) !== TOPIC_LABELS[topic]) throw new Error(`${slug}: CMS list topic ${cms.get(s.title)} is not ${TOPIC_LABELS[topic]}`);
    return s;
  });
  if (cms.size !== summaries.length) throw new Error(`CMS lists ${cms.size} published insights, the website ${summaries.length}`);
  const dates = summaries.map((s) => s.publishedOn);
  if (JSON.stringify(dates) !== JSON.stringify([...dates].sort().reverse())) throw new Error('Insights are not newest first');
  return { list: { items: summaries, topics, hub: hub(doc) }, items };
}

/** GET /insights/{slug} for an unknown or unpublished article. */
export function notFound() {
  return {
    type: 'https://gigastacktechnology.in/problems/not-found',
    title: 'Not found',
    status: 404,
    detail: 'No published insight has this slug.',
    errors: {},
  };
}
