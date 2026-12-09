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
  const r3 = validateFixture(spec(), 'getService/web-design.json', three);
  assert.ok(r3.errors.includes('/whatYouGet must NOT have fewer than 4 items'), r3.errors.join('; '));
  const r7 = validateFixture(spec(), 'getService/web-design.json', seven);
  assert.ok(r7.errors.includes('/whatYouGet must NOT have more than 6 items'), r7.errors.join('; '));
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

// Multi-paragraph values (e.g. handover) join paragraphs with a blank line; each paragraph counts.
const set = (x: unknown) => new Set(strings(x).flatMap((v) => [v, ...v.split('\n\n')]));
const norm = (t: string) => t.replace(/[ \t\n\r\f]+/g, ' ').trim();

/** Case-study card strings by slug, from the resolved cards in the home, pillar and sub-service fixtures. */
function caseCards(): Map<string, Set<string>> {
  const cards = [
    ...extractPage('home').featuredCaseStudies,
    ...Object.values(services).flatMap((s) => (s.work ? [s.work.caseStudy] : [])),
    ...Object.values(subServices).flatMap((s) => s.sections.flatMap((x) => (x.type === 'work' ? [x.caseStudy] : []))),
  ];
  return new Map(cards.map((c) => [c.slug, set(c)]));
}

/** The shared enquiry-form copy: the Contact page fixture, the EnquiryRequest labels and Settings contact. */
function enquiryCopy(): Set<string> {
  return set([extractPage('contact'), spec().components.schemas.EnquiryRequest, extractSettings().contact]);
}

/**
 * Visible <main> text nodes (outside svg/script/style) not found in the page's own fixture. A node
 * matches when its whole text, or the whole text of one of its 3 nearest ancestors (a headline
 * holding a highlight span, a label holding a marker), equals a stored string value. Other sources
 * are allowed only for: the breadcrumb "Home"; text inside a case-study card (that slug's card);
 * text inside the enquiry form section (shared enquiry copy); text inside the CTA band (Settings
 * footer.cta, which a null override stands for).
 */
function uncovered(fileName: string, body: unknown): string[] {
  const own = set(body);
  const cards = caseCards();
  const enquiry = enquiryCopy();
  const band = set(extractSettings().footer.cta);
  const doc = loadPage(fileName);
  const main = doc.querySelector('main')!;
  const walk = doc.createTreeWalker(main, 4 /* NodeFilter.SHOW_TEXT */);
  const missing = new Set<string>();
  for (let n = walk.nextNode(); n; n = walk.nextNode()) {
    const el = n.parentElement!;
    const t = norm(n.textContent ?? '');
    if (!t || el.closest('svg, script, style')) continue;
    if (/^\d{2}$/.test(t) && el.matches('.step-num')) continue; // step numbers come from the order
    const candidates = [t];
    for (let e: Element | null = el, i = 0; e && e !== main && i < 3; e = e.parentElement, i++) candidates.push(txt(e));
    const inPool = (pool: Set<string>) => candidates.some((c) => pool.has(c));
    if (inPool(own)) continue;
    if (t === 'Home' && el.closest('nav.breadcrumb')) continue;
    const row = el.closest('#work .case-row');
    if (row) {
      const slug = row.querySelector('a.link')!.getAttribute('href')!.replace(/^gigastack-technology-case-study-|\.html$/g, '');
      if (cards.has(slug) && inPool(cards.get(slug)!)) continue;
    }
    if (el.closest('#enquiry-section')) {
      if (inPool(enquiry)) continue;
      // Form chrome, rendered rather than stored: step dots come from the order; "*" and "(optional)"
      // from EnquiryRequest's required list; the form sub line is the Contact form.intro once "*" is
      // read for its screen-reader text "with an asterisk" (as the Contact extractor does).
      if (el.matches('.step-dot') && /^\d$/.test(t)) continue;
      if ((el.matches('.req') && t === '*') || (el.matches('.optional') && t === '(optional)')) continue;
      const sub = el.closest('.form-sub');
      if (sub) {
        const copy = sub.cloneNode(true) as Element;
        for (const r of copy.querySelectorAll('.req')) r.textContent = '*';
        for (const r of copy.querySelectorAll('.sr-only')) r.remove();
        if (enquiry.has(txt(copy))) continue;
      }
    }
    if (el.closest('.cta-band') && inPool(band)) continue;
    missing.add(t);
  }
  return [...missing];
}

test('every visible <main> text on the 32 service pages and the hub is in its own fixture (or an allowed shared source)', () => {
  const missing: Record<string, string[]> = {};
  const check = (name: string, f: string, body: unknown) => {
    const m = uncovered(f, body);
    if (m.length) missing[name] = m;
  };
  for (const s of Object.values(services)) check(s.slug, file(s.slug), s);
  for (const s of Object.values(subServices)) check(s.slug, file(s.slug), s);
  check('hub', 'gigastack-technology-services.html', list.hub);
  assert.deepEqual(missing, {});
  // Not vacuous: an empty body leaves most of a page uncovered.
  assert.ok(uncovered(file('web-design'), {}).length > 100);
  assert.ok(uncovered(file('cms'), {}).length > 100);
});

