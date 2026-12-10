/**
 * Page metadata from a page's Seo and Settings.seo (FR-W12, NFR-09).
 * - Title: seo.metaTitle through Settings.seo.titlePattern ("{page} | Gigastack Technology"); a page
 *   without one gets Settings.seo.defaultTitle (contract-gaps decision 3). The description falls back
 *   the same way.
 * - Canonical: seo.canonicalUrl, else the page's own path (absolute through metadataBase).
 * - Open Graph and Twitter, unless Settings.seo.openGraph is off. The image is the page's own
 *   seo.socialImage, else its template card (/og/..., W5 Task 3), else Settings.seo.socialImage.
 * - robots noindex unless the site and page are indexable (lib/site.ts).
 */
import type { Metadata } from "next";
import type { Media, Settings } from "@gigastack/api-client";
import { indexable, siteUrl } from "./site";

export type Seo = {
  metaTitle: string | null;
  metaDescription: string | null;
  canonicalUrl: string | null;
  socialImage: Media | null;
  noindex: boolean;
};

/** A generated Open Graph card (lib/seo/og.ts). */
export type OgCard = { url: string; width: 1200; height: 630; alt: string };

export type PageInfo = {
  path: string;
  og?: OgCard | null;
  type?: "website" | "article";
  publishedTime?: string;
};

type MetaSettings = Pick<Settings, "seo" | "brand">;

export function pageTitle(seo: Pick<Seo, "metaTitle">, settings: Pick<Settings, "seo">): string {
  return seo.metaTitle ? settings.seo.titlePattern.replaceAll("{page}", seo.metaTitle) : settings.seo.defaultTitle;
}

const fromMedia = (m: Media) => ({ url: m.url, width: m.width, height: m.height, alt: m.alt });

function socialImage(seo: Seo, settings: MetaSettings, og: OgCard | null | undefined) {
  if (seo.socialImage) return fromMedia(seo.socialImage);
  if (og) return og;
  return settings.seo.socialImage ? fromMedia(settings.seo.socialImage) : null;
}

export function pageMetadata(seo: Seo, settings: MetaSettings, page: PageInfo): Metadata {
  const title = pageTitle(seo, settings);
  const description = seo.metaDescription ?? settings.seo.defaultDescription;
  const image = socialImage(seo, settings, page.og);
  const images = image ? { images: [image] } : {};
  const social: Metadata = settings.seo.openGraph
    ? {
        openGraph: {
          type: page.type ?? "website",
          url: page.path,
          title,
          description,
          siteName: settings.brand.name,
          ...(page.publishedTime ? { publishedTime: page.publishedTime } : {}),
          ...images,
        },
        twitter: { card: settings.seo.twitterCard, title, description, ...images },
      }
    : {};
  return {
    title: { absolute: title },
    description,
    alternates: { canonical: seo.canonicalUrl ?? page.path },
    ...social,
    ...(indexable(settings, seo) ? {} : { robots: { index: false, follow: true } }),
  };
}

/** The root layout's defaults: every route's metadata builds on these. */
export function rootMetadata(settings: Pick<Settings, "seo" | "brand" | "integrations">): Metadata {
  const { google, bing } = settings.integrations.verification;
  const verification =
    google || bing ? { ...(google ? { google } : {}), ...(bing ? { other: { "msvalidate.01": bing } } : {}) } : undefined;
  return {
    metadataBase: siteUrl(),
    title: { default: settings.seo.defaultTitle, template: "%s" },
    description: settings.seo.defaultDescription,
    applicationName: settings.brand.name,
    ...(verification ? { verification } : {}),
  };
}
