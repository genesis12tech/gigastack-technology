// Pure functions for the reference/website audit. No file I/O: scripts/audit-website.ts does that.
import { createHash } from 'node:crypto';
import { JSDOM } from 'jsdom';

export type ImageExt = 'jpg' | 'png' | 'webp' | 'gif' | 'svg';

export interface ExtractedImage {
  hash: string;
  ext: ImageExt;
  bytes: Uint8Array;
  occurrences: number;
}

export interface PageAudit {
  file: string;
  title: string;
  templateGroup: string;
  sections: { tag: string; id: string; className: string; heading: string }[];
  headings: { level: 1 | 2 | 3; text: string }[];
  links: { href: string; text: string; internal: boolean }[];
  scripts: { src?: string; inlineBytes?: number }[];
  dataAttributes: Record<string, number>;
  images: { file: string; occurrences: number; bytes: number }[];
}

const EXT: Record<string, ImageExt> = {
  png: 'png',
  jpeg: 'jpg',
  jpg: 'jpg',
  webp: 'webp',
  gif: 'gif',
  'svg+xml': 'svg',
};

// Matches every base64 data URI wherever it appears: src, srcset, poster, style url(), <style>, scripts.
const DATA_URI = /data:image\/(png|jpe?g|webp|gif|svg\+xml);base64,([A-Za-z0-9+/=]+)/g;

const clean = (s: string | null | undefined) => (s ?? '').replace(/\s+/g, ' ').trim();

export function extractImages(html: string): ExtractedImage[] {
  const byHash = new Map<string, ExtractedImage>();
  for (const m of html.matchAll(DATA_URI)) {
    const bytes = new Uint8Array(Buffer.from(m[2], 'base64'));
    const hash = createHash('sha256').update(bytes).digest('hex').slice(0, 16);
    const seen = byHash.get(hash);
    if (seen) seen.occurrences++;
    else byHash.set(hash, { hash, ext: EXT[m[1]], bytes, occurrences: 1 });
  }
  return [...byHash.values()];
}

const isInternal = (href: string) => !/^([a-z][a-z0-9+.-]*:|\/\/)/i.test(href);

export function auditPage(fileName: string, html: string, templateGroup = fileName.replace(/\.html$/, '')): PageAudit {
  const doc = new JSDOM(html).window.document;

  const sections = [...doc.querySelectorAll('header, nav, main, section, aside, footer')].map((el) => ({
    tag: el.tagName.toLowerCase(),
    id: el.id,
    className: clean(el.getAttribute('class')),
    heading: clean(el.querySelector('h1, h2, h3')?.textContent),
  }));

  const headings = [...doc.querySelectorAll('h1, h2, h3')].map((el) => ({
    level: Number(el.tagName[1]) as 1 | 2 | 3,
    text: clean(el.textContent),
  }));

  const links = [...doc.querySelectorAll('a[href]')].map((a) => {
    const href = a.getAttribute('href') ?? '';
    return { href, text: clean(a.textContent) || clean(a.getAttribute('aria-label')), internal: isInternal(href) };
  });

  const scripts = [...doc.querySelectorAll('script')].map((s) => {
    const src = s.getAttribute('src');
    return src ? { src } : { inlineBytes: Buffer.byteLength(s.textContent ?? '') };
  });

  const counts: Record<string, number> = {};
  for (const el of doc.querySelectorAll('*')) {
    for (const attr of el.attributes) {
      if (attr.name.startsWith('data-')) counts[attr.name] = (counts[attr.name] ?? 0) + 1;
    }
  }
  const dataAttributes = Object.fromEntries(Object.entries(counts).sort(([a], [b]) => a.localeCompare(b)));

  const images = extractImages(html).map((i) => ({
    file: `${i.hash}.${i.ext}`,
    occurrences: i.occurrences,
    bytes: i.bytes.byteLength,
  }));

  return { file: fileName, title: clean(doc.title), templateGroup, sections, headings, links, scripts, dataAttributes, images };
}

const singulars = (word: string) => [word.replace(/ies$/, 'y'), word.replace(/s$/, '')].filter((w) => w !== word);

/**
 * Template group of each page, named without the site prefix:
 * 1. The site prefix is the hyphen-segment prefix shared by every page except index.html.
 * 2. Pages are grouped by the first segment after it (service-cms and service-web-design → service).
 * 3. A two-word list page is split from its detail family by plural: case-studies stays on its own
 *    and the case-study-* pages become case-study.
 */
