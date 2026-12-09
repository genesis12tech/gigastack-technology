import type { Metadata } from "next";
import { CaseStudiesHubPage } from "@/components/sections/case-studies";
import { CtaBand } from "@/components/shell/cta-band";
import { getSettings, listCaseStudies } from "@/lib/api";
import { pageMetadata } from "@/lib/metadata";
import { ctaBand } from "@/lib/shell";
import { JsonLd } from "@/components/seo/json-ld";
import { breadcrumbNode } from "@/lib/seo/json-ld";
import { siteUrl } from "@/lib/site";

export async function generateMetadata(): Promise<Metadata> {
  const [list, settings] = await Promise.all([listCaseStudies(), getSettings()]);
  return pageMetadata(list.hub.seo, settings, { path: "/case-studies" });
}

/** reference/website case-studies (GET /case-studies: the published list and the page's own copy). */
export default async function CaseStudiesRoute() {
  const [list, settings] = await Promise.all([listCaseStudies(), getSettings()]);
  const { hub } = list;
  const band = ctaBand(settings.footer.cta, { path: "/case-studies", showCtaBand: hub.showCtaBand, ctaBand: hub.ctaBand });
  return (
    <>
      <CaseStudiesHubPage list={list} />
      {band && <CtaBand copy={band} id="contact" />}
      <JsonLd data={breadcrumbNode(hub.breadcrumb, { name: hub.title, path: "/case-studies" }, siteUrl())} />
    </>
  );
}
