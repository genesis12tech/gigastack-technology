import type { MetadataRoute } from "next";
import { getSettings } from "@/lib/api";
import { indexable, siteUrl } from "@/lib/site";

/**
 * /robots.txt (FR-W12). When the site may not be indexed (Settings.seo.indexing off, or not
 * production) every crawler is turned away; otherwise only the webhook, draft and card routes are off
 * limits, and the sitemap is named when Settings.seo.sitemap is on.
 */
export default async function robots(): Promise<MetadataRoute.Robots> {
  const settings = await getSettings();
  if (!indexable(settings)) return { rules: [{ userAgent: "*", disallow: "/" }] };
  return {
    rules: [{ userAgent: "*", allow: "/", disallow: ["/api/", "/og/"] }],
    ...(settings.seo.sitemap ? { sitemap: new URL("/sitemap.xml", siteUrl()).href } : {}),
  };
}
