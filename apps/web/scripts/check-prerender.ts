/**
 * W3 gate: after `next build` against the mock (CMS_API_URL=http://localhost:4010, CMS_API_MOCK=1), every
 * W3 page is prerendered: home, about, the services hub, 5 pillars, 27 sub-services and the 2 legal pages.
 * The pillar and sub-service list comes from the contract fixtures, the mock's content.
 * Usage: node scripts/check-prerender.ts (after the build).
 */
import { readdirSync, readFileSync } from "node:fs";
import path from "node:path";

const FIXTURES = path.join(import.meta.dirname, "..", "..", "..", "packages", "contracts", "fixtures");
const MANIFEST = path.join(import.meta.dirname, "..", ".next", "prerender-manifest.json");

const fixtures = (dir: string) =>
  readdirSync(path.join(FIXTURES, dir))
    .filter((f) => f.endsWith(".json") && f !== "404.json")
    .map((f) => ({ slug: f.replace(/\.json$/, ""), data: JSON.parse(readFileSync(path.join(FIXTURES, dir, f), "utf8")) }));

const expected = [
  "/",
  "/about",
  "/services",
  ...fixtures("getService").map(({ slug }) => `/services/${slug}`),
  ...fixtures("getSubService").map(({ slug, data }) => `/services/${(data as { pillar: string }).pillar}/${slug}`),
  "/privacy-policy",
  "/terms",
];

const { routes } = JSON.parse(readFileSync(MANIFEST, "utf8")) as { routes: Record<string, unknown> };
const missing = expected.filter((route) => !(route in routes));

if (expected.length !== 37 || missing.length) {
  console.error(`Expected 37 W3 pages, the fixtures give ${expected.length}; not prerendered: ${missing.join(", ") || "none"}`);
  process.exit(1);
}
console.log(`All ${expected.length} W3 pages are prerendered.`);
