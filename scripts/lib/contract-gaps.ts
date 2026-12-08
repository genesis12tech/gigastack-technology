// Gap analysis between the CMS screens (docs/audit-cms.md), the API contract (bundled spec) and the
// reference website pages. Pure functions; scripts/contract-gaps.ts writes docs/contract-gaps.md.
import { JSDOM } from 'jsdom';

/** One input on a CMS screen: a field-table row, a repeater ("(list)") or a repeater's field. */
export type Row = {
  /** Screen file name without the `gigastack-technology-` prefix and `.html`. */
  screen: string;
  section: string;
  field: string;
  /** `Section / Field`, unique within the screen (duplicates get ` [type]` or ` #n`). */
  key: string;
  type: string;
  required: boolean;
  /** The audit's Limit column (maxlength). */
  limit: number | null;
  /** The audit's Min–Max column, or a repeater's min/max (null max = unlimited). */
  min: number | null;
  max: number | null;
};

/**
 * screen -> `Section / Field` -> schema pointer (`Schema#/json/pointer`) or "cms-only"; a whole
 * screen may be "cms-only". Keys starting with `_` are metadata: `_sameAs` maps a screen that shows
 * the same fields as another (a state variant) to that screen; `_reasons`, `_notes` and
 * `_ruledLimits` are read by the report only.
 */
export type FieldMap = Record<string, Record<string, string> | string | unknown>;

export type LimitKind = 'maxLength' | 'minimum' | 'maximum' | 'minItems' | 'maxItems';
export type LimitMismatch = { pointer: string; kind: LimitKind; screen: number | null; spec: number | null; row: Row };
export type Gaps = { unmapped: Row[]; danglingPointers: string[]; limitMismatches: LimitMismatch[] };

export const CMS_ONLY = 'cms-only';
const PREFIX = 'gigastack-technology-';

const cells = (line: string) =>
  line
    .replace(/^\|/, '')
    .replace(/\|$/, '')
    .split('|')
    .map((c) => c.trim());

const num = (s: string): number | null => (/^\d+$/.test(s) ? Number(s) : null);

/** Parses every field table and repeater line of docs/audit-cms.md. */
export function screenFields(auditMd: string): Row[] {
  const out: Row[] = [];
  let screen: string | null = null;
  let block = '';
  let pending: Omit<Row, 'key'>[] = [];
  const flush = () => {
    if (screen) out.push(...withKeys(pending));
    pending = [];
  };
  for (const line of auditMd.split(/\r?\n/)) {
    const h2 = /^## (\S+\.html)$/.exec(line);
    if (h2) {
      flush();
      screen = h2[1].replace(/\.html$/, '').replace(new RegExp(`^${PREFIX}`), '');
      block = '';
      continue;
    }
    if (/^## /.test(line)) {
      flush();
      screen = null;
      continue;
    }
    const h3 = /^### (.+)$/.exec(line);
    if (h3) {
      block = h3[1];
      continue;
    }
    if (!screen) continue;
    if (block === 'Fields' && line.startsWith('| ')) {
      const [section, field, type, required, limit, , minMax] = cells(line);
      if ((section === 'Section' && field === 'Field') || /^-+$/.test(section)) continue;
      const mm = /^(\d+)–(\d+)$/.exec(minMax ?? '');
      pending.push({
        screen,
        section,
        field,
        type,
        required: required === 'yes',
        limit: num(limit ?? ''),
        min: mm ? Number(mm[1]) : null,
        max: mm ? Number(mm[2]) : null,
      });
    }
    if (block === 'Repeaters' && line.startsWith('- ')) {
      const m = /^- (.+?) \(`[^`]+`\): min (\d+), max (\d+|unlimited)[^;]*; fields: (.+)$/.exec(line);
      if (!m) throw new Error(`Unreadable repeater line on ${screen}: ${line}`);
      const required = / \*$/.test(m[1]);
      const section = m[1].replace(/ \*$/, '');
      pending.push({
        screen,
        section,
        field: '(list)',
        type: 'repeater',
        required,
        limit: null,
        min: Number(m[2]),
        max: m[3] === 'unlimited' ? null : Number(m[3]),
      });
      const fields = [...m[4].matchAll(/(.+?) \(([a-z-]+)\)(?:, |$)/g)];
      if (fields.map((f) => f[0]).join('') !== m[4]) throw new Error(`Unreadable repeater fields on ${screen}: ${m[4]}`);
      for (const f of fields) {
        pending.push({ screen, section, field: f[1], type: f[2], required: false, limit: null, min: null, max: null });
      }
    }
  }
  flush();
  return out;
}

/** Gives each row its `Section / Field` key, telling duplicates apart by type, else by position. */
function withKeys(rows: Omit<Row, 'key'>[]): Row[] {
  const base = (r: Omit<Row, 'key'>) => `${r.section || '(no section)'} / ${r.field}`;
  const groups = new Map<string, Omit<Row, 'key'>[]>();
  for (const r of rows) groups.set(base(r), [...(groups.get(base(r)) ?? []), r]);
  return rows.map((r) => {
    const g = groups.get(base(r))!;
    if (g.length === 1) return { ...r, key: base(r) };
    const byType = new Set(g.map((x) => x.type)).size === g.length;
    return { ...r, key: byType ? `${base(r)} [${r.type}]` : `${base(r)} #${g.indexOf(r) + 1}` };
  });
}

