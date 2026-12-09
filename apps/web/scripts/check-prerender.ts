/**
 * W3 and W4 gate: after `next build` against the mock (CMS_API_URL=http://localhost:4010, CMS_API_MOCK=1),
 * every page is prerendered: home, about, the services hub, 5 pillars, 27 sub-services and the 2 legal
 * pages (W3, 37); the case-study and insight lists, their 3 + 3 pages, contact and thank-you (W4, 10).
 * The slugs come from the contract fixtures, the mock's content.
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
  "/case-studies",
  ...fixtures("getCaseStudy").map(({ slug }) => `/case-studies/${slug}`),
  "/insights",
  ...fixtures("getInsight").map(({ slug }) => `/insights/${slug}`),
  "/contact",
  "/contact/thank-you",
];

const { routes } = JSON.parse(readFileSync(MANIFEST, "utf8")) as { routes: Record<string, unknown> };
const missing = expected.filter((route) => !(route in routes));

if (expected.length !== 47 || missing.length) {
  console.error(`Expected 47 pages, the fixtures give ${expected.length}; not prerendered: ${missing.join(", ") || "none"}`);
  process.exit(1);
}
console.log(`All ${expected.length} pages are prerendered.`);
