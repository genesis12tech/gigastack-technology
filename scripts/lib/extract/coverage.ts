// Test helper: which visible <main> texts of a reference page are not held by a fixture. Read-only.
import { loadPage, txt } from './dom.ts';

/** Every string value in a fixture body (or schema), recursively. */
export function strings(x: unknown, out: string[] = []): string[] {
  if (typeof x === 'string') out.push(x);
  else if (x && typeof x === 'object') for (const v of Object.values(x)) strings(v, out);
  return out;
}

const norm = (t: string) => t.replace(/[ \t\n\r\f]+/g, ' ').trim();

/**
 * Visible <main> text nodes (outside svg/script/style) that the fixture body does not hold. A node
 * is covered when its whole text, or the whole text of one of its 3 nearest ancestors (a heading
 * holding a highlight span), equals a string value of `body`. Anything else must be accepted by
 * `allow`, which receives the node text, its parent element and those candidate texts.
 */
export function uncovered(
  fileName: string,
  body: unknown,
  allow: (t: string, el: Element, candidates: string[]) => boolean = () => false,
): string[] {
  const own = new Set(strings(body));
  const doc = loadPage(fileName);
  const main = doc.querySelector('main')!;
  const walk = doc.createTreeWalker(main, 4 /* NodeFilter.SHOW_TEXT */);
  const missing = new Set<string>();
  for (let n = walk.nextNode(); n; n = walk.nextNode()) {
    const el = n.parentElement!;
    const t = norm(n.textContent ?? '');
    if (!t || el.closest('svg, script, style')) continue;
    const candidates = [t];
    for (let e: Element | null = el, i = 0; e && e !== main && i < 3; e = e.parentElement, i++) candidates.push(txt(e));
    if (candidates.some((c) => own.has(c))) continue;
    if (allow(t, el, candidates)) continue;
    missing.add(t);
  }
  return [...missing];
}
