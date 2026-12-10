/**
 * Page <title>, description and robots from a page's Seo and Settings.seo (W3: generateMetadata on every
 * route). The title is seo.metaTitle through Settings.seo.titlePattern ("{page} | Gigastack Technology");
 * a page without one gets Settings.seo.defaultTitle (contract-gaps decision 3), and the description falls
 * back the same way. Canonical, Open Graph and JSON-LD come in W5.
 */
import type { Metadata } from "next";
import type { Settings } from "@gigastack/api-client";

export type Seo = {
  metaTitle: string | null;
  metaDescription: string | null;
  noindex: boolean;
};

export function pageTitle(seo: Pick<Seo, "metaTitle">, settings: Pick<Settings, "seo">): string {
  return seo.metaTitle ? settings.seo.titlePattern.replaceAll("{page}", seo.metaTitle) : settings.seo.defaultTitle;
}

export function pageMetadata(seo: Seo, settings: Pick<Settings, "seo">): Metadata {
  const index = settings.seo.indexing && !seo.noindex;
  return {
    title: { absolute: pageTitle(seo, settings) },
    description: seo.metaDescription ?? settings.seo.defaultDescription,
    ...(index ? {} : { robots: { index: false, follow: true } }),
  };
}
