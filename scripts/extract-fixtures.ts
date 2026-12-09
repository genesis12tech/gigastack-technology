// pnpm contracts:extract — writes packages/contracts/fixtures/<operationId>/<key>.json and
// packages/tokens/tokens.json from reference/website (and reference/cms defaults). Idempotent.
// Fails when packages/contracts/fixtures holds a file that no extractor produces (a stale fixture).
import { mkdirSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, relative, sep } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { parseTokens } from './lib/extract/tokens.ts';
import { WEBSITE_DIR } from './lib/extract/dom.ts';
import { extractSettings } from './lib/extract/settings.ts';
import { extractNavigation } from './lib/extract/navigation.ts';
import { extractMisc } from './lib/extract/misc.ts';
import { extractPage } from './lib/extract/pages.ts';
import { extractLegal, notFound as legalNotFound } from './lib/extract/legal.ts';
import { extractServices, notFound as serviceNotFound } from './lib/extract/services.ts';
import { extractCaseStudies, notFound as caseStudyNotFound } from './lib/extract/case-studies.ts';
import { extractInsights, notFound as insightNotFound } from './lib/extract/insights.ts';

const FIXTURES = new URL('../packages/contracts/fixtures/', import.meta.url);
const TOKENS = new URL('../packages/tokens/tokens.json', import.meta.url);

/** One entry per content area: fixture path (relative to fixtures/) -> JSON body. */
export const extractors: Array<{ area: string; run: () => Record<string, unknown> }> = [
  {
    area: 'settings',
    run: () => ({ 'getSettings/default.json': extractSettings() }),
  },
  {
    area: 'navigation',
    run: () => ({ 'getNavigation/default.json': extractNavigation() }),
  },
  {
    area: 'misc',
    run: () => {
      const m = extractMisc();
      return {
        'getHealth/default.json': m.health,
        'listRedirects/default.json': m.redirects,
        'getSitemap/default.json': m.sitemap,
        'createEnquiry/request.json': m.enquiry.request,
        'createEnquiry/201.json': m.enquiry.created,
        'createEnquiry/422.json': m.enquiry.invalid,
        'createEnquiry/429.json': m.enquiry.tooMany,
      };
    },
  },
  {
    area: 'pages',
    run: () => ({
      'getPage/home.json': extractPage('home'),
      'getPage/about.json': extractPage('about'),
      'getPage/contact.json': extractPage('contact'),
      // Preview reuses the home page payload (same shape as the matching read endpoint).
      'getPreview/default.json': extractPage('home'),
    }),
  },
  {
    area: 'legal',
    run: () => ({
      'getLegalPage/privacy-policy.json': extractLegal('privacy-policy'),
      'getLegalPage/terms.json': extractLegal('terms'),
      'getLegalPage/404.json': legalNotFound(),
    }),
  },
  {
    area: 'services',
    run: () => {
      const { list, services, subServices } = extractServices();
      const out: Record<string, unknown> = { 'listServices/default.json': list };
      for (const [slug, s] of Object.entries(services)) out[`getService/${slug}.json`] = s;
      for (const [slug, s] of Object.entries(subServices)) out[`getSubService/${slug}.json`] = s;
      out['getService/404.json'] = serviceNotFound('service');
      out['getSubService/404.json'] = serviceNotFound('sub-service');
      return out;
    },
  },
  {
    area: 'case-studies',
    run: () => {
      const { list, items } = extractCaseStudies();
      const out: Record<string, unknown> = { 'listCaseStudies/default.json': list };
      for (const [slug, c] of Object.entries(items)) out[`getCaseStudy/${slug}.json`] = c;
      out['getCaseStudy/404.json'] = caseStudyNotFound();
      return out;
    },
  },
  {
    area: 'insights',
    run: () => {
      const { list, items } = extractInsights();
      const out: Record<string, unknown> = { 'listInsights/default.json': list };
      for (const [slug, i] of Object.entries(items)) out[`getInsight/${slug}.json`] = i;
      out['getInsight/404.json'] = insightNotFound();
      return out;
    },
  },
];

const serialise = (x: unknown) => JSON.stringify(x, null, 2) + '\n';

function write(url: URL, body: unknown): boolean {
  const path = fileURLToPath(url);
  const next = serialise(body);
  let prev: string | null = null;
  try {
    prev = readFileSync(path, 'utf8');
  } catch {
    /* new file */
  }
  if (prev === next) return false;
  mkdirSync(dirname(path), { recursive: true });
  writeFileSync(path, next);
  return true;
}

/**
 * Every file under dir (any extension), as '/'-separated paths relative to dir, sorted. Hidden
 * entries (.gitkeep, .DS_Store) are skipped: a name starting with "." is never a fixture name.
 */
function filesUnder(dir: string): string[] {
  const out: string[] = [];
  const walk = (d: string) => {
    let entries;
    try {
      entries = readdirSync(d, { withFileTypes: true });
    } catch {
      return; // no fixtures directory yet
    }
    for (const e of entries) {
      if (e.name.startsWith('.')) continue;
      if (e.isDirectory()) walk(join(d, e.name));
      else out.push(relative(dir, join(d, e.name)).split(sep).join('/'));
    }
  };
  walk(dir);
  return out.sort();
}

/** Files on disk under fixturesDir that are not in produced (paths relative to fixturesDir). */
export function staleFixtures(produced: Iterable<string>, fixturesDir: URL | string): string[] {
  const dir = typeof fixturesDir === 'string' ? fixturesDir : fileURLToPath(fixturesDir);
  const keep = new Set(produced);
  return filesUnder(dir).filter((f) => !keep.has(f));
}

export function runAll(opts: { fixtures?: URL; tokens?: URL } = {}): { written: string[]; unchanged: string[] } {
  const fixtures = opts.fixtures ?? FIXTURES;
  const written: string[] = [];
  const unchanged: string[] = [];
  const produced: string[] = [];
  const note = (rel: string, changed: boolean) => (changed ? written : unchanged).push(rel);

  const tokens = parseTokens(readFileSync(new URL('gigastack-technology-home.html', WEBSITE_DIR), 'utf8'));
  note('packages/tokens/tokens.json', write(opts.tokens ?? TOKENS, tokens));

  for (const { run } of extractors) {
    for (const [rel, body] of Object.entries(run())) {
      produced.push(rel);
      note(`fixtures/${rel}`, write(new URL(rel, fixtures), body));
    }
  }

  const stale = staleFixtures(produced, fixtures);
  if (stale.length) {
    throw new Error(
      `${stale.length} fixture file(s) are no longer produced by any extractor. Delete them (git rm) or restore the extractor:\n` +
        stale.map((f) => `  fixtures/${f}`).join('\n'),
    );
  }
  return { written, unchanged };
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  try {
    const { written, unchanged } = runAll();
    for (const f of written) console.log(`wrote     ${f}`);
    for (const f of unchanged) console.log(`unchanged ${f}`);
    console.log(`${written.length} written, ${unchanged.length} unchanged`);
  } catch (e) {
    console.error((e as Error).message);
    process.exitCode = 1;
  }
}
