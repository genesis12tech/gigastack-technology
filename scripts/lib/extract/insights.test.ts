import { test } from 'node:test';
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { loadSpec, validateFixture } from '../contracts/spec.ts';
import { CMS_DIR, loadPage, txt } from './dom.ts';
import { strings, uncovered } from './coverage.ts';
import { extractPage } from './pages.ts';
import { extractSettings } from './settings.ts';
import { extractInsights, fixtureFor, metaLine, notFound, TOPIC_LABELS } from './insights.ts';

const DIST = fileURLToPath(new URL('../../../packages/contracts/dist/openapi.json', import.meta.url));
const IMAGES = new URL('../../../apps/web/public/images/', import.meta.url);
const { list, items } = extractInsights();
const spec = () => loadSpec(DIST);
const LIST = 'gigastack-technology-insights.html';
const file = (slug: string) => `gigastack-technology-insight-${slug}.html`;
const all = Object.values(items);

test('3 insights are extracted', () => {
  assert.deepEqual(Object.keys(items).sort(), ['enquiry-form-fixes', 'mobile-performance', 'service-pages']);
  for (const i of all) assert.equal(i.href, `/insights/${i.slug}`);
});

test('every blocks[].type is in the ContentBlock enum; articles use the editor kinds (heading, paragraph, quote)', () => {
  const types = Object.keys(spec().components.schemas.ContentBlock.discriminator.mapping);
  for (const i of all) {
    assert.ok(i.blocks.length > 0, i.slug);
    for (const b of i.blocks) {
      assert.ok(types.includes(b.type), `${i.slug}: ${b.type}`);
      assert.ok(['heading', 'paragraph', 'quote'].includes(b.type), `${i.slug}: ${b.type}`);
    }
  }
  const first = items['enquiry-form-fixes'].blocks;
  assert.deepEqual(first[1], { type: 'heading', level: 2, text: '1. Ask only what you need' });
  assert.deepEqual(
    first.find((b) => b.type === 'quote'),
    { type: 'quote', text: 'Save first, confirm second. Success should mean the enquiry is safely stored.', attribution: null },
  );
});

