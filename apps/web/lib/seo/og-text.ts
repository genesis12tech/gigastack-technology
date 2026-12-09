/** The text on an Open Graph card (lib/seo/og.ts): read from the API, so kept apart from the pure URL builder. */
import { getCaseStudy, getInsight, getPage, getService, getSubService } from "@/lib/api";
import type { OgTemplate } from "./og";

/** The card's text: the page's h1 and the template's label for the eyebrow. */
export type OgCardText = { title: string; label: string | null };

const LABELS: Record<OgTemplate, string | null> = {
  home: null,
  service: "Services",
  "sub-service": "Services",
  "case-study": "Case study",
  insight: "Insights",
};

/** The card text for a published item, or null when the template, key or item is unknown. */
export async function ogCardFor(template: OgTemplate, key: string[]): Promise<OgCardText | null> {
  const card = (title: string | undefined) => (title ? { title, label: LABELS[template] } : null);
  const [first, second] = key;
  switch (template) {
    case "home": {
      if (key.length !== 0) return null;
      const page = await getPage("home");
      return page.key === "home" ? card(page.hero.headline) : null;
    }
    case "service":
      return key.length === 1 && first ? card((await getService(first))?.headline) : null;
    case "sub-service": {
      if (key.length !== 2 || !first || !second) return null;
      const page = await getSubService(first, second);
      return page && page.pillar === first ? card(page.hero.headline) : null;
    }
    case "case-study":
      return key.length === 1 && first ? card((await getCaseStudy(first))?.title) : null;
    case "insight":
      return key.length === 1 && first ? card((await getInsight(first))?.title) : null;
    default:
      return null;
  }
}
