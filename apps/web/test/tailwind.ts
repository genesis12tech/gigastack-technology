import { readFileSync } from "node:fs";
import { createRequire } from "node:module";
import path from "node:path";
import { compile } from "tailwindcss";

const require = createRequire(import.meta.url);
const twDir = path.dirname(require.resolve("tailwindcss/package.json"));
const appDir = path.join(import.meta.dirname, "..", "app");

/** Compiles app/globals.css as the build does; build(candidates) returns the CSS for those classes. */
export async function compileGlobals(): Promise<(candidates: string[]) => string> {
  const compiler = await compile(readFileSync(path.join(appDir, "globals.css"), "utf8"), {
    base: appDir,
    loadStylesheet: async (id, base) => {
      const file = id.startsWith("tailwindcss/") ? path.join(twDir, id.slice("tailwindcss/".length)) : path.resolve(base, id);
      return { path: file, base: path.dirname(file), content: readFileSync(file, "utf8") };
    },
  });
  return (candidates) => compiler.build(candidates);
}
