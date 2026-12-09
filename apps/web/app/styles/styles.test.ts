import { readFileSync } from "node:fs";
import { createRequire } from "node:module";
import path from "node:path";
import { fileURLToPath } from "node:url";
import { beforeAll, describe, expect, it } from "vitest";
import { renderTokensCss, type Tokens } from "../../scripts/generate-tokens-css";
import { compileGlobals } from "../../test/tailwind";

const here = path.dirname(fileURLToPath(import.meta.url));
const require = createRequire(import.meta.url);
const tokens: Tokens = require("@gigastack/tokens/tokens.json");
const read = (file: string) => readFileSync(path.join(here, file), "utf8");

/** Solid colour tokens: every light --color-* whose value is not a gradient. */
const solidColours = Object.entries(tokens.light)
  .filter(([name, value]) => name.startsWith("--color-") && !value.includes("gradient("))
  .map(([name]) => name);

function block(css: string, selector: string): string {
  const start = css.indexOf(`${selector} {`);
  expect(start, `${selector} block`).toBeGreaterThanOrEqual(0);
  return css.slice(start, css.indexOf("}", start));
}

describe("tokens.css", () => {
  const css = read("tokens.css");

  it("is exactly what the generator writes from packages/tokens", () => {
    expect(css).toBe(renderTokensCss(tokens));
  });

  it("holds every light and scale token in :root", () => {
    const root = block(css, ":root");
    for (const [name, value] of Object.entries({ ...tokens.light, ...tokens.scale })) {
      expect(root).toContain(`${name}: ${value};`);
    }
  });

  it("holds exactly the dark overrides under [data-theme=\"dark\"]", () => {
    const dark = block(css, '[data-theme="dark"]');
    const names = [...dark.matchAll(/(--[\w-]+):/g)].map((m) => m[1]);
    expect(names.sort()).toEqual(Object.keys(tokens.dark).sort());
    for (const [name, value] of Object.entries(tokens.dark)) {
      expect(dark).toContain(`${name}: ${value};`);
    }
  });
});

