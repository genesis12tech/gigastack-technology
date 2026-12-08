// pnpm audit:website — audits reference/website into docs/audit-website.md and writes every
// base64 image once, by content hash, to apps/web/public/images/. Safe to re-run.
import { existsSync, mkdirSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { auditPage, extractImages, groupTemplates, renderWebsiteAudit } from './lib/website-audit.ts';

const root = join(import.meta.dirname, '..');
const refDir = join(root, 'reference/website');
const imgDir = join(root, 'apps/web/public/images');
const outFile = join(root, 'docs/audit-website.md');

const files = readdirSync(refDir).filter((f) => f.endsWith('.html')).sort();
const groups = groupTemplates(files);
mkdirSync(imgDir, { recursive: true });

let written = 0;
const pages = files.map((file) => {
  const html = readFileSync(join(refDir, file), 'utf8');
  for (const img of extractImages(html)) {
    const target = join(imgDir, `${img.hash}.${img.ext}`);
    if (!existsSync(target)) {
      writeFileSync(target, img.bytes);
      written++;
    }
  }
  return auditPage(file, html, groups.get(file));
});

const md = renderWebsiteAudit(pages);
writeFileSync(outFile, md);

const summary = md.slice(md.indexOf('## Summary'), md.indexOf('### Template groups')).trim();
console.log(summary);
console.log(`\nNew image files written: ${written}`);
