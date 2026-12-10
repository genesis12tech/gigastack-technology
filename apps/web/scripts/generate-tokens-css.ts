/**
 * Writes app/styles/tokens.css from packages/tokens/tokens.json.
 * Never edit tokens.css by hand: change packages/tokens and run `pnpm --filter @gigastack/web tokens:css`.
 * The variables stay unlayered so they win over Tailwind's layers, and the root layout
 * can override them at runtime with Settings.theme.
 */
import { readFileSync, writeFileSync } from "node:fs";
import { createRequire } from "node:module";
import path from "node:path";
import { fileURLToPath } from "node:url";

export type TokenSet = Record<string, string>;
export type Tokens = { light: TokenSet; dark: TokenSet; scale: TokenSet };

const declarations = (set: TokenSet) =>
  Object.entries(set)
    .map(([name, value]) => `  ${name}: ${value};`)
    .join("\n");

export function renderTokensCss(tokens: Tokens): string {
  return [
    "/* Generated from packages/tokens/tokens.json by scripts/generate-tokens-css.ts. Do not edit. */",
    "",
    ":root {",
    declarations(tokens.light),
    declarations(tokens.scale),
    "}",
    "",
    '[data-theme="dark"] {',
    declarations(tokens.dark),
    "}",
    "",
  ].join("\n");
}

const isMain = process.argv[1] && path.resolve(process.argv[1]) === fileURLToPath(import.meta.url);

if (isMain) {
  const require = createRequire(import.meta.url);
  const tokens = JSON.parse(readFileSync(require.resolve("@gigastack/tokens/tokens.json"), "utf8")) as Tokens;
  const out = path.join(path.dirname(fileURLToPath(import.meta.url)), "..", "app", "styles", "tokens.css");
  writeFileSync(out, renderTokensCss(tokens));
  console.log(`wrote ${path.relative(process.cwd(), out)}`);
}
