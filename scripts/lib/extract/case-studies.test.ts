import { test } from 'node:test';
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { loadSpec, validateFixture } from '../contracts/spec.ts';
import { CMS_DIR, loadPage, txt } from './dom.ts';
import { strings, uncovered } from './coverage.ts';
import { extractPage } from './pages.ts';
import { extractServices } from './services.ts';
import { extractSettings } from './settings.ts';
import { extractCaseStudies, fixtureFor, notFound } from './case-studies.ts';

const DIST = fileURLToPath(new URL('../../../packages/contracts/dist/openapi.json', import.meta.url));
const IMAGES = new URL('../../../apps/web/public/images/', import.meta.url);
const { list, items } = extractCaseStudies();
const spec = () => loadSpec(DIST);
const LIST = 'gigastack-technology-case-studies.html';
const file = (slug: string) => `gigastack-technology-case-study-${slug}.html`;
const all = Object.values(items);

test('3 case studies are extracted', () => {
  assert.deepEqual(Object.keys(items).sort(), ['accounting-firm', 'd2c-skincare', 'logistics-saas']);
  for (const c of all) assert.equal(c.href, `/case-studies/${c.slug}`);
});

test('every blocks[].type is in the ContentBlock enum', () => {
  const types = Object.keys(spec().components.schemas.ContentBlock.discriminator.mapping);
  assert.deepEqual(types.sort(), ['heading', 'image', 'paragraph', 'quote', 'stat']);
  for (const c of all) for (const b of c.blocks) assert.ok(types.includes(b.type), `${c.slug}: ${b.type}`);
});

