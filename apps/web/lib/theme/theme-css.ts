/**
 * Turns the published Settings.theme into the CSS injected in the root layout <style> (FR-W04).
 *
 * - Settings.theme.tokens is the rendered source of truth (docs/contract-gaps.md T3): the CMS resolves
 *   its controls (colours, radius, shadows, spacing, sizes) into tokens. Only tokens that differ from
 *   packages/tokens are written, because app/styles/tokens.css already holds the defaults.
 * - Font families always come from next/font (lib/fonts), so the faces that are actually loaded are used.
 * - Component overrides get their own variables; components read them with the token as fallback,
 *   e.g. var(--override-footer-bg, var(--color-surface-inverse)).
 * - customCss goes last, after the theme styles.
 *
 * Settings are CMS input: names and values that could break out of a declaration or the <style>
 * element are dropped, and "</style" in custom CSS is neutralised.
 */
import type { Settings } from "@gigastack/api-client";
import defaults from "@gigastack/tokens/tokens.json";

export type SettingsTheme = Settings["theme"];
export type FontStacks = { display: string; body: string };

type TokenSet = Record<string, string>;

const FONT_TOKENS = new Set(["--font-family-display", "--font-family-body"]);
const NAME = /^--[a-z0-9-]+$/i;
const UNSAFE_VALUE = /[;{}<>]|\/\*/;

export const OVERRIDE_VARIABLES = {
  headerBackground: "--override-header-bg",
  footerBackground: "--override-footer-bg",
  linkText: "--override-link-text",
  cardBorder: "--override-card-border",
} as const satisfies Record<keyof SettingsTheme["overrides"], string>;

const isSafe = (name: string, value: string) => NAME.test(name) && !UNSAFE_VALUE.test(value) && value.trim() !== "";

/** Declarations in `set` that are valid and differ from `base`. */
function changed(set: TokenSet, base: TokenSet): string[] {
  return Object.entries(set)
    .filter(([name, value]) => !FONT_TOKENS.has(name) && base[name] !== value && isSafe(name, value))
    .map(([name, value]) => `${name}:${value}`);
}

const rule = (selector: string, declarations: string[]) =>
  declarations.length ? `${selector}{${declarations.join(";")}}` : "";

export function buildThemeCss(theme: SettingsTheme | null, fonts: FontStacks): string {
  const root = [`--font-family-display:${fonts.display}`, `--font-family-body:${fonts.body}`];
  let dark: string[] = [];
  let custom = "";

  if (theme) {
    root.push(...changed(theme.tokens.light, defaults.light), ...changed(theme.tokens.scale, defaults.scale));
    // Dark compares with the dark defaults, falling back to light for keys the defaults do not override.
    dark = changed(theme.tokens.dark, { ...defaults.light, ...defaults.dark });
    for (const [key, variable] of Object.entries(OVERRIDE_VARIABLES)) {
      const value = theme.overrides[key as keyof typeof OVERRIDE_VARIABLES];
      if (value && isSafe(variable, value)) root.push(`${variable}:${value}`);
    }
    if (theme.customCss?.trim()) custom = theme.customCss.replace(/<\/(style)/gi, "<\\/$1");
  }

  return [rule(":root", root), rule('[data-theme="dark"]', dark), custom].filter(Boolean).join("\n");
}