test('every image url (featured, card, image blocks) exists in apps/web/public/images', () => {
  const urls = [
    ...all.flatMap((i) => [i.featuredImage.url, ...i.blocks.flatMap((b) => (b.type === 'image' ? [b.media.url] : []))]),
    ...list.items.map((s) => s.image.url),
  ];
  assert.equal(urls.length, 6);
  for (const u of urls) assert.ok(existsSync(new URL(u.replace(/^\/images\//, ''), IMAGES)), u);
});

test('readTimeMinutes is a positive integer; 0 and 6.5 are rejected', () => {
  for (const i of [...all, ...list.items]) assert.ok(Number.isInteger(i.readTimeMinutes) && i.readTimeMinutes > 0, i.slug);
  assert.equal(items['mobile-performance'].readTimeMinutes, 8);
  const i = items['enquiry-form-fixes'];
  const rel = 'getInsight/enquiry-form-fixes.json';
  assert.equal(validateFixture(spec(), rel, { ...i, readTimeMinutes: 0 }).ok, false);
  assert.equal(validateFixture(spec(), rel, { ...i, readTimeMinutes: 6.5 }).ok, false);
});

test('every fixture validates; a block of unknown type, an unknown topic and an empty body are rejected', () => {
  for (const i of all) assert.deepEqual(validateFixture(spec(), `getInsight/${i.slug}.json`, i).errors, [], i.slug);
  assert.deepEqual(validateFixture(spec(), 'listInsights/default.json', list).errors, []);
  const i = items['enquiry-form-fixes'];
  const rel = 'getInsight/enquiry-form-fixes.json';
  assert.equal(validateFixture(spec(), rel, { ...i, blocks: [...i.blocks, { type: 'video', url: 'x' }] }).ok, false);
  assert.equal(validateFixture(spec(), rel, { ...i, topic: 'news' }).ok, false);
  assert.equal(validateFixture(spec(), rel, { ...i, blocks: [] }).ok, false);
  assert.deepEqual(validateFixture(spec(), rel, { ...i, relatedService: null }).errors, []);
});

test('list item slugs equal the detail fixture keys, in page order', () => {
  assert.deepEqual(list.items.map((s) => s.slug).sort(), Object.keys(items).sort());
  assert.deepEqual(
    list.items.map((s) => s.slug),
    ['enquiry-form-fixes', 'mobile-performance', 'service-pages'],
  );
  for (const s of list.items) {
    const d = items[s.slug];
    assert.deepEqual([s.title, s.href, s.topic, s.publishedOn, s.readTimeMinutes], [d.title, d.href, d.topic, d.publishedOn, d.readTimeMinutes]);
  }
});

test('topics are the list page data-topic values; each card topic is its data-topic', () => {
  const doc = loadPage(LIST);
  const chips = [...doc.querySelectorAll('main .chips [data-topic]')].map((a) => a.getAttribute('data-topic')).filter((t) => t !== 'all');
  assert.deepEqual(list.topics, chips);
  assert.deepEqual(list.topics, ['web-design', 'development', 'marketing']);
  assert.deepEqual(
    spec().components.schemas.InsightTopic.enum,
    list.topics,
  );
  const cards = [...doc.querySelectorAll('main article.insight-card')].map((c) => c.getAttribute('data-topic'));
  assert.deepEqual(list.items.map((s) => s.topic), cards);
  assert.deepEqual(spec().components.schemas.InsightTopic['x-enum-labels'], TOPIC_LABELS);
});

test('summaries agree with the home insight cards', () => {
  const cards = extractPage('home').insights;
  assert.equal(cards.length, 3);
  for (const card of cards) {
    const s = list.items.find((x) => x.slug === card.slug);
    assert.ok(s, card.slug);
    const picked = Object.fromEntries(Object.keys(card).map((k) => [k, (s as Record<string, unknown>)[k]]));
    assert.deepEqual(picked, card, card.slug);
  }
});

test('related service cards agree with the home service cards', () => {
  const home = extractPage('home').services;
  for (const i of all) {
    assert.ok(i.relatedService, i.slug);
    const card = home.find((c) => c.href === i.relatedService!.href);
    assert.ok(card, i.slug);
    assert.deepEqual(
      [i.relatedService!.name, i.relatedService!.summary, i.relatedService!.linkLabel],
      [card.name, card.summary, card.linkLabel],
    );
  }
  assert.equal(items['service-pages'].relatedService?.slug, 'digital-marketing');
});

test('enquiry-form-fixes agrees with the CMS article editor (title, slug, topic, read time, related service)', () => {
  const ed = loadPage('gigastack-technology-article-editor.html', CMS_DIR);
  const i = items['enquiry-form-fixes'];
  assert.equal(i.title, ed.querySelector('#title')!.getAttribute('value'));
  assert.equal(i.slug, ed.querySelector('#slug')!.getAttribute('value'));
  assert.equal(`${i.readTimeMinutes} min read`, ed.querySelector('#readtime')!.getAttribute('value'));
  const labels = spec().components.schemas.InsightTopic['x-enum-labels'];
  assert.equal(labels[i.topic], txt(ed.querySelector('#topic option[selected]')));
  assert.equal(i.relatedService?.name, txt(ed.querySelector('#service option[selected]')));
});

test('CTA band and SEO: band shown with Settings copy; over-60 titles are null, descriptions kept', () => {
  for (const x of [...all, list.hub]) {
    assert.equal(x.showCtaBand, true);
    assert.equal(x.ctaBand, null);
  }
  for (const i of all) {
    assert.equal(i.seo.metaTitle, null, i.slug);
    assert.equal(i.seo.metaDescription, loadPage(file(i.slug)).querySelector('head meta[name=description]')!.getAttribute('content'));
  }
  assert.equal(list.hub.seo.metaTitle, 'Insights — practical thinking on websites that convert');
});

test('fixtureFor maps the insight pages; 404 is a Problem', () => {
  assert.equal(fixtureFor(LIST), 'listInsights/default.json');
  assert.equal(fixtureFor(file('service-pages')), 'getInsight/service-pages.json');
  assert.equal(fixtureFor('gigastack-technology-case-studies.html'), null);
  assert.deepEqual(validateFixture(spec(), 'getInsight/404.json', notFound()).errors, []);
});

test('every visible <main> text on the list and the 3 insight pages is in its own fixture (or an allowed source)', () => {
  const band = new Set(strings(extractSettings().footer.cta));
  const topicLabels = new Set(strings(spec().components.schemas.InsightTopic['x-enum-labels']));
  const shared = (t: string, el: Element, c: string[]) =>
    (t === 'Home' && el.closest('nav.breadcrumb') !== null) ||
    (el.closest('.cta-band') !== null && c.some((x) => band.has(x))) ||
    // Topic labels (filter chips, detail eyebrow) are the InsightTopic x-enum-labels.
    ((el.matches('.chip[data-topic]') || el.matches('.intro .eyebrow')) && topicLabels.has(t));
  const missing: Record<string, string[]> = {};
  for (const i of all) {
    // The meta line "14 Oct 2026 · 6 min read · Gigastack Technology team" is rendered from the data.
    const m = uncovered(file(i.slug), i, (t, el, c) => shared(t, el, c) || (el.matches('.meta') && t === metaLine(i.publishedOn, i.readTimeMinutes, i.author)));
    if (m.length) missing[i.slug] = m;
  }
  const m = uncovered(LIST, list, (t, el, c) => {
    if (shared(t, el, c)) return true;
    const card = el.closest('article.insight-card');
    const s = card && list.items.find((x) => card.querySelector(`a[href$="insight-${x.slug}.html"]`));
    return Boolean(s && el.matches('.meta') && t === metaLine(s.publishedOn, s.readTimeMinutes, null));
  });
  if (m.length) missing.list = m;
  assert.deepEqual(missing, {});
  assert.ok(uncovered(file('enquiry-form-fixes'), {}).length > 20);
  assert.ok(uncovered(LIST, {}).length > 10);
});

test('metaLine formats the date, read time and optional author', () => {
  assert.equal(metaLine('2026-10-02', 8, null), '2 Oct 2026 · 8 min read');
  assert.equal(metaLine('2026-10-14', 6, 'Gigastack Technology team'), '14 Oct 2026 · 6 min read · Gigastack Technology team');
});