// eslint-disable-next-line @typescript-eslint/no-explicit-any
type Node = Record<string, any>;

/**
 * Resolves `Schema#/json/pointer` against `spec.components.schemas`, following `$ref` at every step.
 * Returns the (dereferenced) schema node, or null when any step is missing.
 */
export function resolvePointer(spec: Node, pointer: string): Node | null {
  const m = /^([A-Za-z0-9]+)#(\/.*)?$/.exec(pointer);
  if (!m) return null;
  const schemas: Node = spec.components?.schemas ?? {};
  const deref = (n: Node | undefined): Node | undefined => {
    for (let i = 0; n && typeof n.$ref === 'string' && i < 32; i++) {
      const r = /^#\/components\/schemas\/(.+)$/.exec(n.$ref);
      n = r ? schemas[r[1]] : undefined;
    }
    return n;
  };
  let node = deref(schemas[m[1]]);
  for (const raw of (m[2] ?? '').split('/').slice(1)) {
    const seg = raw.replace(/~1/g, '/').replace(/~0/g, '~');
    if (!node || typeof node !== 'object' || !(seg in node)) return null;
    node = deref(node[seg]);
  }
  return node && typeof node === 'object' ? node : null;
}

/** The screen's own map (after `_sameAs`), "cms-only" for a whole screen, or undefined. */
export function screenMap(map: FieldMap, screen: string): Record<string, string> | string | undefined {
  const same = (map._sameAs ?? {}) as Record<string, string>;
  const entry = map[same[screen] ?? screen];
  return entry as Record<string, string> | string | undefined;
}

/** Every pointer in the map, with where it is used, in map order. */
function pointers(map: FieldMap): { where: string; pointer: string }[] {
  const out: { where: string; pointer: string }[] = [];
  for (const [screen, entry] of Object.entries(map)) {
    if (screen.startsWith('_') || !entry || typeof entry !== 'object') continue;
    for (const [key, p] of Object.entries(entry as Record<string, string>)) {
      if (p !== CMS_ONLY) out.push({ where: `${screen} › ${key}`, pointer: p });
    }
  }
  return out;
}

/** Rows with no map entry, map pointers that do not resolve, and limits that differ from the spec. */
export function findGaps(rows: Row[], map: FieldMap, spec: Node): Gaps {
  const unmapped: Row[] = [];
  const limitMismatches: LimitMismatch[] = [];
  const danglingPointers = pointers(map)
    .filter((p) => resolvePointer(spec, p.pointer) === null)
    .map((p) => `${p.where} → ${p.pointer}`);
  for (const row of rows) {
    const entry = screenMap(map, row.screen);
    if (entry === CMS_ONLY) continue;
    const pointer = entry && typeof entry === 'object' ? entry[row.key] : undefined;
    if (pointer === undefined) {
      unmapped.push(row);
      continue;
    }
    if (pointer === CMS_ONLY) continue;
    const node = resolvePointer(spec, pointer);
    if (!node) continue;
    const check = (kind: LimitKind, screen: number | null, specValue: number | null) => {
      if (screen !== specValue) limitMismatches.push({ pointer, kind, screen, spec: specValue, row });
    };
    const val = (k: LimitKind): number | null => (typeof node[k] === 'number' ? node[k] : null);
    if (row.type === 'repeater') {
      check('minItems', row.min ?? 0, val('minItems') ?? 0);
      check('maxItems', row.max, val('maxItems'));
      continue;
    }
    if (row.limit !== null) check('maxLength', row.limit, val('maxLength'));
    if (row.min !== null) check('minimum', row.min, val('minimum'));
    if (row.max !== null) check('maximum', row.max, val('maximum'));
  }
  return { unmapped, danglingPointers, limitMismatches };
}