describe("theme.css (Tailwind v4 mapping)", () => {
  let build: (candidates: string[]) => string;

  beforeAll(async () => {
    build = await compileGlobals();
  });

  const rule = (css: string, selector: string) => {
    const start = css.indexOf(`${selector} {`);
    expect(start, `rule ${selector}`).toBeGreaterThanOrEqual(0);
    return css.slice(start, css.indexOf("\n  }", start));
  };

  it("maps every solid colour token to a colour utility that reads the token", () => {
    const candidates = solidColours.map((name) => `bg-${name.slice("--color-".length)}`);
    const css = build(candidates);
    for (const name of solidColours) {
      expect(rule(css, `.bg-${name.slice("--color-".length)}`)).toContain(`background-color: var(${name})`);
    }
  });

  it("does not turn gradients into colours", () => {
    const css = build(["bg-gradient-brand", "bg-gradient-text", "bg-placeholder-bg"]);
    expect(css).not.toContain("background-color: var(--color-gradient");
    expect(css).not.toContain("background-color: var(--color-placeholder-bg)");
  });

  it("offers the reference gradient helpers", () => {
    const css = build(["bg-gradient-brand", "bg-gradient-wash", "bg-placeholder", "gradient-text"]);
    expect(rule(css, ".bg-gradient-brand")).toContain("background: var(--color-gradient-brand)");
    expect(rule(css, ".bg-gradient-wash")).toContain("background: var(--color-gradient-wash)");
    expect(rule(css, ".bg-placeholder")).toContain("background: var(--color-placeholder-bg)");
    const text = rule(css, ".gradient-text");
    expect(text).toContain("background: var(--color-gradient-text)");
    expect(text).toContain("background-clip: text");
    expect(text).toContain("color: transparent");
  });

  it("loads none of Tailwind's default theme", () => {
    const defaults = [
      "bg-red-500", "text-zinc-900", "text-xl", "rounded-2xl", "shadow-md", "font-sans", "font-mono",
      "p-7", "max-w-7xl", "blur-md", "ease-in", "drop-shadow-md", "inset-shadow-sm", "text-shadow-md",
      "animate-bounce", "aspect-video", "perspective-near", "tracking-wide", "leading-loose",
    ];
    const css = build(defaults);
    for (const name of defaults) expect(css, name).not.toContain(`.${name} {`);
    expect(build([])).toBe(css);
    expect(css).not.toMatch(/--color-(red|zinc|slate)-/);
  });

  it("replaces Preflight with the reference base rules", () => {
    const css = build([]);
    expect(css).not.toContain("-webkit-text-size-adjust");
    expect(css).not.toContain("::file-selector-button");
    expect(css).toMatch(/@layer base \{[\s\S]*\* \{\s*box-sizing: border-box;/);
    expect(css).toMatch(/h1, h2, h3, h4, p \{\s*margin: 0;/);
    expect(css).toMatch(/\ba \{\s*color: inherit;\s*text-decoration: none;/);
    expect(css).toContain("scroll-padding-top: calc(var(--header-height) + var(--space-4))");
    expect(css).toMatch(/@media \(prefers-reduced-motion:reduce\) \{\s*html \{\s*scroll-behavior: auto;/);
  });

  it("takes transition and spin defaults from the spec tokens", () => {
    const css = build(["transition", "transition-colors", "animate-spin"]);
    expect(rule(css, ".transition-colors")).toContain("var(--duration-fast)");
    expect(rule(css, ".transition")).toContain("var(--duration-fast)");
    expect(rule(css, ".animate-spin")).toContain("animation: spin var(--duration-spin) linear infinite");
    expect(css).toMatch(/@keyframes spin \{\s*to \{\s*transform: rotate\(360deg\);/);
  });

  it("maps spacing to the --space tokens", () => {
    const css = build(["p-4", "gap-28", "mt-1"]);
    expect(rule(css, ".p-4")).toContain("padding: var(--space-4)");
    expect(rule(css, ".gap-28")).toContain("gap: var(--space-28)");
    expect(rule(css, ".mt-1")).toContain("margin-top: var(--space-1)");
  });

  it("keeps zero, fractions, full sizes and colour opacity working", () => {
    const css = build(["p-0", "inset-0", "gap-0", "top-1/2", "w-full", "bg-primary/50"]);
    expect(rule(css, ".p-0")).toContain("padding: 0px");
    expect(rule(css, ".inset-0")).toContain("inset: 0px");
    expect(rule(css, ".gap-0")).toContain("gap: 0px");
    expect(rule(css, ".top-1\\/2")).toContain("calc(1 / 2 * 100%)");
    expect(rule(css, ".w-full")).toContain("width: 100%");
    expect(rule(css, ".bg-primary\\/50")).toContain("color-mix(in oklab, var(--color-primary) 50%, transparent)");
  });

  it("maps radius, shadows and the focus ring", () => {
    const css = build(["rounded-sm", "rounded-lg", "rounded-pill", "shadow-card", "shadow-raised", "shadow-frame", "shadow-focus"]);
    expect(rule(css, ".rounded-sm")).toContain("border-radius: var(--radius-sm)");
    expect(rule(css, ".rounded-lg")).toContain("border-radius: var(--radius-lg)");
    expect(rule(css, ".rounded-pill")).toContain("border-radius: var(--radius-pill)");
    for (const s of ["card", "raised", "frame"]) expect(rule(css, `.shadow-${s}`)).toContain(`var(--shadow-${s})`);
    expect(rule(css, ".shadow-focus")).toContain("var(--focus-ring)");
  });

  it("maps the type scale with line heights and mobile sizes", () => {
    const css = build(["text-display", "text-h1", "text-h2-mobile", "text-body", "text-small", "text-caption", "text-stat"]);
    const display = rule(css, ".text-display");
    expect(display).toContain("font-size: var(--font-size-display)");
    expect(display).toContain("var(--line-height-display)");
    expect(rule(css, ".text-h1")).toContain("var(--line-height-h1)");
    expect(rule(css, ".text-h2-mobile")).toContain("font-size: var(--font-size-h2-mobile)");
    expect(rule(css, ".text-body")).toContain("var(--line-height-body)");
    expect(rule(css, ".text-small")).toContain("var(--line-height-small)");
    expect(rule(css, ".text-caption")).toContain("font-size: var(--font-size-caption)");
    expect(rule(css, ".text-stat")).toContain("font-size: var(--font-size-stat)");
  });

  it("uses the reference breakpoints, so max-md: switches below 768px", () => {
    const css = build(["max-md:text-h1-mobile", "lg:p-4"]);
    expect(css).toMatch(/@media \(width < 768px\)/);
    expect(css).toMatch(/@media \(width >= 900px\)/);
  });

  it("ports the reference .display and .h1-.h4 as type-* utilities with the mobile switch", () => {
    const css = build(["type-display", "type-h1", "type-h2", "type-h3", "type-h4"]);
    const weights = { display: "bold", h1: "bold", h2: "bold", h3: "semibold", h4: "semibold" };
    for (const [name, weight] of Object.entries(weights)) {
      const r = rule(css, `.type-${name}`);
      expect(r).toContain("font-family: var(--font-family-display)");
      expect(r).toContain(`font-weight: var(--font-weight-${weight})`);
      expect(r).toContain(`font-size: var(--font-size-${name})`);
      expect(r).toContain(`line-height: var(--line-height-${name})`);
      expect(r).toContain("@media (max-width:767.98px)");
      expect(r).toContain(`font-size: var(--font-size-${name}-mobile)`);
    }
    expect(rule(css, ".type-display")).toContain("line-height: var(--line-height-display-mobile)");
  });

  it("ports the reference .container as site-container (1200 + gutters)", () => {
    const r = rule(build(["site-container"]), ".site-container");
    expect(r).toContain("max-width: calc(var(--container-max) + 2*var(--gutter-desktop))");
    expect(r).toContain("margin: 0 auto");
    expect(r).toContain("padding: 0 var(--gutter-desktop)");
    // Reference order: desktop gutters, 32px up to 1199.98px, mobile gutters up to 767.98px.
    const tablet = r.indexOf("@media (max-width:1199.98px)");
    const mobile = r.indexOf("@media (max-width:767.98px)");
    expect(tablet).toBeGreaterThan(0);
    expect(mobile).toBeGreaterThan(tablet);
    expect(r.slice(tablet, mobile)).toMatch(/padding-left: var\(--space-8\);\s*padding-right: var\(--space-8\)/);
    expect(r.slice(mobile)).toMatch(/padding-left: var\(--gutter-mobile\);\s*padding-right: var\(--gutter-mobile\)/);
    expect(rule(build(["max-w-content"]), ".max-w-content")).toContain("max-width: var(--container-max)");
  });

  it("maps fonts, weights and eyebrow tracking", () => {
    const css = build(["font-display", "font-body", "font-semibold", "tracking-eyebrow"]);
    expect(rule(css, ".font-display")).toContain("font-family: var(--font-family-display)");
    expect(rule(css, ".font-body")).toContain("font-family: var(--font-family-body)");
    expect(rule(css, ".font-semibold")).toContain("var(--font-weight-semibold)");
    expect(rule(css, ".tracking-eyebrow")).toContain("var(--letter-spacing-eyebrow)");
  });

  it("never emits a theme variable that refers to itself", () => {
    const css = build(["bg-primary", "shadow-card", "rounded-lg", "font-bold"]);
    for (const m of css.matchAll(/(--[\w-]+):\s*var\((--[\w-]+)\)/g)) {
      expect(m[1], `${m[1]} refers to itself`).not.toBe(m[2]);
    }
  });
});
