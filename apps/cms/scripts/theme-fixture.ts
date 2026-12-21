/**
 * Writes packages/tokens/theme-fixture.json, the one fixture both theme engines read (FR-C16):
 * resources/js/theme.ts (culori) and app/Domain/Settings/Actions/GenerateTheme.php.
 *
 * - derived: for every brand-coloured token in tokens.json, the brand input it follows and its OKLCH
 *   offset (dL, dC, dH) from that input's default, so the default inputs give tokens.json back and a new
 *   brand colour moves the whole family (product owner, 2026-12-15: "keep default offsets").
 * - cases: brand sets with the tokens and contrast rows culori gives for them. Both engines are tested
 *   against these.
 *
 * Run: pnpm --filter cms theme:fixture. Re-run when tokens.json changes; never run in CI.
 */
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { clampChroma, converter, formatHex, wcagContrast } from 'culori';

type Input = 'primary' | 'accent' | 'secondary' | 'page' | 'surface' | 'text' | 'muted';
type Stop = { from: Input; dL: number; dC: number; dH: number };
type Spec = { template: string; stops: Array<Stop | { onColour: Stop }> };
type Oklch = { mode: 'oklch'; l: number; c: number; h?: number };

const here = dirname(fileURLToPath(import.meta.url));
const tokensDir = resolve(here, '../../../packages/tokens');
const tokens = JSON.parse(readFileSync(`${tokensDir}/tokens.json`, 'utf8')) as Record<'light' | 'dark' | 'scale', Record<string, string>>;
const oklch = converter('oklch') as (color: string | object) => Oklch;

const ACHROMATIC = 0.0001;
const WHITE = '#FFFFFF';
const INK = '#141421';

const defaults: Record<Input, string> = {
  primary: tokens.light['--color-primary'],
  accent: tokens.light['--color-accent'],
  secondary: tokens.light['--color-secondary'],
  page: tokens.light['--color-surface-page'],
  surface: tokens.light['--color-surface-card'],
  text: tokens.light['--color-text-primary'],
  muted: tokens.light['--color-text-secondary'],
};

/** Which input each colour in a token's default value follows, in order. "on:x" = the label colour on x. */
const FAMILIES: Record<'light' | 'dark' | 'scale', Record<string, string[]>> = {
  light: {
    '--color-primary': ['primary'], '--color-primary-hover': ['primary'], '--color-primary-subtle': ['primary'],
    '--color-primary-soft': ['primary'], '--color-primary-strong': ['primary'], '--color-primary-border': ['primary'],
    '--color-accent': ['accent'], '--color-accent-soft': ['accent'], '--color-accent-ring': ['accent'],
    '--color-secondary': ['secondary'], '--color-secondary-text': ['secondary'], '--color-secondary-subtle': ['secondary'],
    '--color-gradient-brand': ['accent', 'accent', 'primary', 'secondary', 'secondary'],
    '--color-gradient-text': ['accent', 'primary'], '--color-gradient-wash': ['primary', 'secondary'],
    '--color-text-primary': ['text'], '--color-text-secondary': ['muted'], '--color-placeholder-text': ['muted'],
    '--color-surface-page': ['page'], '--color-surface-card': ['surface'],
    '--color-overlay-row-hover': ['primary'], '--color-header-active': ['primary'],
    '--color-sidebar-active-bg': ['primary'], '--color-sidebar-active-text': ['primary'],
    '--color-text-on-primary': ['on:primary'], '--color-text-on-accent': ['on:accent'],
  },
  dark: {
    '--color-primary': ['primary'], '--color-primary-hover': ['primary'], '--color-primary-strong': ['primary'],
    '--color-primary-subtle': ['primary'], '--color-primary-soft': ['primary'], '--color-primary-border': ['primary'],
    '--color-accent-soft': ['accent'], '--color-secondary-text': ['secondary'], '--color-secondary-subtle': ['secondary'],
    '--color-gradient-text': ['accent', 'primary'], '--color-gradient-wash': ['primary', 'secondary'],
    '--color-overlay-row-hover': ['primary'], '--color-text-on-primary': ['on:dark-primary'],
  },
  scale: { '--focus-ring': ['accent'] },
};

const HEX = /#[0-9A-Fa-f]{6}\b/g;

