// Legal pages (GET /legal/{slug}) from reference/website. Read-only.
// The website shows CMS placeholders while approved text is missing: "Effective date: [to be supplied]"
// and a placeholder line per section. Those are not content, so effectiveDate and body are null.
import { loadPage, txt } from './dom.ts';
import { seoFromHead, showCtaBand, type Seo } from './pages.ts';

export type LegalSlug = 'privacy-policy' | 'terms';
export type LegalSection = { number: number; heading: string; body: string | null };
export type LegalPage = {
  slug: string;
  title: string;
  effectiveDate: string | null;
  sections: LegalSection[];
  showCtaBand: boolean;
  seo: Seo;
};

const SLUGS: LegalSlug[] = ['privacy-policy', 'terms'];
const file = (slug: LegalSlug) => `gigastack-technology-${slug}.html`;

/** Reference page file -> fixture path (relative to packages/contracts/fixtures), or null. */
export function fixtureFor(name: string): string | null {
  const slug = SLUGS.find((s) => file(s) === name);
  return slug ? `getLegalPage/${slug}.json` : null;
}

const need = <T>(x: T | null | undefined, what: string): T => {
  if (x == null) throw new Error(`legal: missing ${what}`);
  return x;
};

function effectiveDate(text: string): string | null {
  const m = /^Effective date: (.*)$/.exec(text);
  if (!m) throw new Error(`Unexpected effective date line: ${text}`);
  if (/^\[.*\]$/.test(m[1])) return null; // placeholder
  const d = new Date(`${m[1]} UTC`);
  if (Number.isNaN(d.getTime())) throw new Error(`Unreadable effective date: ${m[1]}`);
  return d.toISOString().slice(0, 10);
}

export function extractLegal(slug: LegalSlug): LegalPage {
  const doc = loadPage(file(slug));
  const intro = need(doc.querySelector('main section.intro'), 'intro');
  const sections = [...doc.querySelectorAll('main section.legal-section')].map((s, i) => {
    const h = txt(need(s.querySelector('h2'), 'section heading'));
    const m = /^(\d+)\. (.+)$/.exec(h);
    if (!m) throw new Error(`Legal heading without a number: ${h}`);
    if (Number(m[1]) !== i + 1) throw new Error(`Legal sections out of order at ${h}`);
    const paras = [...s.querySelectorAll('p:not(.placeholder-line)')].map(txt);
    return { number: Number(m[1]), heading: m[2], body: paras.length ? paras.join('\n\n') : null };
  });

  return {
    slug,
    title: txt(need(intro.querySelector('h1'), 'h1')),
    effectiveDate: effectiveDate(txt(need(intro.querySelector('p'), 'effective date'))),
    sections,
    showCtaBand: showCtaBand(doc),
    seo: seoFromHead(doc),
  };
}

/** GET /legal/{slug} for a page still in Draft (PRD: drafts are not served). */
export function notFound() {
  return {
    type: 'https://gigastacktechnology.in/problems/not-found',
    title: 'Not found',
    status: 404,
    detail: 'No published legal page has this slug.',
    errors: {},
  };
}
