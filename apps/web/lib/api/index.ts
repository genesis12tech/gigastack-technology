import "server-only";
import {
  zGetCaseStudyResponse, zGetInsightResponse, zGetLegalPageResponse, zGetNavigationResponse, zGetPageResponse,
  zGetServiceResponse, zGetSettingsResponse, zGetSitemapResponse, zGetSubServiceResponse, zListCaseStudiesResponse,
  zListInsightsResponse, zListRedirectsResponse, zListServicesResponse,
  type GetPageData, type GetServiceData,
} from "@gigastack/api-client";
import { cacheLife, cacheTag } from "next/cache";
import { cmsReadClient, mockExample } from "./client";
import { parse, parseOrNull } from "./read";
import { tagsFor } from "./tags";

/**
 * The website's reads from the CMS API (docs/prd.md, Endpoints). Each is cached with its tags and no
 * time limit until the CMS revalidates them, and parsed with the contract's Zod schema.
 * Server only: the read token never reaches the browser (NFR-06).
 */

type PageKey = GetPageData["path"]["key"];
type Pillar = GetServiceData["path"]["pillar"];

function cache(tags: readonly string[]) {
  cacheTag(...tags);
  cacheLife("max");
}

const sdk = () => cmsReadClient().sdk;

export async function getSettings() {
  "use cache";
  cache(tagsFor.getSettings());
  return parse("settings", await sdk().getSettings(), zGetSettingsResponse);
}

export async function getNavigation() {
  "use cache";
  cache(tagsFor.getNavigation());
  return parse("navigation", await sdk().getNavigation(), zGetNavigationResponse);
}

export async function getPage(key: PageKey) {
  "use cache";
  cache(tagsFor.getPage(key));
  return parse(`pages/${key}`, await sdk().getPage({ path: { key }, ...mockExample(key) }), zGetPageResponse);
}

/** null while the legal page is a draft or unknown. */
export async function getLegalPage(slug: string) {
  "use cache";
  cache(tagsFor.getLegalPage(slug));
  return parseOrNull(`legal/${slug}`, await sdk().getLegalPage({ path: { slug }, ...mockExample(slug) }), zGetLegalPageResponse);
}

export async function listServices() {
  "use cache";
  cache(tagsFor.listServices());
  return parse("services", await sdk().listServices(), zListServicesResponse);
}

/** null while the pillar service is unpublished or unknown. */
export async function getService(pillar: Pillar) {
  "use cache";
  cache(tagsFor.getService(pillar));
  return parseOrNull(`services/${pillar}`, await sdk().getService({ path: { pillar }, ...mockExample(pillar) }), zGetServiceResponse);
}

/** null while the sub-service is a draft or unknown. Tagged by slug, as the contract defines. */
export async function getSubService(pillar: Pillar, slug: string) {
  "use cache";
  cache(tagsFor.getSubService(slug));
  return parseOrNull(
    `services/${pillar}/${slug}`,
    await sdk().getSubService({ path: { pillar, slug }, ...mockExample(slug) }),
    zGetSubServiceResponse,
  );
}

export async function listCaseStudies() {
  "use cache";
  cache(tagsFor.listCaseStudies());
  return parse("case-studies", await sdk().listCaseStudies(), zListCaseStudiesResponse);
}

/** null while the case study is a draft or unknown. */
export async function getCaseStudy(slug: string) {
  "use cache";
  cache(tagsFor.getCaseStudy(slug));
  return parseOrNull(`case-studies/${slug}`, await sdk().getCaseStudy({ path: { slug }, ...mockExample(slug) }), zGetCaseStudyResponse);
}

export async function listInsights() {
  "use cache";
  cache(tagsFor.listInsights());
  return parse("insights", await sdk().listInsights(), zListInsightsResponse);
}

/** null while the insight is a draft or unknown. */
export async function getInsight(slug: string) {
  "use cache";
  cache(tagsFor.getInsight(slug));
  return parseOrNull(`insights/${slug}`, await sdk().getInsight({ path: { slug }, ...mockExample(slug) }), zGetInsightResponse);
}

export async function listRedirects() {
  "use cache";
  cache(tagsFor.listRedirects());
  return parse("redirects", await sdk().listRedirects(), zListRedirectsResponse);
}

export async function getSitemap() {
  "use cache";
  cache(tagsFor.getSitemap());
  return parse("sitemap", await sdk().getSitemap(), zGetSitemapResponse);
}
