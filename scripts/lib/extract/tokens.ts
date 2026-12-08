// Pure function: reads the design-token CSS blocks of a reference/website page. No file I/O.
import { JSDOM } from 'jsdom';

export type Tokens = {
  light: Record<string, string>;
  dark: Record<string, string>;
  scale: Record<string, string>;
};

/** Splits "a:b; c:d" into declarations, ignoring semicolons inside parentheses or quotes. */
function declarations(body: string): [string, string][] {
  const out: [string, string][] = [];
  let depth = 0;
  let quote = '';
  let cur = '';
  const flush = () => {
    const i = cur.indexOf(':');
    const name = cur.slice(0, i).trim();
    if (i > 0 && name.startsWith('--')) out.push([name, cur.slice(i + 1).trim()]);
    cur = '';
  };
  for (const ch of body) {
    if (quote) {
      if (ch === quote) quote = '';
    } else if (ch === '"' || ch === "'") quote = ch;
    else if (ch === '(') depth++;
    else if (ch === ')') depth--;
    else if (ch === ';' && depth === 0) {
      flush();
      continue;
    }
    cur += ch;
  }
  flush();
  return out;
}

/** Bodies of every top-level rule `selector{...}` (no nesting inside, so a plain scan is enough). */
function blocks(css: string, selector: RegExp): string[] {
  const clean = css.replace(/\/\*[\s\S]*?\*\//g, '');
  const re = new RegExp(String.raw`(?:^|[}\s])(${selector.source})\s*\{([^}]*)\}`, 'g');
  return [...clean.matchAll(re)].map((m) => m[m.length - 1]);
}

function resolve(value: string, vars: Map<string, string>, chain: string[] = []): string {
  return value.replace(/var\(\s*(--[\w-]+)\s*(?:,([^()]*))?\)/g, (_, name: string, fallback?: string) => {
    if (chain.includes(name)) throw new Error(`Circular var(${name})`);
    const v = vars.get(name);
    if (v === undefined) {
      if (fallback !== undefined) return fallback.trim();
      throw new Error(`Unresolved var(${name})`);
    }
    return resolve(v, vars, [...chain, name]);
  });
}

export function parseTokens(html: string): Tokens {
  const doc = new JSDOM(html).window.document;
  const css = [...doc.querySelectorAll('style')].map((s) => s.textContent ?? '').join('\n');

  const rootBody = blocks(css, /:root/).find((b) => b.includes('--color-'));
  const darkBody = blocks(css, /\[data-theme="dark"\]/).find((b) => b.includes('--dark-') || b.includes('--color-'));
  if (!rootBody) throw new Error('No :root block with --color- tokens');
  if (!darkBody) throw new Error('No [data-theme="dark"] block');

  const rootDecls = declarations(rootBody);
  const darkDecls = declarations(darkBody);
  const vars = new Map(rootDecls);

  // Tokens the dark block overrides (colours, plus the --shadow-* set) are themeable: they sit in light and dark.
  const themed = new Set(darkDecls.map(([k]) => k));
  const isThemed = (k: string) => k.startsWith('--color-') || themed.has(k);

  const light: Record<string, string> = {};
  const scale: Record<string, string> = {};
  for (const [k, v] of rootDecls) {
    if (k.startsWith('--dark-')) continue;
    (isThemed(k) ? light : scale)[k] = resolve(v, vars);
  }

  const dark: Record<string, string> = {};
  for (const [k, v] of darkDecls) dark[k] = resolve(v, vars);

  return { light, dark, scale };
}
