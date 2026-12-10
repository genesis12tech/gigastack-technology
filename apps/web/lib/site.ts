/**
 * Where the site lives and whether search engines may index it (W5, decision 2). SITE_URL feeds
 * metadataBase, canonicals and the sitemap. Only SITE_ENV=production can be indexed: anything else,
 * unset included, is staging, which "is always hidden" (CMS Settings, SEO tab).
 */
import type { Settings } from "@gigastack/api-client";
import type { Seo } from "./metadata";

const PRODUCTION_URL = "https://gigastacktechnology.in";

export function siteUrl(): URL {
  return new URL(process.env.SITE_URL || PRODUCTION_URL);
}

export function isProduction(): boolean {
  return process.env.SITE_ENV === "production";
}

/** Whether a page (or, without one, the site) may be indexed. */
export function indexable(settings: Pick<Settings, "seo">, seo?: Pick<Seo, "noindex">): boolean {
  return isProduction() && settings.seo.indexing && !seo?.noindex;
}