test('every image url (featured, gallery, card, image blocks) exists in apps/web/public/images', () => {
  const urls = [
    ...all.flatMap((c) => [c.featuredImage.url, ...c.gallery.map((g) => g.url), ...c.blocks.flatMap((b) => (b.type === 'image' ? [b.media.url] : []))]),
    ...list.items.map((s) => s.image.url),
  ];
  assert.ok(urls.length >= 8);
  for (const u of urls) {
    assert.match(u, /^\/images\/[0-9a-f]{16}\.(jpg|png|webp)$/);
    assert.ok(existsSync(new URL(u.replace(/^\/images\//, ''), IMAGES)), u);
  }
  assert.equal(items['accounting-firm'].gallery.length, 2);
});

test('every fixture validates; a block of unknown type, an unverified result and 3 gallery images are rejected', () => {
  for (const c of all) assert.deepEqual(validateFixture(spec(), `getCaseStudy/${c.slug}.json`, c).errors, [], c.slug);
  assert.deepEqual(validateFixture(spec(), 'listCaseStudies/default.json', list).errors, []);
  const c = items['accounting-firm'];
  const rel = 'getCaseStudy/accounting-firm.json';
  assert.equal(validateFixture(spec(), rel, { ...c, blocks: [{ type: 'carousel', text: 'x' }] }).ok, false);
  assert.deepEqual(validateFixture(spec(), rel, { ...c, blocks: [{ type: 'paragraph', text: 'x' }] }).errors, []);
  const unverified = { ...c, results: c.results.map((r, i) => (i === 0 ? { ...r, verified: false } : r)) };
  assert.equal(validateFixture(spec(), rel, unverified).ok, false);
  assert.equal(validateFixture(spec(), rel, { ...c, gallery: [...c.gallery, c.gallery[0]] }).ok, false);
  assert.equal(validateFixture(spec(), rel, { ...c, results: [] }).ok, false);
});

test('list item slugs equal the detail fixture keys, in page order', () => {
  assert.deepEqual(list.items.map((s) => s.slug).sort(), Object.keys(items).sort());
  assert.deepEqual(
    list.items.map((s) => s.slug),
    ['accounting-firm', 'logistics-saas', 'd2c-skincare'],
  );
  for (const s of list.items) {
    assert.equal(s.title, items[s.slug].title);
    assert.equal(s.href, items[s.slug].href);
    assert.equal(s.industry, items[s.slug].industry);
    assert.deepEqual(s.services, items[s.slug].services.map((x) => x.slug));
    assert.equal(s.sample, items[s.slug].sample);
  }
});

test('card stats are the first two results; every result is verified by the client', () => {
  for (const s of list.items) {
    assert.deepEqual(
      s.stats,
      items[s.slug].results.slice(0, 2).map(({ value, label }) => ({ value, label })),
    );
  }
  for (const c of all) for (const r of c.results) assert.deepEqual([r.verified, r.source], [true, 'client']);
});

test('summaries agree with the case-study cards on home, the pillar pages and the sub-service pages', () => {
  const { services, subServices } = extractServices();
  const cards = [
    ...extractPage('home').featuredCaseStudies,
    ...Object.values(services).flatMap((s) => (s.work ? [s.work.caseStudy] : [])),
    ...Object.values(subServices).flatMap((s) => s.sections.flatMap((x) => (x.type === 'work' ? [x.caseStudy] : []))),
  ];
  assert.ok(cards.length >= 4);
  for (const card of cards) {
    const s = list.items.find((x) => x.slug === card.slug);
    assert.ok(s, card.slug);
    const { sampleLabel, ...rest } = card;
    const picked = Object.fromEntries(Object.keys(rest).map((k) => [k, (s as Record<string, unknown>)[k]]));
    assert.deepEqual(picked, rest, card.slug);
    // The list page tags "Sample case study"; home, pillar and detail pages use the long tag.
    assert.equal(sampleLabel, items[card.slug].sampleLabel);
  }
  assert.equal(list.items[0].sampleLabel, 'Sample case study');
  assert.equal(items['accounting-firm'].sampleLabel, 'Sample case study — replaced by approved work');
});

test('filters come from the list page: industries from the card eyebrows, services from the case studies', () => {
  assert.deepEqual(list.filters.industries, ['Professional services', 'B2B SaaS', 'E-commerce']);
  assert.deepEqual(list.filters.services, ['web-design', 'web-development', 'digital-marketing']);
});

test('the accounting firm agrees with its CMS editor', () => {
  const ed = loadPage('gigastack-technology-case-study-editor-accounting.html', CMS_DIR);
  const c = items['accounting-firm'];
  const val = (id: string) => ed.querySelector(`#${id}`)!.getAttribute('value');
  assert.equal(c.title, val('title'));
  assert.equal(c.slug, val('slug'));
  assert.equal(c.industry, val('industry'));
  assert.equal(c.timeline, val('timeline'));
  assert.deepEqual(c.services.map((s) => s.name).join(', '), val('services'));
  assert.equal(c.context, txt(ed.querySelector('#ctx')));
  assert.equal(c.challenge.text, txt(ed.querySelector('#chal')));
  assert.equal(c.solution.text, txt(ed.querySelector('#sol')));
  assert.deepEqual(
    c.results.map((r) => [r.value, r.label]),
    [1, 2, 3].map((i) => [val(`r${i}-v`), val(`r${i}-l`)]),
  );
  assert.equal(c.sample, true);
});

test('next case study follows the list order and wraps', () => {
  assert.deepEqual(
    list.items.map((s) => items[s.slug].next?.slug),
    ['logistics-saas', 'd2c-skincare', 'accounting-firm'],
  );
  assert.equal(items['d2c-skincare'].next?.title, items['accounting-firm'].title);
});

test('CTA band and SEO: band shown with Settings copy; over-60 titles are null, descriptions kept', () => {
  for (const c of [...all, list.hub]) {
    assert.equal(c.showCtaBand, true);
    assert.equal(c.ctaBand, null);
  }
  for (const c of all) {
    assert.equal(c.seo.metaTitle, null, c.slug);
    assert.equal(c.seo.metaDescription, loadPage(file(c.slug)).querySelector('head meta[name=description]')!.getAttribute('content'));
  }
  assert.equal(list.hub.seo.metaTitle, 'Case studies — proof, not promises');
});

test('fixtureFor maps the case-study pages; 404 is a Problem', () => {
  assert.equal(fixtureFor(LIST), 'listCaseStudies/default.json');
  assert.equal(fixtureFor(file('d2c-skincare')), 'getCaseStudy/d2c-skincare.json');
  assert.equal(fixtureFor('gigastack-technology-insights.html'), null);
  assert.deepEqual(validateFixture(spec(), 'getCaseStudy/404.json', notFound()).errors, []);
});

test('every visible <main> text on the list and the 3 case-study pages is in its own fixture (or an allowed source)', () => {
  const band = new Set(strings(extractSettings().footer.cta));
  const shared = (t: string, el: Element, c: string[]) =>
    (t === 'Home' && el.closest('nav.breadcrumb') !== null) || (el.closest('.cta-band') !== null && c.some((x) => band.has(x)));
  const missing: Record<string, string[]> = {};
  for (const c of all) {
    // The "Services" meta value is the services' names joined with " + " (rendered, not stored).
    const joined = c.services.map((s) => s.name).join(' + ');
    const m = uncovered(file(c.slug), c, (t, el, cand) => shared(t, el, cand) || (el.matches('.meta-value') && t === joined));
    if (m.length) missing[c.slug] = m;
  }
  const m = uncovered(LIST, list, shared);
  if (m.length) missing.list = m;
  assert.deepEqual(missing, {});
  // Not vacuous.
  assert.ok(uncovered(file('accounting-firm'), {}).length > 20);
  assert.ok(uncovered(LIST, {}).length > 20);
});
