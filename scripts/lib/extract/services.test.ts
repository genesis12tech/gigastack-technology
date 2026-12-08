import { test } from 'node:test';
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { JSDOM } from 'jsdom';
import { loadSpec, validateFixture } from '../contracts/spec.ts';
import { loadPage, txt } from './dom.ts';
import { extractNavigation } from './navigation.ts';
import { extractSettings } from './settings.ts';
import { extractPage } from './pages.ts';
import { extractServices, fixtureFor, headlineParts, LAYOUTS, notFound } from './services.ts';

const DIST = fileURLToPath(new URL('../../../packages/contracts/dist/openapi.json', import.meta.url));
const IMAGES = new URL('../../../apps/web/public/images/', import.meta.url);
const { list, services, subServices } = extractServices();
const spec = () => loadSpec(DIST);
const file = (slug: string) => `gigastack-technology-service-${slug}.html`;

test('5 pillar services and 27 sub-services', () => {
  assert.equal(Object.keys(services).length, 5);
  assert.equal(Object.keys(subServices).length, 27);
});

test('every sub-service layout is one of the 3 CMS layouts', () => {
  assert.deepEqual([...LAYOUTS], ['sections', 'sections-form', 'article']);
  for (const s of Object.values(subServices)) assert.ok(LAYOUTS.includes(s.layout), `${s.slug}: ${s.layout}`);
  assert.equal(subServices['brand-identity'].layout, 'sections-form');
  assert.equal(subServices.cms.layout, 'sections');
});

test('every whatYouGet has 4 to 6 items', () => {
  for (const s of Object.values(services)) {
    assert.ok(s.whatYouGet.length >= 4 && s.whatYouGet.length <= 6, `${s.slug}: ${s.whatYouGet.length}`);
  }
});

test('whatYouGet with 3 or 7 items and painPoints with 3 items are rejected', () => {
  const s = services['web-design'];
  assert.deepEqual(validateFixture(spec(), 'getService/web-design.json', s).errors, []);
  const three = { ...s, whatYouGet: s.whatYouGet.slice(0, 3) };
  const seven = { ...s, whatYouGet: [...s.whatYouGet, ...s.whatYouGet].slice(0, 7) };
  assert.equal(validateFixture(spec(), 'getService/web-design.json', three).ok, false);
  assert.equal(validateFixture(spec(), 'getService/web-design.json', seven).ok, false);
  const pains = { ...s, painPoints: s.painPoints.slice(0, 3) };
  const r = validateFixture(spec(), 'getService/web-design.json', pains);
  assert.ok(r.errors.some((e) => e.startsWith('/painPoints must NOT have fewer than 4 items')), r.errors.join('; '));
});

test('a blank highlighted phrase becomes null', () => {
  const h1 = (html: string) => new JSDOM(`<h1>${html}</h1>`).window.document.querySelector('h1')!;
  assert.deepEqual(headlineParts(h1('Websites people <span class="gradient-text"> </span>')), {
    headline: 'Websites people',
    highlight: null,
  });
  assert.deepEqual(headlineParts(h1('Plain headline')), { headline: 'Plain headline', highlight: null });
  assert.deepEqual(headlineParts(h1('A <span class="gradient-text">mid</span> phrase')), { headline: 'A mid phrase', highlight: 'mid' });
});

test('every service and sub-service fixture validates; a sub-service section of unknown type is rejected', () => {
  for (const s of Object.values(services)) assert.deepEqual(validateFixture(spec(), `getService/${s.slug}.json`, s).errors, [], s.slug);
  for (const s of Object.values(subServices)) {
    assert.deepEqual(validateFixture(spec(), `getSubService/${s.slug}.json`, s).errors, [], s.slug);
  }
  assert.deepEqual(validateFixture(spec(), 'listServices/default.json', list).errors, []);
  const cms = subServices.cms;
  const bad = { ...cms, sections: [{ ...cms.sections[0], type: 'carousel' }] };
  assert.equal(validateFixture(spec(), 'getSubService/cms.json', bad).ok, false);
  const tooMany = {
    ...cms,
    sections: cms.sections.map((x) => (x.type === 'capabilities' ? { ...x, items: [...x.items, ...x.items].slice(0, 10) } : x)),
  };
  assert.equal(validateFixture(spec(), 'getSubService/cms.json', tooMany).ok, false);
});

test('listServices: 5 pillars in menu order with the menu sub-service hrefs', () => {
  const nav = extractNavigation().megaMenu.pillars;
  assert.deepEqual(
    list.items.map((s) => s.href),
    nav.map((p) => p.href),
  );
  for (const [i, s] of list.items.entries()) {
    assert.deepEqual(
      s.subServices.map((c) => c.href),
      nav[i].children.map((c) => c.href),
    );
    for (const c of s.subServices) assert.equal(c.name, subServices[c.slug].name);
  }
});

