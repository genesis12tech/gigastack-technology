import type { MetadataRoute } from "next";
import { getSettings, getSitemap } from "@/lib/api";
import { indexable, siteUrl } from "@/lib/site";

/**
 * /sitemap.xml from GET /sitemap (FR-W12): every published route the CMS marks indexable. Empty when
 * Settings.seo.sitemap is off or the site may not be indexed (lib/site.ts).
 */
export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const settings = await getSettings();
  if (!settings.seo.sitemap || !indexable(settings)) return [];
  const site = siteUrl();
  const entries = await getSitemap();
  return entries.filter((e) => e.indexable).map((e) => ({ url: new URL(e.path, site).href, lastModified: e.lastModified }));
}
