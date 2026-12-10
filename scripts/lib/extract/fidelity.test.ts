// Cross-cutting sweep over the committed fixture files on disk (not extractor output), so a stale
// or hand-edited fixture is caught. Per-area coverage lives in the other *.test.ts files.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { existsSync, readdirSync, readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { listFixtures } from '../contracts/spec.ts';
import { loadPage, txt } from './dom.ts';
import { fixtureFor as pagesFor } from './pages.ts';
import { fixtureFor as legalFor } from './legal.ts';
import { fixtureFor as servicesFor } from './services.ts';
import { fixtureFor as settingsFor } from './settings.ts';

const FIXTURES = new URL('../../../packages/contracts/fixtures/', import.meta.url);
const IMAGES = fileURLToPath(new URL('../../../apps/web/public/images/', import.meta.url));
const WEBSITE = new URL('../../../reference/website/', import.meta.url);

// Floors on how many references each cross-reference check examines, so a renamed field or a changed
// selector fails instead of passing on zero. Each floor is the count seen on 2026-12-08.
const FLOOR_REFS = 58;
const FLOOR_NAV = 37;
const FLOOR_IMAGES = 67;

const files = listFixtures(fileURLToPath(FIXTURES));
const read = (rel: string): unknown => JSON.parse(readFileSync(new URL(rel, FIXTURES), 'utf8'));
const data = new Map(files.map((f) => [f, read(f)]));

/** Every string value in a JSON tree, with its key path. */
function strings(v: unknown, path = '$', out: { path: string; value: string; key: string }[] = [], key = ''): typeof out {
  if (typeof v === 'string') out.push({ path, value: v, key });
  else if (Array.isArray(v)) v.forEach((x, i) => strings(x, `${path}[${i}]`, out, key));
  else if (v && typeof v === 'object') for (const [k, x] of Object.entries(v)) strings(x, `${path}.${k}`, out, k);
  return out;
}
const keysOf = (op: string) =>
  files.filter((f) => f.startsWith(`${op}/`)).map((f) => f.slice(op.length + 1, -'.json'.length)).filter((k) => k !== '404' && /^[a-z]/.test(k) && !/^\d/.test(k)).sort();

