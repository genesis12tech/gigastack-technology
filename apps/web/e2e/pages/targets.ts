import { readdirSync } from "node:fs";
import path from "node:path";
import type { Page } from "@playwright/test";

/**
 * The W3 pages and the reference/website file each one ports: home, about, the services hub, the 5
 * pillar pages, the 27 sub-service pages and the two legal pages (37). The pillar and sub-service list
 * comes from the contract fixtures, which are the mock's content.
 */
export const REFERENCE_DIR = path.join(import.meta.dirname, "..", "..", "..", "..", "reference", "website");
const FIXTURES = path.join(import.meta.dirname, "..", "..", "..", "..", "packages", "contracts", "fixtures");

export const VIEWPORT_HEIGHT = 900;
export const SCHEMES = ["light", "dark"] as const;
export const WIDTHS = [1440, 768, 390] as const;

export type Target = { route: string; reference: string; name: string };

const slugs = (dir: string) =>
  readdirSync(path.join(FIXTURES, dir))
    .filter((f) => f.endsWith(".json") && f !== "404.json")
    .map((f) => f.replace(/\.json$/, ""))
    .sort();

/** Sub-service slug → pillar, from the fixtures. */
async function subServicePillars(): Promise<Record<string, string>> {
  const pillars: Record<string, string> = {};
  for (const slug of slugs("getSubService")) {
    const { default: fixture } = await import(path.join(FIXTURES, "getSubService", `${slug}.json`), { with: { type: "json" } });
    pillars[slug] = (fixture as { pillar: string }).pillar;
  }
  return pillars;
}

const ref = (name: string) => `gigastack-technology-${name}.html`;

export const TARGETS: Target[] = [
  { route: "/", reference: ref("home"), name: "home" },
  { route: "/about", reference: ref("about"), name: "about" },
  { route: "/services", reference: ref("services"), name: "services" },
  ...slugs("getService").map((pillar) => ({ route: `/services/${pillar}`, reference: ref(`service-${pillar}`), name: pillar })),
  ...Object.entries(await subServicePillars()).map(([slug, pillar]) => ({
    route: `/services/${pillar}/${slug}`,
    reference: ref(`service-${slug}`),
    name: slug,
  })),
  { route: "/privacy-policy", reference: ref("privacy-policy"), name: "privacy-policy" },
  { route: "/terms", reference: ref("terms"), name: "terms" },
];

export const shotName = (t: Target, width: number, scheme: string) => `page-${t.name}-${width}-${scheme}.png`;

/**
 * Ready for a full-page shot: no dev indicator or reference demo pill, fonts loaded, every image loaded
 * (lazy ones too, as the shot covers the whole page), and motion finished.
 */
export async function settlePage(page: Page): Promise<void> {
  await page.addStyleTag({ content: "nextjs-portal,.gigastack-technology-demo-pill{display:none!important}" });
  await page.evaluate(async () => {
    for (const img of Array.from(document.images)) img.loading = "eager";
    await Promise.all(
      Array.from(document.images).map((img) => {
        if (img.complete) return null;
        return new Promise((resolve) => {
          img.addEventListener("load", resolve, { once: true });
          img.addEventListener("error", resolve, { once: true });
        });
      }),
    );
    // Loaded is not painted: decode every image so a screenshot never catches one half-drawn.
    await Promise.all(Array.from(document.images).map((img) => img.decode().catch(() => null)));
    await document.fonts.ready;
  });
}