test('service summaries agree with the home service cards', () => {
  const cards = extractPage('home').services;
  assert.deepEqual(
    list.items.map((s) => [s.name, s.summary, s.href]),
    cards.map((c) => [c.name, c.summary, c.href]),
  );
});

test('headlines equal the page <h1>; sub-service pillar and href follow the menu', () => {
  for (const s of Object.values(services)) assert.equal(s.headline, txt(loadPage(file(s.slug)).querySelector('main h1')));
  for (const s of Object.values(subServices)) {
    assert.equal(s.hero.headline, txt(loadPage(file(s.slug)).querySelector('main h1')));
    assert.equal(s.href, `/services/${s.pillar}/${s.slug}`);
  }
  assert.equal(subServices['social-media-marketing'].hero.highlight !== null, true);
});

test('CTA band: showCtaBand follows the page; ctaBand is null or differs from Settings', () => {
  for (const s of [...Object.values(services), ...Object.values(subServices)]) {
    const doc = loadPage(file(s.slug));
    assert.equal(s.showCtaBand, doc.querySelector('main .cta-band') !== null, s.slug);
    if (!s.showCtaBand) assert.equal(s.ctaBand, null, s.slug);
  }
  assert.equal(subServices['brand-identity'].showCtaBand, false);
  assert.equal(subServices.cms.ctaBand?.heading, 'Planning a CMS project? Let’s scope it.');
});

test('every image url exists in apps/web/public/images', () => {
  for (const s of [...Object.values(services), ...Object.values(subServices)]) {
    assert.ok(existsSync(new URL(s.featuredImage.url.replace(/^\/images\//, ''), IMAGES)), `${s.slug}: ${s.featuredImage.url}`);
  }
});

test('fixtureFor maps service pages; 404 is a Problem', () => {
  assert.equal(fixtureFor('gigastack-technology-service-web-design.html'), 'getService/web-design.json');
  assert.equal(fixtureFor('gigastack-technology-service-cms.html'), 'getSubService/cms.json');
  assert.equal(fixtureFor('gigastack-technology-services.html'), null);
  assert.equal(fixtureFor('gigastack-technology-home.html'), null);
  assert.deepEqual(validateFixture(spec(), 'getService/404.json', notFound('service')).errors, []);
  assert.deepEqual(validateFixture(spec(), 'getSubService/404.json', notFound('sub-service')).errors, []);
});

/** Every string value in a fixture body, recursively. */
function strings(x: unknown, out: string[] = []): string[] {
  if (typeof x === 'string') out.push(x);
  else if (x && typeof x === 'object') for (const v of Object.values(x)) strings(v, out);
  return out;
}

/** Visible <main> text nodes (outside svg/script/style) that no fixture string contains. */
function uncovered(fileName: string, body: unknown): string[] {
  const pool = strings([body, extractSettings(), extractNavigation()]);
  const doc = loadPage(fileName);
  const walk = doc.createTreeWalker(doc.querySelector('main')!, 4 /* NodeFilter.SHOW_TEXT */);
  const missing = new Set<string>();
  for (let n = walk.nextNode(); n; n = walk.nextNode()) {
    const t = (n.textContent ?? '').replace(/[ \t\n\r\f]+/g, ' ').trim();
    if (!t || n.parentElement!.closest('svg, script, style')) continue;
    // Derived chrome: step numbers come from the order.
    if (/^\d{2}$/.test(t) && n.parentElement!.matches('.step-num')) continue;
    if (!pool.some((s) => s.includes(t))) missing.add(t);
  }
  return [...missing];
}

test('every visible <main> text on the 5 pillar pages and the hub is in a fixture', () => {
  for (const s of Object.values(services)) assert.deepEqual(uncovered(file(s.slug), s), [], s.slug);
  assert.deepEqual(uncovered('gigastack-technology-services.html', list.hub), [], 'hub');
});

test('pillar stats are the website results figures; resultsPoints stay the 3 CMS lines', () => {
  for (const s of Object.values(services)) {
    assert.equal(s.stats.length, 4, s.slug);
    assert.equal(s.resultsPoints.length, 3, s.slug);
  }
  assert.deepEqual(services['web-design'].stats[0], { value: '5 s', label: 'test passed on every key page' });
  assert.equal(services['web-design'].resultsPoints[0], 'Five-second test passed on every key page');
});

test('the CTA band override heading has no length limit (61 chars on ui-visual-design-system)', () => {
  const s = subServices['ui-visual-design-system'];
  assert.equal(s.ctaBand?.heading.length, 61);
  assert.deepEqual(validateFixture(spec(), 'getSubService/ui-visual-design-system.json', s).errors, []);
});