/** Every pointer tagged `x-cms: none` (website content no CMS screen sets), per component schema, without following $ref. */
export function cmsNone(spec: Node): string[] {
  const out: string[] = [];
  const walk = (n: unknown, p: string) => {
    if (!n || typeof n !== 'object') return;
    const o = n as Node;
    if (o['x-cms'] === 'none') out.push(p);
    for (const [k, v] of Object.entries(o)) {
      if (k === 'properties' && v && typeof v === 'object') for (const [name, s] of Object.entries(v)) walk(s, `${p}/properties/${name}`);
      else if (k === 'items' || k === 'allOf' || k === 'oneOf') walk(v, `${p}/${k}`);
      else if (Array.isArray(o) && /^\d+$/.test(k)) walk(v, `${p}/${k}`);
    }
  };
  for (const [name, s] of Object.entries<Node>(spec.components?.schemas ?? {})) walk(s, `${name}#`);
  return out;
}

/**
 * Leaf fields under `roots` that no field-map pointer reaches (a pointer reaches a field when one is
 * the other's ancestor or they are equal). Follows $ref except into `stopAt` schemas (shared leaves
 * such as Media, reported whole) and skips subtrees tagged `x-cms: none` (listed by cmsNone).
 */
export function unsetFields(spec: Node, map: FieldMap, roots: string[], stopAt: string[] = []): string[] {
  const used = pointers(map).map((p) => p.pointer);
  const reached = (p: string) => used.some((q) => q === p || q.startsWith(`${p}/`) || p.startsWith(`${q}/`));
  const schemas: Node = spec.components?.schemas ?? {};
  const out: string[] = [];
  const walk = (s: Node | undefined, p: string, depth: number) => {
    if (!s || depth > 12 || s['x-cms'] === 'none') return;
    if (typeof s.$ref === 'string') {
      const name = s.$ref.replace('#/components/schemas/', '');
      if (stopAt.includes(name)) {
        if (!reached(p)) out.push(p);
        return;
      }
      return walk(schemas[name], p, depth + 1);
    }
    if (s.properties) {
      for (const [k, v] of Object.entries<Node>(s.properties)) walk(v, `${p}/properties/${k}`, depth + 1);
    } else if (s.items) walk(s.items, `${p}/items`, depth + 1);
    else if (Array.isArray(s.allOf)) s.allOf.forEach((a: Node, i: number) => walk(a, `${p}/allOf/${i}`, depth + 1));
    else if (!reached(p)) out.push(p);
  };
  for (const r of roots) walk(schemas[r], `${r}#`, 0);
  return out;
}

/** Every string in a JSON value, recursively; multi-paragraph strings also yield each paragraph. */
export function fixtureStrings(x: unknown, out: string[] = []): string[] {
  if (typeof x === 'string') {
    out.push(x);
    if (x.includes('\n')) out.push(...x.split(/\n+/));
  } else if (x && typeof x === 'object') for (const v of Object.values(x)) fixtureStrings(v, out);
  return out;
}

const norm = (t: string) => t.replace(/[ \t\n\r\f]+/g, ' ').trim();

/**
 * Visible `<main>` text nodes (3+ characters after collapsing whitespace; not inside script, style,
 * svg, template, noscript or a `[hidden]` element) that are absent from every string of the fixture,
 * in document order, without repeats. "Absent" means not a substring of any fixture string, so a
 * highlight span inside a stored headline counts as present. `allow` may accept a node anyway.
 */
export function uncoveredText(
  html: string,
  fixtureJson: unknown,
  allow: (text: string, el: Element) => boolean = () => false,
): string[] {
  const doc = new JSDOM(html).window.document;
  const main = doc.querySelector('main');
  if (!main) return [];
  const pool = fixtureStrings(fixtureJson).map(norm);
  const walker = doc.createTreeWalker(main, 4 /* NodeFilter.SHOW_TEXT */);
  const out: string[] = [];
  for (let n = walker.nextNode(); n; n = walker.nextNode()) {
    const el = n.parentElement!;
    const t = norm(n.textContent ?? '');
    if (t.length < 3) continue;
    if (el.closest('script, style, svg, template, noscript, [hidden]')) continue;
    if (pool.some((s) => s.includes(t))) continue;
    if (allow(t, el)) continue;
    if (!out.includes(t)) out.push(t);
  }
  return out;
}