test('php-framework keeps its requirement band (strip variant .php-strip)', () => {
  const cap = subServices['php-framework'].sections.find((x) => x.type === 'capabilities');
  assert.ok(cap && cap.type === 'capabilities');
  assert.deepEqual(cap.band, {
    heading: 'Have a PHP application in mind?',
    text: 'Share your requirement — we reply with a suggested approach and the questions we need answered.',
    button: { label: 'Share your requirement', href: '/contact' },
  });
});

test('offer card fact labels keep each page’s apostrophe', () => {
  const labels = (slug: string) => {
    const o = subServices[slug].sections.find((x) => x.type === 'offer');
    assert.ok(o && o.type === 'offer');
    return o.card.labels;
  };
  assert.equal(labels('brand-identity').pricing, 'How it’s priced');
  assert.equal(labels('seo-ai-optimization').pricing, "How it's priced");
  assert.equal(labels('seo-ai-optimization').includes, null);
  assert.equal(services.branding.offerCard.labels.pricing, 'How it’s priced');
  assert.equal(services['web-design'].offerCard.labels.pricing, "How it's priced");
});

test('every pillar core tile has an icon key, matched by its SVG drawing', () => {
  for (const s of Object.values(services)) {
    assert.ok(s.core.type === 'features');
    for (const i of s.core.items) assert.notEqual(i.icon, null, `${s.slug}: ${i.title}`);
  }
  assert.equal(services['web-design'].core.type === 'features' && services['web-design'].core.items[0].icon, 'sitemap');
});

test('pillar, engagement, related and About value cards carry their badge icon keys (W3)', () => {
  for (const s of Object.values(services)) {
    for (const i of s.whatYouGet) assert.notEqual(i.icon, null, `${s.slug} what you get: ${i.title}`);
    for (const i of s.subServiceCards) assert.notEqual(i.icon, null, `${s.slug} card: ${i.name}`);
    assert.ok(s.engagement.type === 'engagement' && s.related.type === 'related');
    for (const i of s.engagement.items) assert.notEqual(i.icon, null, `${s.slug} engagement: ${i.title}`);
    for (const i of s.related.items) assert.notEqual(i.icon, null, `${s.slug} related: ${i.name}`);
  }
  const wd = services['web-development'];
  assert.deepEqual(wd.subServiceCards.map((c) => c.icon), ['listcheck', 'layers2', 'atom', 'cart', 'globe2', 'layout']);
  assert.ok(wd.engagement.type === 'engagement');
  assert.deepEqual(wd.engagement.items.map((i) => i.icon), ['clip', 'users2', 'lifebuoy']);
  const about = extractPage('about');
  assert.deepEqual(about.values.items.map((i) => i.icon), ['lightbulb', 'shield', 'award', 'heart', 'trendingup']);
  assert.deepEqual(about.commitments.items.map((i) => i.icon), [null, null, null]);
});

test('case rows keep the reference .is-flipped: web-development, mean-stack and mern-stack only (W3)', () => {
  const pillars = Object.values(services).filter((s) => s.work?.flipped).map((s) => s.slug);
  assert.deepEqual(pillars, ['web-development']);
  const subs = Object.values(subServices)
    .filter((s) => s.sections.some((x) => x.type === 'work' && x.flipped))
    .map((s) => s.slug)
    .sort();
  assert.deepEqual(subs, ['mean-stack', 'mern-stack']);
});

test('hub SEO uses the shared Seo: the 80-char title is null (Settings default), the description is kept', () => {
  assert.equal(list.hub.seo.metaTitle, null);
  assert.equal(list.hub.seo.metaDescription, loadPage('gigastack-technology-services.html').querySelector('head meta[name=description]')!.getAttribute('content'));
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

test('sub-service work section holds the full case-study card from its own page (cms)', () => {
  const work = subServices.cms.sections.find((x) => x.type === 'work');
  assert.ok(work && work.type === 'work');
  const { image, ...card } = work.caseStudy;
  assert.deepEqual(card, {
    slug: 'accounting-firm',
    href: '/case-studies/accounting-firm',
    sampleLabel: 'Sample case study — replaced by approved work',
    eyebrow: 'Professional services · Web Design + Development',
    title: 'A clearer website for a 40-person accounting firm',
    summary:
      'Rebuilt service pages around the questions clients actually ask, added a three-field enquiry form and moved the site to a fast, editable CMS.',
    stats: [
      { value: '2.1×', label: 'enquiries per month, first quarter after launch' },
      { value: '1.4 s', label: 'mobile load time, down from 5.8 s' },
    ],
    linkLabel: 'Read the case study',
  });
  assert.equal(image.alt, 'Laptop and phone showing a calm professional-services website on an office desk');
  assert.match(image.url, /^\/images\/[^/]+\.\w+$/);
  assert.ok(existsSync(new URL(image.url.replace(/^\/images\//, ''), IMAGES)), image.url);
  // Every sub-service work section carries a card that validates as CaseStudyCard.
  let n = 0;
  for (const s of Object.values(subServices)) {
    for (const x of s.sections) {
      if (x.type !== 'work') continue;
      n++;
      assert.deepEqual(validateFixture(spec(), `getSubService/${s.slug}.json`, s).errors, [], s.slug);
      assert.equal(typeof x.caseStudy.title, 'string', s.slug);
      assert.equal(x.caseStudy.stats.length, 2, s.slug);
    }
  }
  assert.ok(n >= 10, `only ${n} sub-service work sections`);
});