export function groupTemplates(fileNames: string[]): Map<string, string> {
  const stems = fileNames.map((f) => f.replace(/\.html$/, '').split('-'));
  const named = stems.filter((s) => s.join('-') !== 'index');

  let common = 0;
  if (named.length > 1) {
    common = Math.min(...named.map((s) => s.length)) - 1;
    for (const s of named) {
      let i = 0;
      while (i < common && s[i] === named[0][i]) i++;
      common = i;
    }
  }

  const rems = stems.map((s) => (s.join('-') === 'index' ? s : s.slice(common)));
  const groups = new Map<string, string>();
  rems.forEach((rem, idx) => {
    const siblings = rems.filter((o, j) => j !== idx && o[0] === rem[0]);
    let group = rem[0];
    if (rem.length === 2 && siblings.some((o) => singulars(rem[1]).includes(o[1]))) {
      group = rem.join('-'); // list page, e.g. case-studies
    } else if (rem.length > 2 && siblings.some((o) => o.length === 2 && singulars(o[1]).includes(rem[1]))) {
      group = rem.slice(0, 2).join('-'); // detail family of that list page, e.g. case-study
    }
    groups.set(fileNames[idx], group);
  });
  // A group with a single page is named by that page's full name (thank-you, not thank).
  const sizes = new Map<string, number>();
  for (const g of groups.values()) sizes.set(g, (sizes.get(g) ?? 0) + 1);
  fileNames.forEach((f, idx) => {
    if (sizes.get(groups.get(f)!) === 1) groups.set(f, rems[idx].join('-'));
  });
  return groups;
}

const cell = (s: string) => s.replace(/\|/g, '\\|');

export function renderWebsiteAudit(pages: PageAudit[]): string {
  const sorted = [...pages].sort((a, b) => a.file.localeCompare(b.file));
  const unique = new Map<string, number>();
  const data: Record<string, number> = {};
  for (const p of sorted) {
    for (const i of p.images) unique.set(i.file, i.bytes);
    for (const [k, v] of Object.entries(p.dataAttributes)) data[k] = (data[k] ?? 0) + v;
  }
  const groups = new Map<string, string[]>();
  for (const p of sorted) groups.set(p.templateGroup, [...(groups.get(p.templateGroup) ?? []), p.file]);
  const totalBytes = [...unique.values()].reduce((a, b) => a + b, 0);

  const out: string[] = [
    '# reference/website audit',
    '',
    '> Generated by `pnpm audit:website` from reference/website. Do not edit by hand.',
    '',
    '## Summary',
    '',
    '| Metric | Value |',
    '| --- | --- |',
    `| Pages | ${sorted.length} |`,
    `| Template groups | ${groups.size} |`,
    `| Unique images (apps/web/public/images) | ${unique.size} |`,
    `| Unique image bytes | ${totalBytes} |`,
    '',
    '### Template groups',
    '',
    '| Group | Pages |',
    '| --- | --- |',
    ...[...groups.entries()].sort(([a], [b]) => a.localeCompare(b)).map(([g, f]) => `| ${g} | ${f.length}: ${f.join(', ')} |`),
    '',
    '### data-* attributes (all pages)',
    '',
    '| Attribute | Count |',
    '| --- | --- |',
    ...Object.entries(data)
      .sort(([a], [b]) => a.localeCompare(b))
      .map(([k, v]) => `| ${k} | ${v} |`),
    '',
  ];

  for (const p of sorted) {
    out.push(`## ${p.file}`, '', `- Title: ${p.title}`, `- Template group: ${p.templateGroup}`, '');
    out.push('### Sections', '', '| Tag | id | class | First heading |', '| --- | --- | --- | --- |');
    for (const s of p.sections) out.push(`| ${s.tag} | ${cell(s.id)} | ${cell(s.className)} | ${cell(s.heading)} |`);
    out.push('', '### Headings (h1–h3)', '');
    for (const h of p.headings) out.push(`${'  '.repeat(h.level - 1)}- h${h.level}: ${h.text}`);
    out.push('', '### Links', '', '| Text | href | Internal |', '| --- | --- | --- |');
    for (const l of p.links) out.push(`| ${cell(l.text)} | ${cell(l.href)} | ${l.internal ? 'yes' : 'no'} |`);
    out.push('', '### Scripts', '');
    for (const s of p.scripts) out.push(s.src ? `- src: ${s.src}` : `- inline: ${s.inlineBytes} bytes`);
    out.push('', '### data-* attributes', '');
    out.push(Object.entries(p.dataAttributes).map(([k, v]) => `${k} ×${v}`).join(', ') || '(none)');
    out.push('', '### Images (base64, extracted)', '');
    for (const i of p.images) out.push(`- ${i.file} ×${i.occurrences} (${i.bytes} bytes)`);
    if (p.images.length === 0) out.push('(none)');
    out.push('');
  }
  return out.join('\n');
}