function offset(from: Input, hex: string): Stop {
  const base = oklch(defaults[from]);
  const target = oklch(hex);
  const baseH = base.c < ACHROMATIC ? 0 : (base.h ?? 0);
  const targetH = target.c < ACHROMATIC ? baseH : (target.h ?? 0);
  let dH = targetH - baseH;
  if (dH > 180) dH -= 360;
  if (dH <= -180) dH += 360;
  return { from, dL: target.l - base.l, dC: target.c - base.c, dH };
}

function buildDerived(): Record<'light' | 'dark' | 'scale', Record<string, Spec>> {
  const out = { light: {}, dark: {}, scale: {} } as Record<'light' | 'dark' | 'scale', Record<string, Spec>>;
  for (const theme of ['light', 'dark', 'scale'] as const) {
    for (const [token, families] of Object.entries(FAMILIES[theme])) {
      const value = tokens[theme][token];
      if (value === undefined) throw new Error(`${theme} ${token} is not in tokens.json`);
      const colours = value.match(HEX) ?? [];
      if (colours.length !== families.length) throw new Error(`${theme} ${token}: ${colours.length} colours for ${families.length} families`);
      let n = 0;
      const template = value.replace(HEX, () => `{${n++}}`);
      const stops = families.map((family, i) => {
        if (family === 'on:primary') return { onColour: offset('primary', defaults.primary) };
        if (family === 'on:accent') return { onColour: offset('accent', defaults.accent) };
        if (family === 'on:dark-primary') return { onColour: offset('primary', tokens.dark['--color-primary']) };
        return offset(family as Input, colours[i]);
      });
      out[theme][token] = { template, stops };
    }
  }
  return out;
}

/* The engine, written plainly with culori, as the oracle the two engines are tested against. */

function shade(input: Record<Input, string>, stop: Stop): string {
  const base = oklch(input[stop.from]);
  const achromatic = base.c < ACHROMATIC;
  const colour: Oklch = {
    mode: 'oklch',
    l: Math.min(1, Math.max(0, base.l + stop.dL)),
    c: achromatic ? 0 : Math.max(0, base.c + stop.dC),
    h: achromatic ? 0 : ((((base.h ?? 0) + stop.dH) % 360) + 360) % 360,
  };
  return formatHex(clampChroma(colour, 'oklch')).toUpperCase();
}

function onColour(bg: string): string {
  return wcagContrast(WHITE, bg) >= wcagContrast(INK, bg) ? WHITE : INK;
}

function generate(input: Record<Input, string>, derived: ReturnType<typeof buildDerived>) {
  const out = { light: {}, dark: {}, scale: {} } as Record<'light' | 'dark' | 'scale', Record<string, string>>;
  for (const theme of ['light', 'dark', 'scale'] as const) {
    for (const [token, spec] of Object.entries(derived[theme])) {
      const values = spec.stops.map(stop => ('onColour' in stop ? onColour(shade(input, stop.onColour)) : shade(input, stop)));
      out[theme][token] = spec.template.replace(/\{(\d+)\}/g, (_, i: string) => values[Number(i)]);
    }
  }
  return out;
}

type ContrastInput = { oHeader: string; oFooter: string; oLink: string; footerBg: 'dark' | 'light' | 'brand'; announce: boolean; announceStyle: 'gradient' | 'brand' | 'dark' };

function mix(a: string, b: string, t: number): string {
  const rgb = (h: string) => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16));
  const x = rgb(a);
  const y = rgb(b);
  return '#' + x.map((v, i) => Math.round(Math.max(0, Math.min(255, v + (y[i] - v) * t))).toString(16).padStart(2, '0')).join('').toUpperCase();
}

