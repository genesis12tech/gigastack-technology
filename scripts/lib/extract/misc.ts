// Health, redirects, sitemap and enquiry fixtures.
import { readFileSync, readdirSync } from 'node:fs';
import { CMS_DIR, WEBSITE_DIR, loadPage, txt } from './dom.ts';
import { routeFor } from './navigation.ts';
import { cmsDefaults } from './settings.ts';

export type Redirect = { from: string; to: string; type: 301 | 302 };
export type SitemapEntry = { path: string; lastModified: string; indexable: boolean };
export type Problem = { type: string; title: string; status: number; errors: Record<string, string[]> };

/** Fixed so that re-running the extractor gives byte-identical fixtures (reference pages carry no dates). */
export const LAST_MODIFIED = '2026-12-08';
const CONTACT = 'gigastack-technology-contact.html';
const PROBLEM_BASE = 'https://gigastacktechnology.in/problems/';

export function websiteFiles(): string[] {
  return readdirSync(WEBSITE_DIR)
    .filter((f) => f.startsWith('gigastack-technology-') && f.endsWith('.html'))
    .sort();
}

/** The two redirects on the CMS "SEO & metadata" screen (reference/cms site-settings defaults). */
function redirects(): Redirect[] {
  return (cmsDefaults().seo.redirects as { from: string; to: string; type: string }[]).map((r) => {
    const type = Number(r.type);
    if (type !== 301 && type !== 302) throw new Error(`Redirect type ${r.type}`);
    return { from: r.from, to: r.to, type };
  });
}

function sitemap(): SitemapEntry[] {
  return websiteFiles()
    .filter((f) => routeFor(f) !== '/404') // not an address; the website renders it for unknown paths
    .map((f) => {
      const robots = loadPage(f).querySelector('meta[name="robots"]')?.getAttribute('content') ?? '';
      return { path: routeFor(f), lastModified: LAST_MODIFIED, indexable: !/noindex/i.test(robots) };
    })
    .sort((a, b) => (a.path < b.path ? -1 : a.path > b.path ? 1 : 0));
}

/** First message per field from the contact form's client rules (same text the CMS must return). */
export function contactFieldMessages(): Record<string, string> {
  const html = readFileSync(new URL(CONTACT, WEBSITE_DIR), 'utf8');
  const out: Record<string, string> = {};
  for (const m of html.matchAll(/\be\.(\w+)=\["([^"]+)"/g)) out[m[1]] ??= m[2];
  if (!out.name || !out.message) throw new Error('Contact form rules not found');
  return out;
}

function contactScriptString(re: RegExp): string {
  const m = re.exec(readFileSync(new URL(CONTACT, WEBSITE_DIR), 'utf8'));
  if (!m) throw new Error(`Not found in contact page: ${re}`);
  return m[1];
}

/** A real enquiry: the sample lead shown on the CMS lead-detail screen. */
function enquiryRequest() {
  const lead = loadPage('gigastack-technology-lead-detail.html', CMS_DIR);
  const dd = (label: string): string | null => {
    const dt = [...lead.querySelectorAll('dt')].find((d) => txt(d) === label);
    const v = txt(dt?.nextElementSibling);
    return v === '' || v === '—' ? null : v;
  };
  const contact = loadPage(CONTACT);
  const serviceLabel = dd('Service');
  const service = [...contact.querySelectorAll('#f-service option')].find((o) => txt(o) === serviceLabel)?.getAttribute('value');
  if (!service) throw new Error(`Service "${serviceLabel}" is not an option of the contact form`);
  return {
    name: dd('Name')!,
    email: dd('Email')!,
    company: dd('Company'),
    phone: dd('Phone'),
    city: null,
    budget: null,
    service,
    message: dd('Message')!,
    sourcePage: dd('Source page'),
    website: '',
  };
}

export function extractMisc() {
  const messages = contactFieldMessages();
  const invalid: Problem = {
    type: `${PROBLEM_BASE}validation`,
    title: contactScriptString(/summary\(se,"([^"]+)"\)/),
    status: 422,
    errors: Object.fromEntries(Object.entries(messages).map(([k, v]) => [k, [v]])),
  };
  const tooMany: Problem = {
    type: `${PROBLEM_BASE}too-many-requests`,
    title: contactScriptString(/r\.status===429\)\{setAlert\("error","<strong>([^<]+)<\/strong>/),
    status: 429,
    errors: {},
  };
  return {
    health: { status: 'ok' as const },
    redirects: redirects(),
    sitemap: sitemap(),
    enquiry: {
      request: enquiryRequest(),
      // PRD "API contract": 201 with { reference: "LD-0149" }.
      created: { reference: 'LD-0149' },
      invalid,
      tooMany,
    },
  };
}

/** None of these fixtures is the content of a reference page. */
export function fixtureFor(_file: string): string | null {
  return null;
}
