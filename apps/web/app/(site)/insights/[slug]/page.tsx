import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { InsightArticle } from "@/components/sections/insights";
import { CtaBand } from "@/components/shell/cta-band";
import { getInsight, getSettings, listInsights } from "@/lib/api";
import { TOPIC_LABELS } from "@/lib/insight-topics";
import { pageMetadata } from "@/lib/metadata";
import { ogCard } from "@/lib/seo/og";
import { ctaBand } from "@/lib/shell";
import { JsonLd } from "@/components/seo/json-ld";
import { articleNode, breadcrumbNode } from "@/lib/seo/json-ld";
import { siteUrl } from "@/lib/site";

type Props = { params: Promise<{ slug: string }> };

/**
 * A slug that generateStaticParams did not list renders on request, so navigating to it may wait on
 * the server. The (site) layout's instant = false does not reach child pages (Next 16.5 instant docs).
 */
export const instant = false;

/** Every published article (GET /insights, newest first). */
export async function generateStaticParams() {
  const { items } = await listInsights();
  return items.map((item) => ({ slug: item.slug }));
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const [insight, settings] = await Promise.all([getInsight(slug), getSettings()]);
  return insight ? pageMetadata(insight.seo, settings, {
    path: insight.href,
    type: "article",
    publishedTime: insight.publishedOn,
    og: ogCard("insight", [insight.slug], insight.title),
  }) : {};
}

/** reference/website insight-<slug>. */
export default async function InsightRoute({ params }: Props) {
  const { slug } = await params;
  const [insight, settings] = await Promise.all([getInsight(slug), getSettings()]);
  if (!insight) notFound();
  const band = ctaBand(settings.footer.cta, { path: insight.href, showCtaBand: insight.showCtaBand, ctaBand: insight.ctaBand });
  return (
    <>
      <InsightArticle insight={insight} labels={TOPIC_LABELS} />
      {band && <CtaBand copy={band} id="contact" />}
      <JsonLd data={articleNode(insight, siteUrl())} />
      <JsonLd data={breadcrumbNode(insight.breadcrumb, { name: insight.name, path: insight.href }, siteUrl())} />
    </>
  );
}
