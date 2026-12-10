/**
 * Open Graph cards per template (W5 decision 5). A card is a route handler at /og/<template>/<...key>
 * (app/og/[template]/[[...key]]/route.tsx), so metadata can leave it out when the page has its own
 * social image or Settings.seo.openGraph is off: Next's opengraph-image files cannot be switched off.
 */
import type { OgCard } from "@/lib/metadata";

export type OgTemplate = "home" | "service" | "sub-service" | "case-study" | "insight";
export type { OgCard };

export function ogCard(template: OgTemplate, key: string[], alt: string): OgCard {
  return { url: ["/og", template, ...key].join("/"), width: 1200, height: 630, alt };
}