/** The reference's contrastRows(), verbatim in labels, pairs and minimums. */
function contrastRows(c: Record<Input, string>, o: ContrastInput) {
  const on = onColour(c.primary);
  const rows: Array<{ label: string; fg: string; bg: string; min: number; note: string | null }> = [
    { label: 'Body text on the page', fg: c.text, bg: c.page, min: 4.5, note: null },
    { label: 'Secondary text on cards', fg: c.muted, bg: c.surface, min: 4.5, note: null },
    { label: 'Button label on Primary', fg: on, bg: c.primary, min: 4.5, note: on === WHITE ? 'White label chosen automatically' : 'Dark label chosen automatically' },
    { label: 'Links on cards', fg: o.oLink || c.primary, bg: c.surface, min: 4.5, note: null },
    { label: 'Accent words in large headings', fg: c.accent, bg: c.page, min: 3, note: null },
  ];
  if (o.oHeader) rows.push({ label: 'Menu text on header override', fg: c.text, bg: o.oHeader, min: 4.5, note: null });
  const footer = o.oFooter || { dark: INK, light: mix(c.page, '#000000', 0.03), brand: c.primary }[o.footerBg];
  rows.push({ label: 'Footer text', fg: onColour(footer), bg: footer, min: 4.5, note: null });
  if (o.announce && o.announceStyle === 'brand') rows.push({ label: 'Announcement bar text', fg: WHITE, bg: c.primary, min: 4.5, note: null });
  return rows.map(row => {
    const ratio = wcagContrast(row.fg, row.bg);
    return { ...row, ratio: Math.round(ratio * 100) / 100, ok: ratio >= row.min };
  });
}

const plain: ContrastInput = { oHeader: '', oFooter: '', oLink: '', footerBg: 'dark', announce: false, announceStyle: 'gradient' };

const CASES: Array<{ name: string; input: Record<Input, string>; contrast: ContrastInput }> = [
  { name: 'defaults', input: defaults, contrast: plain },
  { name: 'high contrast palette', input: { primary: '#7400BD', secondary: '#05C6FB', accent: '#C4007A', page: '#FFFFFF', surface: '#FFFFFF', text: '#0B0B14', muted: '#474A55' }, contrast: { ...plain, footerBg: 'light', announce: true, announceStyle: 'brand' } },
  { name: 'night launch palette', input: { primary: '#6B2BD9', secondary: '#22D3EE', accent: '#E11D74', page: '#F3F2FA', surface: '#FFFFFF', text: '#17142B', muted: '#5D5A73' }, contrast: { ...plain, footerBg: 'brand', oHeader: '#F3F2FA' } },
  { name: 'very light primary', input: { ...defaults, primary: '#E0D4FF' }, contrast: { ...plain, oLink: '#1A56DB' } },
  { name: 'very dark primary', input: { ...defaults, primary: '#1A0033' }, contrast: { ...plain, oFooter: '#FFFFFF' } },
  { name: 'grey primary', input: { ...defaults, primary: '#777777', muted: '#9A9CA5' }, contrast: plain },
  { name: 'saturated green', input: { ...defaults, primary: '#00FF66', accent: '#FFEE00', secondary: '#0000FF' }, contrast: plain },
];

const derived = buildDerived();
const fixture = {
  $comment: 'Generated by apps/cms/scripts/theme-fixture.ts from packages/tokens/tokens.json. Do not edit by hand.',
  achromatic: ACHROMATIC,
  white: WHITE,
  ink: INK,
  defaults,
  derived,
  cases: CASES.map(c => ({ ...c, expected: { ...generate(c.input, derived), rows: contrastRows(c.input, c.contrast) } })),
};

/* The default brand must give tokens.json back, within ±1 per sRGB channel. */
const back = fixture.cases[0].expected;
for (const theme of ['light', 'dark', 'scale'] as const) {
  for (const token of Object.keys(derived[theme])) {
    const want = tokens[theme][token].match(HEX) ?? [];
    const got = back[theme][token].match(HEX) ?? [];
    want.forEach((hex, i) => {
      const a = [1, 3, 5].map(j => parseInt(hex.slice(j, j + 2), 16));
      const b = [1, 3, 5].map(j => parseInt(got[i].slice(j, j + 2), 16));
      if (a.some((v, j) => Math.abs(v - b[j]) > 1)) {
        throw new Error(`${theme} ${token}: defaults give ${got[i]}, tokens.json has ${hex}`);
      }
    });
  }
}

writeFileSync(`${tokensDir}/theme-fixture.json`, JSON.stringify(fixture, null, 2) + '\n');
console.log(`theme-fixture.json: ${Object.keys(derived.light).length} light, ${Object.keys(derived.dark).length} dark, ${Object.keys(derived.scale).length} scale tokens; ${fixture.cases.length} cases.`);
