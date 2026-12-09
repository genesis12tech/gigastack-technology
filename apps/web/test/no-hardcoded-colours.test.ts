import { readdirSync, readFileSync } from "node:fs";
import path from "node:path";
import { describe, expect, it } from "vitest";

// W1 gate: no hard-coded colours. Colours live in packages/tokens (app/styles/tokens.css is generated
// from it); everything else reads them through CSS variables and the Tailwind theme.
const root = path.join(import.meta.dirname, "..");
const DIRS = ["app", "components", "lib"];
const ALLOWED = new Set([path.join("app", "styles", "tokens.css")]);
const COLOUR = /#[0-9a-f]{3,8}\b|\b(?:rgba?|hsla?|oklch|oklab|lab|lch|hwb)\(/gi;

function sources(dir: string): string[] {
  return readdirSync(path.join(root, dir), { withFileTypes: true }).flatMap((entry) => {
    const rel = path.join(dir, entry.name);
    if (entry.isDirectory()) return sources(rel);
    return /\.(tsx?|css)$/.test(entry.name) && !/\.test\.tsx?$/.test(entry.name) ? [rel] : [];
  });
}

describe("colours", () => {
  it("are only written in app/styles/tokens.css", () => {
    const offenders = DIRS.flatMap(sources)
      .filter((file) => !ALLOWED.has(file))
      .flatMap((file) =>
        readFileSync(path.join(root, file), "utf8")
          .split("\n")
          .flatMap((line, i) => [...line.matchAll(COLOUR)].map((m) => `${file}:${i + 1} ${m[0]}`)),
      );
    expect(offenders).toEqual([]);
  });
});
