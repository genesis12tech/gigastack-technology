import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Pillar } from "@/components/sections/pillar";
import { CtaBand } from "@/components/shell/cta-band";
import { getService, getSettings, listServices } from "@/lib/api";
import { pageMetadata } from "@/lib/metadata";
import { ogCard } from "@/lib/seo/og";
import { ctaBand } from "@/lib/shell";
import { JsonLd } from "@/components/seo/json-ld";
import { breadcrumbNode, faqNode, serviceNode } from "@/lib/seo/json-ld";
import { siteUrl } from "@/lib/site";

type Props = { params: Promise<{ pillar: string }> };

/**
 * A slug that generateStaticParams did not list renders on request, so navigating to it may wait on
 * the server. The (site) layout's instant = false does not reach child pages (Next 16.5 instant docs).
 */
export const instant = false;

/** The published pillars (GET /services, menu order). */
export async function generateStaticParams() {
  const { items } = await listServices();
  return items.map((item) => ({ pillar: item.slug }));
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { pillar } = await params;
  const [service, settings] = await Promise.all([getService(pillar), getSettings()]);
  return service ? pageMetadata(service.seo, settings, { path: service.href, og: ogCard("service", [service.slug], service.headline) }) : {};
}

/** reference/website service-<pillar>. An unknown or unpublished pillar is a 404. */
export default async function PillarRoute({ params }: Props) {
  const { pillar } = await params;
  const [service, settings] = await Promise.all([getService(pillar), getSettings()]);
  if (!service) notFound();
  const band = ctaBand(settings.footer.cta, { path: service.href, showCtaBand: service.showCtaBand, ctaBand: service.ctaBand });
  return (
    <>
      <Pillar service={service} />
      {band && <CtaBand copy={band} id="contact" />}
      <JsonLd data={serviceNode(service, siteUrl())} />
      <JsonLd data={breadcrumbNode(service.breadcrumb, { name: service.name, path: service.href }, siteUrl())} />
      <JsonLd data={faqNode(service.faqs)} />
    </>
  );
}
