import type { Metadata } from "next";
import { InsightsHubPage } from "@/components/sections/insights";
import { CtaBand } from "@/components/shell/cta-band";
import { getSettings, listInsights } from "@/lib/api";
import { TOPIC_LABELS } from "@/lib/insight-topics";
import { pageMetadata } from "@/lib/metadata";
import { ctaBand } from "@/lib/shell";
import { JsonLd } from "@/components/seo/json-ld";
import { breadcrumbNode } from "@/lib/seo/json-ld";
import { siteUrl } from "@/lib/site";

export async function generateMetadata(): Promise<Metadata> {
  const [list, settings] = await Promise.all([listInsights(), getSettings()]);
  return pageMetadata(list.hub.seo, settings, { path: "/insights" });
}

/** reference/website insights (GET /insights: the published articles, topics and the page's own copy). */
export default async function InsightsRoute() {
  const [list, settings] = await Promise.all([listInsights(), getSettings()]);
  const { hub } = list;
  const band = ctaBand(settings.footer.cta, { path: "/insights", showCtaBand: hub.showCtaBand, ctaBand: hub.ctaBand });
  return (
    <>
      <InsightsHubPage list={list} labels={TOPIC_LABELS} />
      {band && <CtaBand copy={band} id="contact" />}
      <JsonLd data={breadcrumbNode(hub.breadcrumb, { name: hub.title, path: "/insights" }, siteUrl())} />
    </>
  );
}