test('no fixture holds a data: image, U+FFFD or an undecoded entity', () => {
  const bad: string[] = [];
  for (const [f, v] of data) {
    for (const s of strings(v)) {
      if (s.value.includes('data:image')) bad.push(`${f} ${s.path}: data:image`);
      if (s.value.includes('\uFFFD')) bad.push(`${f} ${s.path}: U+FFFD`);
      if (/&amp;|&nbsp;|&#/.test(s.value)) bad.push(`${f} ${s.path}: entity in ${s.value.slice(0, 60)}`);
    }
    if (readFileSync(new URL(f, FIXTURES), 'utf8').includes('data:image')) bad.push(`${f}: raw data:image`);
  }
  assert.deepEqual(bad, []);
});

test('fixture counts match the reference site', () => {
  assert.equal(keysOf('getService').length, 5);
  assert.equal(keysOf('getSubService').length, 27);
  assert.equal(keysOf('getCaseStudy').length, 3);
  assert.equal(keysOf('getInsight').length, 3);
  assert.equal(keysOf('getPage').length, 3);
  assert.equal(keysOf('getLegalPage').length, 2);
});

test('list fixtures name exactly the detail fixtures', () => {
  const list = (op: string) => data.get(`${op}/default.json`) as { items: { slug: string; subServices?: { slug: string }[] }[] };
  assert.deepEqual(list('listServices').items.map((i) => i.slug).sort(), keysOf('getService'));
  assert.deepEqual(
    list('listServices').items.flatMap((i) => (i.subServices ?? []).map((s) => s.slug)).sort(),
    keysOf('getSubService'),
  );
  assert.deepEqual(list('listCaseStudies').items.map((i) => i.slug).sort(), keysOf('getCaseStudy'));
  assert.deepEqual(list('listInsights').items.map((i) => i.slug).sort(), keysOf('getInsight'));
});

// Headings that legitimately live outside the page's own fixture. `source` is a fixture that must
// hold the text as a string value (null: fixed template chrome with no field in any fixture).
const ENQUIRY_PAGES = [
  'brand-identity', 'brand-strategy', 'content-marketing', 'custom-logo-design', 'email-marketing',
  'ppc-management', 'rebrand-solutions', 'seo-ai-optimization', 'social-media-marketing',
].map((slug) => `gigastack-technology-service-${slug}.html`);
const HEADING_ALLOWLIST: { heading: string; pages: RegExp | string[]; source: string | null; reason: string }[] = [
  {
    heading: 'Have a project in mind? Let’s talk it through.',
    pages: /-about\.html$/,
    source: 'getSettings/default.json',
    reason: 'About keeps the default CTA band (ctaBand null), so its copy is Settings cta defaults',
  },
  {
    heading: 'Project enquiry',
    pages: ENQUIRY_PAGES,
    source: 'getPage/contact.json',
    reason: 'Inline enquiry form card is the shared contact form, whose title is Contact form.heading',
  },
  {
    heading: 'On this page',
    pages: /-(privacy-policy|terms)\.html$/,
    source: null,
    reason: 'Fixed table-of-contents label of the legal template; no field in any fixture',
  },
];
const allowed = (file: string, heading: string) =>
  HEADING_ALLOWLIST.find((a) => a.heading === heading && (Array.isArray(a.pages) ? a.pages.includes(file) : a.pages.test(file)));

const extra = (rel: string): string[] => {
  // Values the extractors store split: legal section "N. Heading" is {number, heading}.
  const out: string[] = [];
  const walk = (v: unknown) => {
    if (Array.isArray(v)) v.forEach(walk);
    else if (v && typeof v === 'object') {
      const o = v as Record<string, unknown>;
      if (typeof o.number === 'number' && typeof o.heading === 'string') out.push(`${o.number}. ${o.heading}`);
      Object.values(o).forEach(walk);
    }
  };
  walk(data.get(rel));
  return out;
};

const referencePages = readdirSync(fileURLToPath(WEBSITE))
  .filter((f) => f.endsWith('.html'))
  .filter((f) => [pagesFor, legalFor, servicesFor, settingsFor].some((fn) => fn(f) !== null))
  .filter((f) => !['gigastack-technology-services.html'].includes(f));

test('every h1/h2 in <main> of the covered pages is a verbatim fixture value', () => {
  assert.equal(referencePages.length, 7 + 5 + 27, 'home, about, contact, thank-you, privacy, terms, 404 + 5 pillars + 27 sub-services');
  const missing: string[] = [];
  const usedPages = new Set<string>();
  const used = new Set<(typeof HEADING_ALLOWLIST)[number]>();
  for (const file of referencePages) {
    const rel = [pagesFor, legalFor, servicesFor, settingsFor].map((fn) => fn(file)).find((r) => r !== null)!;
    assert.ok(data.has(rel), `fixture ${rel} for ${file} exists`);
    const values = new Set([...strings(data.get(rel)).map((s) => s.value), ...extra(rel)]);
    const doc = loadPage(file);
    assert.ok(doc.querySelectorAll('main h1').length >= 1, `${file}: no main h1 found`);
    for (const h of doc.querySelectorAll('main h1, main h2')) {
      const t = txt(h);
      if (t === '' || values.has(t)) continue;
      const a = allowed(file, t);
      if (a) {
        used.add(a);
        usedPages.add(`${a.heading}|${file}`);
        if (a.source && !strings(data.get(a.source)).some((x) => x.value === t)) missing.push(`${file}: allowlisted "${t}" not in ${a.source}`);
        continue;
      }
      missing.push(`${file} -> ${rel}: ${JSON.stringify(t)}`);
    }
  }
  assert.deepEqual(missing, []);
  for (const f of ENQUIRY_PAGES) assert.ok(usedPages.has(`Project enquiry|${f}`), `${f} still needs the Project enquiry allowance`);
  assert.equal(used.size, HEADING_ALLOWLIST.length, 'every allowlist entry is still needed');
});

test('case-study and insight references resolve to detail fixtures', () => {
  const cs = new Set(keysOf('getCaseStudy'));
  const ins = new Set(keysOf('getInsight'));
  const bad: string[] = [];
  let resolved = 0;
  const caseKey = /^(caseStudy|relatedCaseStudy|caseStudySlug)$/;
  const insKey = /^(insight|relatedInsight|insightSlug)$/;
  for (const [f, v] of data) {
    const walk = (x: unknown, path: string) => {
      if (Array.isArray(x)) return x.forEach((y, i) => walk(y, `${path}[${i}]`));
      if (!x || typeof x !== 'object') return;
      for (const [k, y] of Object.entries(x)) {
        const p = `${path}.${k}`;
        // Objects held under an insights / case-studies array are references by slug.
        const group = /insight/i.test(k) ? ins : /case.?stud/i.test(k) ? cs : null;
        if (group && Array.isArray(y)) {
          for (const [i, item] of y.entries()) {
            const slug = (item as { slug?: unknown } | null)?.slug;
            if (typeof slug !== 'string') bad.push(`${f} ${p}[${i}]: no slug`);
            else if (!group.has(slug)) bad.push(`${f} ${p}[${i}]: unknown slug ${slug}`);
            else resolved++;
          }
        }
        if (typeof y === 'string' && caseKey.test(k) && cs.has(y)) resolved++;
        if (typeof y === 'string' && caseKey.test(k) && !cs.has(y)) bad.push(`${f} ${p}: unknown case study ${y}`);
        if (typeof y === 'string' && insKey.test(k) && !ins.has(y)) bad.push(`${f} ${p}: unknown insight ${y}`);
        // A resolved card (pillar work, sub-service work section): its slug must be a getCaseStudy key.
        if (y && typeof y === 'object' && !Array.isArray(y) && caseKey.test(k)) {
          const s = (y as { slug?: unknown }).slug;
          if (typeof s !== 'string') bad.push(`${f} ${p}: case-study card has no slug`);
          else if (!cs.has(s)) bad.push(`${f} ${p}.slug: unknown case study ${s}`);
          else resolved++;
        }
        walk(y, p);
      }
      const o = x as { slug?: unknown; href?: unknown };
      if (typeof o.slug === 'string' && typeof o.href === 'string') {
        const m = /^\/(case-studies|insights)\/([^/?#]+)/.exec(o.href);
        if (m && m[2] !== o.slug) bad.push(`${f} ${path}: slug ${o.slug} differs from href ${o.href}`);
      }
    };
    walk(v, '$');
    for (const s of strings(v)) {
      const m = /^\/(case-studies|insights)\/([^/?#]+)/.exec(s.value);
      if (!m) continue;
      resolved++;
      if (!(m[1] === 'case-studies' ? cs : ins).has(m[2])) bad.push(`${f} ${s.path}: ${s.value} has no fixture`);
    }
  }
  assert.deepEqual(bad, []);
  assert.ok(resolved >= FLOOR_REFS, `resolved ${resolved} references, expected at least ${FLOOR_REFS}`);
});

test('every internal service, case-study and insight href resolves to a fixture', () => {
  const svc = new Set(keysOf('getService'));
  const sub = new Set(keysOf('getSubService'));
  const bad: string[] = [];
  let examined = 0;
  const nav = data.get('getNavigation/default.json');
  for (const s of strings(nav)) {
    const v = s.value;
    let m: RegExpExecArray | null;
    if (/^\/(services|case-studies|insights)\/[^/?#]/.test(v)) examined++;
    if ((m = /^\/services\/([^/?#]+)(?:\/([^/?#]+))?\/?(?:[?#].*)?$/.exec(v))) {
      if (!svc.has(m[1]) || (m[2] && !sub.has(m[2]))) bad.push(`nav ${s.path}: ${v}`);
    } else if ((m = /^\/case-studies\/([^/?#]+)/.exec(v))) {
      if (!keysOf('getCaseStudy').includes(m[1])) bad.push(`nav ${s.path}: ${v}`);
    } else if ((m = /^\/insights\/([^/?#]+)/.exec(v))) {
      if (!keysOf('getInsight').includes(m[1])) bad.push(`nav ${s.path}: ${v}`);
    }
  }
  assert.ok(examined >= FLOOR_NAV, `examined ${examined} nav hrefs, expected at least ${FLOOR_NAV}`);
  // The same rule for every fixture: a /services/<pillar>/<sub> href names an existing pair.
  for (const [f, v] of data) {
    for (const s of strings(v)) {
      const m = /^\/services\/([^/?#]+)(?:\/([^/?#]+))?\/?$/.exec(s.value);
      if (m && (!svc.has(m[1]) || (m[2] && !sub.has(m[2])))) bad.push(`${f} ${s.path}: ${s.value}`);
    }
  }
  assert.deepEqual(bad, []);
});

test('every /images/ url in a fixture exists in apps/web/public/images', () => {
  const bad: string[] = [];
  let examined = 0;
  for (const [f, v] of data) {
    for (const s of strings(v)) {
      for (const m of s.value.matchAll(/(?:^|["'(\s])(\/images\/[^\s"')]+)/g)) {
        examined++;
        if (!existsSync(IMAGES + m[1].slice('/images/'.length))) bad.push(`${f} ${s.path}: ${m[1]}`);
      }
    }
  }
  assert.ok(examined >= FLOOR_IMAGES, `examined ${examined} images, expected at least ${FLOOR_IMAGES}`);
  assert.deepEqual(bad, []);
});
