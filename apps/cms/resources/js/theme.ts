/**
 * The theme engine in the browser (FR-C16): brand colours in, the website's CSS tokens and the
 * contrast rows out, for the Site Settings live preview. app/Domain/Settings/Actions/GenerateTheme.php
 * and ContrastCheck.php are its twin on the server, which decides at publish. Both read
 * packages/tokens/theme-fixture.json: each derived token keeps its OKLCH offset from the default brand
 * colour, and colours outside sRGB lose chroma until they fit (culori clampChroma in oklch).
 */
import { clampChroma, converter, formatHex, wcagContrast } from 'culori';
import fixture from '../../../../packages/tokens/theme-fixture.json' with { type: 'json' };
import tokens from '../../../../packages/tokens/tokens.json' with { type: 'json' };

export type BrandColour = 'primary' | 'accent' | 'secondary' | 'page' | 'surface' | 'text' | 'muted';
export type ThemeInput = Record<BrandColour, string>;
export type ThemeTokens = Record<'light' | 'dark' | 'scale', Record<string, string>>;
export type ContrastInput = {
  oHeader: string;
  oFooter: string;
  oLink: string;
  footerBg: 'dark' | 'light' | 'brand';
  announce: boolean;
  announceStyle: 'gradient' | 'brand' | 'dark';
};
export type ContrastRow = { label: string; fg: string; bg: string; min: number; note: string | null; ratio: number; ok: boolean };

type Stop = { from: BrandColour; dL: number; dC: number; dH: number };
type Spec = { template: string; stops: Array<Stop | { onColour: Stop }> };
type Oklch = { mode: 'oklch'; l: number; c: number; h?: number };

const toOklch = converter('oklch') as (colour: string) => Oklch;
const derived = fixture.derived as Record<keyof ThemeTokens, Record<string, Spec>>;
const PARTS = ['light', 'dark', 'scale'] as const;

/** A brand colour moved by a token's offset, brought into sRGB, as #RRGGBB. */
function shade(input: ThemeInput, stop: Stop): string {
  const base = toOklch(input[stop.from]);
  const achromatic = base.c < fixture.achromatic;
  const colour: Oklch = {
    mode: 'oklch',
    l: Math.min(1, Math.max(0, base.l + stop.dL)),
    c: achromatic ? 0 : Math.max(0, base.c + stop.dC),
    h: achromatic ? 0 : ((((base.h ?? 0) + stop.dH) % 360) + 360) % 360,
  };
  return formatHex(clampChroma(colour, 'oklch')).toUpperCase();
}

/** White or ink, whichever reads better on bg (the reference's onColour). */
export function onColour(bg: string): string {
  return wcagContrast(fixture.white, bg) >= wcagContrast(fixture.ink, bg) ? fixture.white : fixture.ink;
}

/** The website's token maps for these brand colours: derived tokens replaced, the rest from tokens.json. */
export function generateTheme(input: ThemeInput): ThemeTokens {
  const theme = { light: { ...tokens.light }, dark: { ...tokens.dark }, scale: { ...tokens.scale } } as ThemeTokens;
  for (const part of PARTS) {
    for (const [token, spec] of Object.entries(derived[part])) {
      const values = spec.stops.map(stop => ('onColour' in stop ? onColour(shade(input, stop.onColour)) : shade(input, stop)));
      theme[part][token] = spec.template.replace(/\{(\d+)\}/g, (_, i: string) => values[Number(i)]);
    }
  }
  return theme;
}

/** The reference's mix(): a straight blend of two hex colours in 8-bit RGB. */
export function mix(a: string, b: string, t: number): string {
  const rgb = (hex: string) => [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16));
  const x = rgb(a);
  const y = rgb(b);
  return '#' + x.map((v, i) => Math.round(Math.max(0, Math.min(255, v + (y[i] - v) * t))).toString(16).padStart(2, '0')).join('').toUpperCase();
}

/** The footer's background: the Advanced override, else the Footer tab's choice (reference footerBg()). */
export function footerBackground(input: ThemeInput, o: Pick<ContrastInput, 'oFooter' | 'footerBg'>): string {
  return o.oFooter || { dark: fixture.ink, light: mix(input.page, '#000000', 0.03), brand: input.primary }[o.footerBg];
}

/** The reference's contrastRows(): what is checked, against WCAG 2.2 (4.5:1 text, 3:1 large text). */
export function contrastRows(input: ThemeInput, o: ContrastInput): ContrastRow[] {
  const on = onColour(input.primary);
  const rows: Array<Omit<ContrastRow, 'ratio' | 'ok'>> = [
    { label: 'Body text on the page', fg: input.text, bg: input.page, min: 4.5, note: null },
    { label: 'Secondary text on cards', fg: input.muted, bg: input.surface, min: 4.5, note: null },
    { label: 'Button label on Primary', fg: on, bg: input.primary, min: 4.5, note: on === fixture.white ? 'White label chosen automatically' : 'Dark label chosen automatically' },
    { label: 'Links on cards', fg: o.oLink || input.primary, bg: input.surface, min: 4.5, note: null },
    { label: 'Accent words in large headings', fg: input.accent, bg: input.page, min: 3, note: null },
  ];
  if (o.oHeader) {
    rows.push({ label: 'Menu text on header override', fg: input.text, bg: o.oHeader, min: 4.5, note: null });
  }
  const footer = footerBackground(input, o);
  rows.push({ label: 'Footer text', fg: onColour(footer), bg: footer, min: 4.5, note: null });
  if (o.announce && o.announceStyle === 'brand') {
    rows.push({ label: 'Announcement bar text', fg: fixture.white, bg: input.primary, min: 4.5, note: null });
  }
  return rows.map(row => {
    const ratio = wcagContrast(row.fg, row.bg);
    return { ...row, ratio: Math.round(ratio * 100) / 100, ok: ratio >= row.min };
  });
}
