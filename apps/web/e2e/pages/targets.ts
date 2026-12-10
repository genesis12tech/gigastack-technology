import { readdirSync } from "node:fs";
import path from "node:path";
import type { Page } from "@playwright/test";

/**
 * The W3 pages and the reference/website file each one ports: home, about, the services hub, the 5
 * pillar pages, the 27 sub-service pages and the two legal pages (37); W4 adds the case-study and insight
 * lists and pages, contact and the thank-you page (10). The slugs come from the contract fixtures, which
 * are the mock's content.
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
  { route: "/case-studies", reference: ref("case-studies"), name: "case-studies" },
  ...slugs("getCaseStudy").map((slug) => ({ route: `/case-studies/${slug}`, reference: ref(`case-study-${slug}`), name: `case-study-${slug}` })),
  { route: "/insights", reference: ref("insights"), name: "insights" },
  ...slugs("getInsight").map((slug) => ({ route: `/insights/${slug}`, reference: ref(`insight-${slug}`), name: `insight-${slug}` })),
  { route: "/contact", reference: ref("contact"), name: "contact" },
  { route: "/contact/thank-you", reference: ref("thank-you"), name: "thank-you" },
];

/** What neither side controls: the spam check is Turnstile in the app and a demo box in the reference. */
export const MASK = ["#captcha"];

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
