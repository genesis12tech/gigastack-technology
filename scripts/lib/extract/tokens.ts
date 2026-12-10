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

/**
 * Tokens for values the references write in component rules instead of :root (W2 shell: the floating
 * buttons come from the reference/cms Site settings preview, the menu and skip link from reference/website).
 * Each names the rule it is read from and the key it follows in tokens.json. A rule or value that
 * disappears from the reference fails the extract instead of keeping a stale number.
 */
type ComponentToken = {
  name: string;
  group: 'light' | 'scale';
  after: string;
  source: 'website' | 'cms';
  selector: string;
  property: string;
  /** Pulls the token out of the declared value (first group); the whole value when absent. */
  pick?: RegExp;
};

export const COMPONENT_TOKENS: readonly ComponentToken[] = [
  { name: '--color-whatsapp', group: 'light', after: '--color-text-on-accent', source: 'cms', selector: '.pv-fab.wa', property: 'background' },
  { name: '--color-text-on-whatsapp', group: 'light', after: '--color-whatsapp', source: 'cms', selector: '.pv-fab.wa', property: 'color' },
  { name: '--space-0-5', group: 'scale', after: '--letter-spacing-eyebrow', source: 'website', selector: '.mega-list', property: 'gap' },
  { name: '--space-2-5', group: 'scale', after: '--space-2', source: 'cms', selector: '.pv-float-btns', property: 'gap' },
  { name: '--size-fab', group: 'scale', after: '--size-touch', source: 'cms', selector: '.pv-fab', property: 'width' },
  { name: '--size-bullet', group: 'scale', after: '--size-fab', source: 'website', selector: '.mega-list a::before', property: 'width' },
  { name: '--offset-reveal', group: 'scale', after: '--size-bullet', source: 'website', selector: '.mega', property: 'transform', pick: /translateY\(-(\d+px)\)/ },
  { name: '--offset-offscreen', group: 'scale', after: '--offset-reveal', source: 'website', selector: '.skip-link', property: 'top', pick: /^-(\d+px)$/ },
];

/** #fff → #FFFFFF, as the :root colours are written. */
const hex = (v: string) =>
  /^#[0-9a-f]{3}$/i.test(v) ? `#${[...v.slice(1)].map((c) => c + c).join('')}`.toUpperCase() : /^#[0-9a-f]{6}$/i.test(v) ? v.toUpperCase() : v;

const styleText = (html: string) =>
  [...new JSDOM(html).window.document.querySelectorAll('style')].map((s) => s.textContent ?? '').join('\n');

/** Inserts `value` under `name` right after `after`, keeping the other keys in order. */
function insertAfter(map: Record<string, string>, after: string, name: string, value: string): Record<string, string> {
  if (!(after in map)) throw new Error(`Token ${name}: anchor ${after} is missing`);
  const out: Record<string, string> = {};
  for (const [k, v] of Object.entries(map)) {
    if (k === name) continue;
    out[k] = v;
    if (k === after) out[name] = value;
  }
  return out;
}

export function withComponentTokens(tokens: Tokens, pages: { website: string; cms: string }): Tokens {
  const css = { website: styleText(pages.website), cms: styleText(pages.cms) };
  const escaped = (s: string) => new RegExp(s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
  let { light, scale } = tokens;
  for (const t of COMPONENT_TOKENS) {
    const declared = blocks(css[t.source], escaped(t.selector))
      .flatMap((body) => declarations(`;${body}`.replace(/;\s*([a-z-]+)\s*:/g, ';--$1:')))
      .find(([k]) => k === `--${t.property}`)?.[1];
    if (declared === undefined) throw new Error(`Token ${t.name}: no ${t.property} in ${t.selector} (reference/${t.source})`);
    const value = t.pick ? t.pick.exec(declared)?.[1] : declared;
    if (!value) throw new Error(`Token ${t.name}: ${t.selector} ${t.property} "${declared}" does not match ${t.pick}`);
    if (t.group === 'light') light = insertAfter(light, t.after, t.name, hex(value));
    else scale = insertAfter(scale, t.after, t.name, value);
  }
  return { ...tokens, light, scale };
}
