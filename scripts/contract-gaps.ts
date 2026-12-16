// pnpm contracts:gaps — writes docs/contract-gaps.md: CMS screen fields the contract does not cover,
// website content with no CMS field, limit mismatches and reference website text no fixture holds.
// Reads docs/audit-cms.md, packages/contracts/field-map.json, the bundled spec, the committed
// fixtures and reference/website. Deterministic: a second run writes the same file.
import { readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { fileURLToPath, pathToFileURL } from 'node:url';
import {
  CMS_ONLY,
  cmsNone,
  findGaps,
  fixtureStrings,
  screenFields,
  screenMap,
  uncoveredText,
  unsetFields,
  type FieldMap,
  type LimitMismatch,
  type Row,
} from './lib/contract-gaps.ts';
import { loadSpec, type Spec } from './lib/contracts/spec.ts';
import { fixtureFor as pagesFor } from './lib/extract/pages.ts';
import { fixtureFor as legalFor } from './lib/extract/legal.ts';
import { fixtureFor as servicesFor } from './lib/extract/services.ts';
import { fixtureFor as caseStudiesFor } from './lib/extract/case-studies.ts';
import { fixtureFor as insightsFor, metaLine } from './lib/extract/insights.ts';
import { fixtureFor as settingsFor } from './lib/extract/settings.ts';

const ROOT = new URL('../', import.meta.url);
const AUDIT = new URL('docs/audit-cms.md', ROOT);
const MAP = new URL('packages/contracts/field-map.json', ROOT);
const FIXTURES = new URL('packages/contracts/fixtures/', ROOT);
const WEBSITE = new URL('reference/website/', ROOT);
const OUT = new URL('docs/contract-gaps.md', ROOT);

// ---------------------------------------------------------------------------------------------
// Controller rulings that put an item on this list (progress.md "Ruling:" lines). `question` items
// need a product-owner decision; the others are recorded gaps with their reason.
// ---------------------------------------------------------------------------------------------
type Ruling = { task: string; topic: string; text: string; question: boolean };
const RULINGS: Ruling[] = [
  {
    task: 'T4',
    topic: 'Home featured case studies',
    question: true,
    text: 'The website home page shows 3 case studies; the PRD (FR-C03) and the CMS homepage editor allow "up to 2". The contract keeps `maxItems: 2`, so the D2C skincare row cannot render from the API. Decide: raise the limit to 3 (PRD, CMS and contract change) or accept the difference in the W-phase visual diff.',
  },
  {
    task: 'T5',
    topic: 'Website content the CMS editors lack',
    question: true,
    text: 'Pillar pages, the services hub, case-study and insight pages carry content no CMS screen edits. It is in the contract (tagged `x-cms: none`, section 3) because the website must render from the API. Decide: the CMS phase adds editor fields for it, or it stays seeded-only (set by migration, not editable).',
  },
  {
    task: 'T6',
    topic: 'SEO titles over 60 characters',
    question: true,
    text: '9 website pages have a `<title>` page part over the CMS 60-character Meta title limit: home (71), the services hub (80), e-commerce (62, CMS title used instead) and the 6 case-study and insight detail pages (62–67). Their `seo.metaTitle` is null, so Settings `seo.defaultTitle` renders and the `<title>` differs from the reference. Decide: raise the limit, or accept shorter titles (write a 60-character title per page). The home meta description (163 > 160) is null for the same reason.',
  },
  {
    task: 'T3',
    topic: 'Header height and content width',
    question: false,
    text: 'Website wins over CMS defaults: the site uses a 76 px header and a 1200 px container, but the CMS option lists offer 64/72/88 px and 1140/1280/1440 px. The real values travel in `Settings.theme.tokens`; `header.height` and `layout.contentWidth` hold the nearest CMS option. The CMS needs these options, or the web phase renders from tokens.',
  },
  {
    task: 'T4',
    topic: 'Home SEO, legal placeholders, About and Contact editors',
    question: false,
    text: 'Home `seo.metaTitle`/`metaDescription` are null (website copy over the limits; Settings defaults render). Legal `effectiveDate` and section bodies are null and the website renders the placeholder copy ("Effective date: [to be supplied]", "Approved text will be supplied by Gigastack Technology Pvt Ltd."). About and Contact have no CMS editor screen: `AboutPage` and `ContactPage` follow the website and C-phase editors have no approved design.',
  },
  {
    task: 'T4',
    topic: 'Homepage fields with no editor field',
    question: false,
    text: 'The homepage editor has no field for the hero notes, the section-heading eyebrows, intros and "All …" links, or the card link labels (`linkLabel`). See section 3, "Untagged website fields".',
  },
  {
    task: 'T5',
    topic: 'Services hub SEO',
    question: false,
    text: '`listServices.hub.seo.metaTitle` is null: the website title is 80 characters (over 60), so the Settings default applies, as on home.',
  },
  {
    task: 'T5',
    topic: 'CMS icon vocabulary synonyms',
    question: false,
    text: 'Sub-service editors use two keys for one drawing (`dash`/`dashboard`, `clip`/`clipboard`). Fixtures use the most-used key. The CMS icon select needs one key per icon.',
  },
  {
    task: 'T6',
    topic: 'Card images and featured images',
    question: false,
    text: 'Case-study and insight cards use a different image file (1200×751, 800×450) from the detail hero (1586×992, 1600×900). The CMS has one "Featured image", so it must serve the card size as a rendition of it.',
  },
  {
    task: 'T6',
    topic: 'Case-study industry',
    question: false,
    text: '`CaseStudy.industry` is required (the website groups and filters by it); the CMS case-study editor marks Industry optional. The CMS must require it before publish, or the contract must allow null.',
  },
  {
    task: 'T8',
    topic: 'Template chrome',
    question: false,
    text: 'The legal "On this page" label is template chrome hardcoded in the web app, like the "Home" breadcrumb (section 6).',
  },
];

/** Concerns this task raises (not controller rulings) that also need an owner. */
const RAISED: { topic: string; text: string }[] = [
  {
    topic: 'New sub-service screen',
    text: 'reference/cms `sub-service-new` shows pillar fields (pain points, results points, handover, what you get, unlimited FAQs) that none of the 27 sub-service editors, the website sub-service pages or `SubService` have; it also lacks the sub-service hero, sections and band. Decide which design the C-phase builds (section 2).',
  },
  {
    topic: 'Generic pages',
    text: 'reference/cms `page-new` offers "Standard page" and "Landing page" templates with a hero, call to action and sections, but the contract serves only home, about, contact and legal pages. Decide whether new standard pages are in scope (then the contract needs a page type) or the template select should offer only "Legal page".',
  },
];

/** Product-owner decisions taken during the C phases, on items above or raised while building. */
const DECIDED: { phase: string; topic: string; text: string }[] = [
  {
    phase: 'C4',
    topic: 'Decision 4: new sub-service screen',
    text: 'The product owner chose the sub-service editor\'s own design: a new sub-service gets Basics, Hero and the empty sections of its chosen layout. reference/cms `sub-service-new` is not built.',
  },
  {
    phase: 'C4',
    topic: 'Read time',
    text: 'Always ceil(words / 200) of the body blocks, at least 1 minute, worked out on every save; nobody types it in. The seeded 6, 8 and 5 minutes (copied from the website) become 2 minutes the first time each article is saved, and the website shows the new figure once it is published.',
  },
  {
    phase: 'C4',
    topic: 'Case study "Services used"',
    text: 'It stays the reference\'s text field. Comma-separated names are matched to service names, ignoring case, and saved as `services[]`. An unknown name is refused with "No service called “X”."',
  },
  {
    phase: 'C4',
    topic: 'Insight related service',
    text: 'The editor picks a service or None (the contract allows null). The card\'s summary and link label come from the homepage\'s card for that service, so the article shows what the homepage shows.',
  },
];

/** Contract notes for the C and W phase engineers: no product decision needed, but act on them. */
const PHASE_NOTES: { phase: string; topic: string; text: string }[] = [
  {
    phase: 'C, W',
    topic: 'HTTP caching headers',
    text: 'The PRD says the CMS sends `ETag` and `Cache-Control: private, max-age=0` on reads, but no operation declares `ETag` or `Cache-Control` response headers or a `304 Not Modified` response. Declare them in the spec (and fixtures, if a 304 is tested) before the CMS implements conditional requests, or the contract tests cannot cover them.',
  },
  {
    phase: 'C',
    topic: 'Duplicated schemas kept in step by hand',
    text: 'OpenAPI 3.0.3 cannot put `nullable` beside a `$ref`, so three pairs repeat a shape: `MediaNullable`/`Media`, `NavLinkNullable`/`NavLink` and `CtaBandOverride`/`Settings.footer.cta`. A change to one must be made to the other in the same PR; nothing checks it yet.',
  },
  {
    phase: 'W',
    topic: 'Preview response union',
    text: '`getPreview` returns a `oneOf` of 8 page schemas with no `discriminator`. The generated type is a plain union and the Zod schema tries each member, so the web preview route must pick the schema from the `{type}` path parameter it requested rather than infer it from the body.',
  },
];

// ---------------------------------------------------------------------------------------------
// Untagged website fields (no CMS row reaches them) that are derived or set elsewhere on purpose.
// ---------------------------------------------------------------------------------------------
const DERIVED: { re: RegExp; reason: string }[] = [
  { re: /\/properties\/(href|type|anchor)$/, reason: 'derived: route or section kind' },
  { re: /^HomePage#\/properties\/title$/, reason: 'page name in the CMS pages list' },
  { re: /^HomePage#\/properties\/hero\/properties\/buttons/, reason: 'homepage editor "Buttons" repeater (on screen, not an audit input row; Task 4)' },
  { re: /^HomePage#\/properties\/(services|featuredCaseStudies|insights)\/items\//, reason: 'resolved card of a picked or listed item' },
  { re: /^Service#\/properties\/subServices\//, reason: 'resolved from the sub-services of the pillar' },
  { re: /^SubServiceSectionRelated#\/properties\/items\//, reason: 'resolved sibling sub-services' },
  { re: /^SubService#\/properties\/sections\/items$/, reason: 'union; each section schema is checked on its own' },
  { re: /^HomePage#\/properties\/processSteps\/items\/properties\/number$/, reason: 'derived from order' },
  { re: /^EnquiryRequest#\/properties\/website$/, reason: 'honeypot, never stored' },
  { re: /^Insight#\/properties\/blocks\/items$/, reason: 'article "Body" block editor (Heading / Paragraph / Quote buttons; not an audit input row)' },
  { re: /^CaseStudy#\/properties\/sample$/, reason: 'editor toggle "Show “Sample case study” tag" (a switch; the audit lists inputs only)' },
  {
    re: /^Settings#\/properties\/(header\/properties\/(sticky|transparentOverHero|mobileMenu\/properties\/showContacts|announcement\/properties\/(enabled|dismissible))|footer\/properties\/(showSocial|contactColumn|backToTop|cta\/properties\/enabled|newsletter\/properties\/enabled)|components\/properties\/floating\/.*|seo\/properties\/(openGraph|indexing|sitemap)|integrations\/properties\/analytics\/properties\/consentGate|status\/properties\/(maintenance\/properties\/enabled|accessibility\/.*)|cookies\/properties\/enabled|homepage\/properties\/sections\/.*)$/,
    reason: 'switch or list on the site-settings screen (the audit lists inputs only; Task 3 report)',
  },
];
const UNSET_ROOTS = [
  'Settings',
  'HomePage',
  'LegalPage',
  'Service',
  'SubService',
  'SubServiceSectionCapabilities',
  'SubServiceSectionTechnology',
  'SubServiceSectionTools',
  'SubServiceSectionProcess',
  'SubServiceSectionFeatures',
  'SubServiceSectionStandards',
  'SubServiceSectionEngagement',
  'SubServiceSectionWork',
  'SubServiceSectionFaq',
  'SubServiceSectionRelated',
  'SubServiceSectionOutcomes',
  'SubServiceSectionOffer',
  'SubServiceSectionEnquiry',
  'CaseStudy',
  'Insight',
  'EnquiryRequest',
];
const STOP_AT = ['Media', 'MediaNullable', 'Seo', 'CtaBandOverride', 'NavLink', 'NavLinkNullable', 'ContentBlock'];

// ---------------------------------------------------------------------------------------------
// Website text: the page's own fixture, plus only the fallbacks the coverage tests allow.
// ---------------------------------------------------------------------------------------------
const readFixture = (rel: string): unknown => JSON.parse(readFileSync(new URL(rel, FIXTURES), 'utf8'));
const listFixtures = (op: string): string[] =>
  readdirSync(new URL(`${op}/`, FIXTURES))
    .filter((f) => f.endsWith('.json') && !/^\d/.test(f))
    .sort()
    .map((f) => `${op}/${f}`);
const contains = (pool: string[], t: string) => pool.some((s) => s.includes(t));
const norm = (t: string) => t.replace(/[ \t\n\r\f]+/g, ' ').trim();

/** Pages whose extractor has no fixtureFor mapping but whose content lives in a fixture. */
const EXTRA_FIXTURE: Record<string, string> = { 'gigastack-technology-services.html': 'listServices/default.json' };

function fixtureForPage(file: string): string | null {
  for (const fn of [pagesFor, legalFor, servicesFor, caseStudiesFor, insightsFor, settingsFor]) {
    const rel = fn(file);
    if (rel) return rel;
  }
  return EXTRA_FIXTURE[file] ?? null;
}

type Allow = { id: string; what: string; chrome: boolean; test: (t: string, el: Element, file: string, fixture: unknown) => boolean };

function allowances(spec: Spec): Allow[] {
  const settings = readFixture('getSettings/default.json') as { footer: { cta: unknown }; contact: unknown };
  const band = fixtureStrings(settings.footer.cta).map(norm);
  const enquiry = fixtureStrings([readFixture('getPage/contact.json'), spec.components.schemas.EnquiryRequest, settings.contact]).map(norm);
  const home = readFixture('getPage/home.json') as { featuredCaseStudies: unknown[] };
  const cards = fixtureStrings([home.featuredCaseStudies, ...listFixtures('getService').map((r) => (readFixture(r) as { work?: { caseStudy?: unknown } }).work?.caseStudy)]).map(norm);
  const topicLabels = Object.values<string>(spec.components.schemas.InsightTopic['x-enum-labels'] ?? {});
  const insightList = readFixture('listInsights/default.json') as { items: { slug: string; publishedOn: string; readTimeMinutes: number }[] };
  return [
    { id: 'home-crumb', what: 'Breadcrumb "Home"', chrome: true, test: (t, el) => t === 'Home' && el.closest('nav.breadcrumb') !== null },
    { id: 'legal-toc', what: 'Legal "On this page" label', chrome: true, test: (t, _el, file) => t === 'On this page' && legalFor(file) !== null },
    { id: 'sr-asterisk', what: 'Screen-reader text "with an asterisk" for the required marker', chrome: true, test: (t, el) => t === 'with an asterisk' && el.closest('.sr-only') !== null },
    { id: 'optional-marker', what: 'Form field marker "(optional)"', chrome: true, test: (t, el) => t === '(optional)' && el.matches('.optional') },
    { id: 'cta-band', what: 'CTA band copy from Settings `footer.cta` (a null `ctaBand` stands for it)', chrome: false, test: (t, el) => el.closest('.cta-band') !== null && contains(band, t) },
    {
      id: 'enquiry-form',
      what: 'Inline enquiry form copy from the Contact page, EnquiryRequest labels and Settings contact',
      chrome: false,
      test: (t, el) => el.closest('#enquiry-section') !== null && contains(enquiry, t),
    },
    {
      id: 'case-card',
      what: 'Case-study card in a service page "Selected work" row, from the resolved card',
      chrome: false,
      test: (t, el, file) => servicesFor(file) !== null && el.closest('#work .case-row') !== null && contains(cards, t),
    },
    {
      id: 'services-meta',
      what: 'Case-study "Services" meta value: service names joined with " + "',
      chrome: true,
      test: (t, el, _file, fx) => {
        const services = (fx as { services?: { name?: string }[] }).services;
        return el.matches('.meta-value') && Array.isArray(services) && services.map((s) => s.name).join(' + ') === t;
      },
    },
    {
      id: 'meta-line',
      what: 'Insight meta line "14 Oct 2026 · 6 min read · author", formatted from the data',
      chrome: true,
      test: (t, el, _file, fx) => {
        if (!el.matches('.meta')) return false;
        const i = fx as { publishedOn?: string; readTimeMinutes?: number; author?: string | null };
        if (i.publishedOn && i.readTimeMinutes && metaLine(i.publishedOn, i.readTimeMinutes, i.author ?? null) === t) return true;
        const card = el.closest('article.insight-card');
        const s = card && insightList.items.find((x) => card.querySelector(`a[href$="insight-${x.slug}.html"]`));
        return Boolean(s && metaLine(s.publishedOn, s.readTimeMinutes, null) === t);
      },
    },
    {
      id: 'numbered-heading',
      what: 'Legal section heading "N. Heading", stored as `number` + `heading` (as the fidelity test reads it)',
      chrome: true,
      test: (t, _el, _file, fx) => {
        const m = /^(\d+)\. (.+)$/.exec(t);
        const sections = (fx as { sections?: { number: number; heading: string }[] }).sections;
        return Boolean(m && sections?.some((s) => s.number === Number(m[1]) && s.heading === m[2]));
      },
    },
    {
      id: 'topic-label',
      what: 'Insight topic labels (filter chips, detail eyebrow) from InsightTopic `x-enum-labels`',
      chrome: true,
      test: (t, el) => (el.matches('.chip[data-topic]') || el.matches('.intro .eyebrow')) && topicLabels.includes(t),
    },
  ];
}

/** Text known to be missing by a ruling: shown with the ruling instead of as a new finding. */
const KNOWN_TEXT: { re: RegExp; page?: string; held?: string; note: string }[] = [
  { re: /^404$/, page: 'gigastack-technology-404.html', note: 'the status code drawn as decoration (`aria-hidden`); template chrome' },
  {
    re: /./,
    page: 'gigastack-technology-contact.html',
    held: 'EnquiryRequest',
    note: 'T4 design: the contact form labels, hints and options live on EnquiryRequest `x-*`, not duplicated in ContactPage; no coverage test allows them on this page',
  },
  {
    re: /./,
    page: 'gigastack-technology-contact.html',
    held: 'Settings',
    note: 'T4 design: `directContact` channel text null = Settings `contact.channels`; no coverage test allows it on this page',
  },
  {
    re: /./,
    page: 'gigastack-technology-home.html',
    held: 'Case-study fixtures',
    note: 'T4 ruling (decision 1): home `featuredCaseStudies` is capped at 2, so the third case-study row cannot render from getPage/home',
  },
  { re: /^Effective date: \[to be supplied\]$/, note: 'T4 ruling: `effectiveDate` null, website renders this placeholder' },
  { re: /^Approved text will be supplied by Gigastack Technology Pvt Ltd\.$/, note: 'T4 ruling: section body null, website renders this placeholder' },
];

type PageResult = { file: string; fixture: string | null; uncovered: string[]; allowed: Map<string, number> };

/** Where else in the contract an uncovered text is held (sources the coverage tests do not allow for that page). */
function heldElsewhere(spec: Spec): (t: string) => string[] {
  const sources: [string, string[]][] = [
    ['EnquiryRequest labels and options (`x-*`)', fixtureStrings(spec.components.schemas.EnquiryRequest).map(norm)],
    ['Settings', fixtureStrings(readFixture('getSettings/default.json')).map(norm)],
    ['Navigation', fixtureStrings(readFixture('getNavigation/default.json')).map(norm)],
    ['Contact page', fixtureStrings(readFixture('getPage/contact.json')).map(norm)],
    ['Case-study fixtures', fixtureStrings([readFixture('listCaseStudies/default.json'), ...listFixtures('getCaseStudy').map(readFixture)]).map(norm)],
  ];
  return (t) => sources.filter(([, pool]) => pool.includes(t)).map(([n]) => n);
}

function websiteText(spec: Spec): PageResult[] {
  const rules = allowances(spec);
  const files = readdirSync(fileURLToPath(WEBSITE))
    .filter((f) => f.startsWith('gigastack-technology-') && f.endsWith('.html'))
    .sort();
  return files.map((file) => {
    const rel = fixtureForPage(file);
    const fixture = rel ? readFixture(rel) : {};
    const allowed = new Map<string, number>();
    const html = readFileSync(new URL(file, WEBSITE), 'utf8');
    const uncovered = uncoveredText(html, fixture, (t, el) => {
      const r = rules.find((x) => x.test(t, el, file, fixture));
      if (r) allowed.set(r.id, (allowed.get(r.id) ?? 0) + 1);
      return Boolean(r);
    });
    return { file, fixture: rel, uncovered, allowed };
  });
}

// ---------------------------------------------------------------------------------------------
// Markdown
// ---------------------------------------------------------------------------------------------
const cell = (s: string) => s.replace(/\|/g, '\\|').replace(/\n/g, ' ');
const code = (s: string) => '`' + s.replace(/`/g, "'") + '`';
const table = (head: string[], rows: string[][]) =>
  [`| ${head.join(' | ')} |`, `| ${head.map(() => '---').join(' | ')} |`, ...rows.map((r) => `| ${r.map(cell).join(' | ')} |`)].join('\n');
const screensText = (ss: string[]) => (ss.length > 4 ? `${ss.length} screens: ${ss.slice(0, 3).join(', ')}, …` : ss.join(', '));
const page = (file: string) => file.replace(/^gigastack-technology-|\.html$/g, '');

export function buildReport(): { md: string; counts: Record<string, number> } {
  const spec = loadSpec();
  const map = JSON.parse(readFileSync(MAP, 'utf8')) as FieldMap;
  const rows = screenFields(readFileSync(AUDIT, 'utf8'));
  const gaps = findGaps(rows, map, spec);
  if (gaps.danglingPointers.length) throw new Error(`field-map.json pointers that do not resolve:\n${gaps.danglingPointers.join('\n')}`);
  const notes = (map._notes ?? {}) as Record<string, Record<string, string>>;
  const reasons = (map._reasons ?? {}) as Record<string, string>;
  const same = (map._sameAs ?? {}) as Record<string, string>;
  const ruled = (map._ruledLimits ?? []) as { pointer: string; kind: string; ruling: string }[];
  const canonical = (s: string) => same[s] ?? s;

  // 2. Unmapped rows, one line per canonical screen and key.
  const unmapped = new Map<string, { row: Row; screens: Set<string> }>();
  for (const r of gaps.unmapped) {
    const k = `${canonical(r.screen)}\u0000${r.key}`;
    if (!unmapped.has(k)) unmapped.set(k, { row: r, screens: new Set() });
    unmapped.get(k)!.screens.add(r.screen);
  }
  const unmappedRows = [...unmapped.values()].map(({ row, screens }) => {
    const c = canonical(row.screen);
    return [c, row.key, [...screens].filter((s) => s !== c).sort().join(', ') || '—', notes[c]?.[row.key] ?? 'No schema field.'];
  });
  // One table row per screen and reason, listing its fields.
  const unmappedGrouped = new Map<string, string[]>();
  for (const [c, key, also, why] of unmappedRows) {
    const k = [c, also, why].join('\u0000');
    unmappedGrouped.set(k, [...(unmappedGrouped.get(k) ?? []), key]);
  }
  const unmappedTable = [...unmappedGrouped.entries()].map(([k, keys]) => {
    const [c, also, why] = k.split('\u0000');
    return [c, keys.join('; '), also, why];
  });

  // Coverage summary per content screen.
  const screens = [...new Set(rows.map((r) => r.screen))].sort();
  const cmsOnlyScreens = screens.filter((s) => screenMap(map, s) === CMS_ONLY);
  const contentScreens = screens.filter((s) => screenMap(map, s) !== CMS_ONLY);
  const contentRows = rows.filter((r) => contentScreens.includes(r.screen));
  const mappedRows = contentRows.filter((r) => {
    const m = screenMap(map, r.screen);
    return typeof m === 'object' && m[r.key] !== undefined && m[r.key] !== CMS_ONLY;
  });
  const cmsOnlyRows = contentRows.filter((r) => {
    const m = screenMap(map, r.screen);
    return typeof m === 'object' && m[r.key] === CMS_ONLY;
  });
  const allScreens = [...new Set([...screens, ...Object.keys(same), ...Object.keys(reasons)])].sort();
  const noRowScreens = allScreens.filter((s) => !screens.includes(s));

  // 4. Limits.
  const lim = new Map<string, { m: LimitMismatch; screens: Set<string> }>();
  for (const m of gaps.limitMismatches) {
    const k = [m.pointer, m.kind, m.screen, m.spec].join('\u0000');
    if (!lim.has(k)) lim.set(k, { m, screens: new Set() });
    lim.get(k)!.screens.add(m.row.screen);
  }
  const ruling = (m: LimitMismatch) => ruled.find((r) => r.pointer === m.pointer && r.kind === m.kind);
  const fmt = (n: number | null) => (n === null ? 'none' : String(n));
  const limitRow = ({ m, screens }: { m: LimitMismatch; screens: Set<string> }, last: string) => [
    code(m.pointer),
    m.kind,
    `${m.row.key} = ${fmt(m.screen)}`,
    fmt(m.spec),
    screensText([...screens].sort()),
    last,
  ];
  const ruledRows = [...lim.values()].filter((x) => ruling(x.m)).map((x) => limitRow(x, ruling(x.m)!.ruling));
  const ruledRecorded = ruled.filter((r) => ![...lim.values()].some((x) => x.m.pointer === r.pointer && x.m.kind === r.kind));
  const OPEN_NOTES: Record<string, string> = {
    'SubService#/properties/ctaBand/properties/buttonLabel maxLength':
      'Open (CMS). The override mirrors Settings footer.cta, whose Button label caps at 24 on site-settings; the sub-service "Closing call to action / Button" field has no maxlength. Add maxlength 24 to the editor field; loosening the contract would break the shared button style.',
    'SubServiceSectionTechnology#/properties/items/items/properties/code maxLength':
      'Open (CMS). The 3-character code is the tile design (Task 5), not a CMS limit; the editor Code field has no maxlength. Add maxlength 3 to the editor field.',
    'SubServiceSectionTools#/properties/items/items/properties/code maxLength':
      'Open (CMS). Same as the Technology code: the tile fits 3 characters; add maxlength 3 to the editor Code field.',
  };
  const openRows = [...lim.values()]
    .filter((x) => !ruling(x.m))
    .map((x) => limitRow(x, OPEN_NOTES[`${x.m.pointer} ${x.m.kind}`] ?? 'Defect: fix the spec or the CMS screen.'));

  // 3. x-cms: none and untagged fields.
  const none = cmsNone(spec);
  const noneBySchema = new Map<string, string[]>();
  for (const p of none) {
    const [schema, path] = p.split('#');
    noneBySchema.set(schema, [...(noneBySchema.get(schema) ?? []), path.replace(/\/properties\//g, '.').replace(/^\./, '').replace(/\/items/g, '[]') || '(whole schema)']);
  }
  const unset = unsetFields(spec, map, UNSET_ROOTS, STOP_AT, rows);
  const derived = unset.filter((p) => DERIVED.some((d) => d.re.test(p)));
  const open = unset.filter((p) => !DERIVED.some((d) => d.re.test(p)));
  const derivedBy = new Map<string, number>();
  for (const p of derived) {
    const r = DERIVED.find((d) => d.re.test(p))!.reason;
    derivedBy.set(r, (derivedBy.get(r) ?? 0) + 1);
  }
  const short = (p: string) => p.replace(/\/properties\//g, '.').replace('#.', '#').replace(/\/items/g, '[]').replace(/\/allOf\/0/g, '');

  // 5. Website text.
  const pages = websiteText(spec);
  const pageRows = pages.map((p) => [
    page(p.file),
    p.fixture ?? '(none)',
    String(p.uncovered.length),
    [...p.allowed.entries()].sort().map(([k, v]) => `${k} ${v}`).join(', ') || '—',
  ]);
  const findings = pages.filter((p) => p.uncovered.length);
  const textCount = findings.reduce((n, p) => n + p.uncovered.length, 0);
  const held = heldElsewhere(spec);
  const known = (t: string, file: string) => KNOWN_TEXT.find((x) => x.re.test(t) && (!x.page || x.page === file) && (!x.held || held(t).some((h) => h.startsWith(x.held!))));
  const nowhere = findings.reduce((n, p) => n + p.uncovered.filter((t) => !known(t, p.file) && held(t).length === 0).length, 0);
  const rules = allowances(spec);

  const counts = {
    decisions: RULINGS.filter((r) => r.question).length + RAISED.length,
    recordedRulings: RULINGS.filter((r) => !r.question).length,
    phaseNotes: PHASE_NOTES.length,
    unmappedFields: unmappedRows.length,
    cmsNoneFields: none.length,
    untaggedFields: open.length,
    ruledLimitDifferences: ruledRows.length + ruledRecorded.length,
    limitDefects: openRows.length,
    uncoveredTexts: textCount,
    uncoveredNotInContract: nowhere,
    pagesWithUncoveredText: findings.length,
  };

  const L: string[] = [];
  L.push('# Contract gap list');
  L.push('');
  L.push(
    '> Generated by `pnpm contracts:gaps` (scripts/contract-gaps.ts) from docs/audit-cms.md, packages/contracts/field-map.json, the bundled spec, the committed fixtures and reference/website. Do not edit by hand: change the inputs and re-run. Requirement: FR-A04.',
  );
  L.push('');
  L.push('For the product owner and the CMS (C) and web (W) phase engineers. A gap is a finding to act on, not a failure of the contract.');
  L.push('');
  L.push(
    table(
      ['Section', 'Count'],
      [
        ['1. Decisions needed from the product owner', String(counts.decisions)],
        ['1. Recorded gaps from controller rulings', String(counts.recordedRulings)],
        ['1. Notes for the C and W phases', String(counts.phaseNotes)],
        ['2. CMS screen fields not covered by the spec', String(counts.unmappedFields)],
        ['3. Website content with no CMS field (`x-cms: none`)', String(counts.cmsNoneFields)],
        ['3. Untagged website fields no CMS field sets', String(counts.untaggedFields)],
        ['4. Limit mismatches: ruled differences', String(counts.ruledLimitDifferences)],
        ['4. Limit mismatches: defects', String(counts.limitDefects)],
        ['5. Website text not covered (texts / pages)', `${counts.uncoveredTexts} / ${counts.pagesWithUncoveredText}`],
        ['5. … of which held nowhere in the contract', String(counts.uncoveredNotInContract)],
      ],
    ),
  );
  L.push('');

  L.push('## 1. Decisions needed from the product owner');
  L.push('');
  L.push('From controller rulings marked USER QUESTION:');
  L.push('');
  RULINGS.filter((r) => r.question).forEach((r, i) => L.push(`${i + 1}. **${r.topic}** (${r.task}). ${r.text}`));
  L.push('');
  L.push('Raised by this gap analysis:');
  L.push('');
  RAISED.forEach((r, i) => L.push(`${RULINGS.filter((x) => x.question).length + i + 1}. **${r.topic}.** ${r.text}`));
  L.push('');
  L.push('### Decided by the product owner');
  L.push('');
  L.push(table(['Phase', 'Topic', 'Decision'], DECIDED.map((d) => [d.phase, d.topic, d.text])));
  L.push('');
  L.push('### Recorded gaps from controller rulings');
  L.push('');
  L.push(table(['Ruling', 'Topic', 'Gap and reason'], RULINGS.filter((r) => !r.question).map((r) => [r.task, r.topic, r.text])));
  L.push('');
  L.push('### Notes for the C and W phases');
  L.push('');
  L.push(table(['Phase', 'Topic', 'Note'], PHASE_NOTES.map((n) => [n.phase, n.topic, n.text])));
  L.push('');

  L.push('## 2. CMS screen fields not covered by the spec');
  L.push('');
  L.push(
    `docs/audit-cms.md lists ${rows.length} inputs (field rows, repeaters and repeater fields) on ${screens.length} screens. ${contentScreens.length} screens hold content: ${mappedRows.length} of their ${contentRows.length} inputs map to a schema field, ${cmsOnlyRows.length} are CMS-only and ${gaps.unmapped.length} are not covered (below, ${unmappedRows.length} distinct). State variants that show the same fields as another screen are listed under it (\`_sameAs\` in field-map.json).`,
  );
  L.push('');
  L.push(table(['Screen', 'Fields', 'Also on', 'Why they are not covered'], unmappedTable));
  L.push('');
  L.push('### CMS-only screens');
  L.push('');
  L.push(
    `${cmsOnlyScreens.length} screens with inputs, and ${noRowScreens.length} without (${noRowScreens.join(', ')}), are CMS-only: they manage the CMS itself, not website content.`,
  );
  L.push('');
  const reasonRows = Object.entries(reasons)
    .sort()
    .map(([s, r]) => [s, Object.entries(same).filter(([, t]) => t === s).map(([a]) => a).sort().join(', ') || '—', r]);
  L.push(table(['Screen', 'Variants', 'Reason'], reasonRows));
  L.push('');
  L.push(
    'Ruling (a) asked for the list-screen filters to map to the list schemas’ filters. They cannot: the CMS lists filter by title search and Published/Draft status only, while `CaseStudyList.filters` (industries, services) and `InsightList.topics` are website filters built from the items. The read API returns published items only, so the CMS filters stay CMS-only.',
  );
  L.push('');
  L.push('### Notes on mapped fields');
  L.push('');
  for (const [s, n] of Object.entries(notes).sort()) {
    for (const [k, v] of Object.entries(n).sort()) {
      const m = screenMap(map, s);
      if (typeof m === 'object' && m[k] !== undefined) L.push(`- ${s} › ${k}: ${v}`);
    }
  }
  L.push('');
  L.push('### Read-only values and map hygiene');
  L.push('');
  const display = (map._displayOnly ?? {}) as Record<string, Record<string, string>>;
  for (const [s, m] of Object.entries(display).sort()) {
    const shown = Object.entries(m).map(([k, p]) => `${k} → ${p === CMS_ONLY ? 'cms-only' : code(p)}`);
    const enquiryShown = new Set(Object.values(m));
    const notShown = Object.keys(spec.components.schemas.EnquiryRequest.properties ?? {})
      .filter((k) => k !== 'website' && !enquiryShown.has(`EnquiryRequest#/properties/${k}`))
      .map(code);
    L.push(`- ${s} shows the stored enquiry read-only (not audit input rows; \`_displayOnly\`): ${shown.join('; ')}.`);
    if (notShown.length) L.push(`- ${s} does not show ${notShown.join(' and ')}, which the website form collects (EnquiryRequest). The CMS lead detail should show them.`);
  }
  L.push(
    gaps.orphanKeys.length
      ? `- Map keys that match no audit row (they do not count as coverage): ${gaps.orphanKeys.map(code).join(', ')}.`
      : '- Every field-map key matches an audit row; none counts as coverage without one.',
  );
  L.push('');

  L.push('## 3. Website content with no CMS field');
  L.push('');
  L.push(
    `The contract holds this content because the website renders it (reference wins). No CMS screen edits it. Per ruling T5 the CMS phase either adds editor fields or treats it as seeded-only (decision 2). ${none.length} fields are tagged \`x-cms: none\`:`,
  );
  L.push('');
  L.push(table(['Schema', 'Fields (`x-cms: none`)'], [...noneBySchema.entries()].sort().map(([s, f]) => [s, f.map(code).join(', ')])));
  L.push('');
  L.push('### Untagged website fields no CMS field sets');
  L.push('');
  L.push(
    `Fields of the editor-backed schemas that no field-map pointer reaches and that carry no \`x-cms: none\` tag (${open.length}). Each needs an editor field or an \`x-cms: none\` tag:`,
  );
  L.push('');
  const openBySchema = new Map<string, string[]>();
  for (const p of open) {
    const [schema] = p.split('#');
    openBySchema.set(schema, [...(openBySchema.get(schema) ?? []), short(p).split('#')[1]]);
  }
  L.push(table(['Schema', 'Fields'], [...openBySchema.entries()].map(([s, f]) => [s, f.map(code).join(', ')])));
  L.push('');
  L.push(`Not listed (${derived.length}), because they are derived or set by a control the audit does not list:`);
  L.push('');
  for (const [r, n] of [...derivedBy.entries()].sort()) L.push(`- ${r}: ${n}`);
  L.push('');

  L.push('## 4. Limit mismatches');
  L.push('');
  L.push(
    'The audit’s Limit (maxlength) and Min–Max columns, and each repeater’s min/max, compared with `maxLength`, `minimum`/`maximum` and `minItems`/`maxItems` at the mapped pointer, in both directions: a limit on only one side is a mismatch. Lengths are compared for typed-text inputs only (a color input always yields "#rrggbb"; selects, radios, checkboxes, files and dates pick fixed values), item counts for repeaters only. Every mapped pair not listed below has equal limits on both sides.',
  );
  L.push('');
  L.push('### Ruled differences');
  L.push('');
  L.push(table(['Pointer', 'Limit', 'CMS', 'Spec', 'Screens', 'Ruling'], ruledRows));
  L.push('');
  for (const r of ruledRecorded) L.push(`- ${code(r.pointer)} ${r.kind}: ${r.ruling}`);
  L.push('');
  L.push('### Defects');
  L.push('');
  L.push(openRows.length ? table(['Pointer', 'Limit', 'CMS', 'Spec', 'Screens', 'Status'], openRows) : 'None.');
  L.push('');

  L.push('## 5. Website text not covered, per page');
  L.push('');
  L.push(
    'Visible `<main>` text nodes of 3+ characters (outside script, style and svg) that are not part of any string of the page’s own fixture. Settings, Contact and resolved-card text count only where the coverage tests allow it (the “Allowed” column, by rule; rules marked chrome are in section 6).',
  );
  L.push('');
  if (findings.length === 0) L.push('No uncovered text.');
  for (const p of findings) {
    L.push(`### ${page(p.file)} (${p.fixture ?? 'no fixture'})`);
    L.push('');
    for (const t of p.uncovered) {
      const k = known(t, p.file);
      const where = held(t);
      const note = k ? k.note : where.length ? `held by ${where.join(', ')} (not an allowed source for this page)` : 'not in the contract';
      L.push(`- “${t}” — ${note}`);
    }
    L.push('');
  }
  L.push('<details><summary>All pages</summary>');
  L.push('');
  L.push(table(['Page', 'Fixture', 'Uncovered', 'Allowed (rule count)'], pageRows));
  L.push('');
  L.push('</details>');
  L.push('');

  L.push('## 6. Front-end template chrome, hardcoded by design');
  L.push('');
  L.push(
    'Rendered by the web app, not stored in the API. The W phase hardcodes these; the CMS has no field for them. “Seen on” names the reference pages where the text-coverage check needed the rule (pages whose fixture already holds the text, such as a `breadcrumb` array, are not counted).',
  );
  L.push('');
  const seenOn = (id: string) => {
    const ps = pages.filter((p) => p.allowed.has(id)).map((p) => page(p.file));
    return ps.length > 6 ? `${ps.length} pages` : ps.join(', ');
  };
  const chromeRows: string[][] = rules.filter((r) => r.chrome).map((r) => [r.what, seenOn(r.id)]);
  chromeRows.push(['The large “404” on the 404 page (decorative, `aria-hidden`)', '404']);
  chromeRows.push(['Step numbers "01"–"06" and step dots 1–3 (from the order)', 'process sections, About, Contact, enquiry forms']);
  chromeRows.push(['Mobile sticky button (= hero primary button) and outcomes button (= hero primary)', 'sub-service pages']);
  chromeRows.push(['Legal "On this page" list (built from `sections`) and insight "On this page" list (from heading blocks)', 'legal and insight pages']);
  chromeRows.push(['Heading anchor ids', 'insight pages']);
  L.push(table(['Chrome', 'Seen on'], chromeRows));
  L.push('');

  L.push('## 7. Site settings values the contract can\'t carry yet (C7)');
  L.push('');
  L.push(
    'The CMS stores these in the settings draft. The public `Settings` and `Navigation` payloads leave them out until the contract adds a field.',
  );
  L.push('');
  L.push(
    table(
      ['Value', 'Where the CMS keeps it', 'What the website does meanwhile'],
      [
        ['`favicon.ico` (48×48, made from the PNG favicon)', '`files.ico`', 'Uses the favicon image only'],
        ['Mega menu column count (2–4)', '`menu[].cols`', 'Uses its own layout'],
      ],
    ),
  );
  L.push('');

  return { md: L.join('\n').replace(/\n{3,}/g, '\n\n'), counts };
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  const { md, counts } = buildReport();
  let prev = '';
  try {
    prev = readFileSync(OUT, 'utf8');
  } catch {
    /* new file */
  }
  if (prev !== md) writeFileSync(OUT, md);
  console.log(`${prev === md ? 'unchanged' : 'wrote    '} docs/contract-gaps.md`);
  for (const [k, v] of Object.entries(counts)) console.log(`${k}: ${v}`);
}
