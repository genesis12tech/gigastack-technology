import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { SubServicePage } from "@/components/sections/sub-service";
import { CtaBand } from "@/components/shell/cta-band";
import { getPage, getSettings, getSubService, listServices } from "@/lib/api";
import { pageMetadata } from "@/lib/metadata";
import { ogCard } from "@/lib/seo/og";
import { ctaBand } from "@/lib/shell";
import { JsonLd } from "@/components/seo/json-ld";
import { breadcrumbNode, faqNode, serviceNode, subServiceFaqs } from "@/lib/seo/json-ld";
import { siteUrl } from "@/lib/site";

type Props = { params: Promise<{ pillar: string; service: string }> };

/**
 * A slug that generateStaticParams did not list renders on request, so navigating to it may wait on
 * the server. The (site) layout's instant = false does not reach child pages (Next 16.5 instant docs).
 */
export const instant = false;

/** Every published sub-service under its pillar (GET /services, menu order). */
export async function generateStaticParams() {
  const { items } = await listServices();
  return items.flatMap((pillar) => pillar.subServices.map((sub) => ({ pillar: pillar.slug, service: sub.slug })));
}

/** The sub-service, or null when it is unknown, a draft, or filed under another pillar. */
async function load(pillar: string, slug: string) {
  const page = await getSubService(pillar, slug);
  return page && page.pillar === pillar ? page : null;
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { pillar, service } = await params;
  const [page, settings] = await Promise.all([load(pillar, service), getSettings()]);
  return page ? pageMetadata(page.seo, settings, { path: page.href, og: ogCard("sub-service", [page.pillar, page.slug], page.hero.headline) }) : {};
}

/** reference/website service-<sub-service>, in one of three layouts. */
export default async function SubServiceRoute({ params }: Props) {
  const { pillar, service } = await params;
  const [page, settings] = await Promise.all([load(pillar, service), getSettings()]);
  if (!page) notFound();
  // The enquiry section shares its steps, channels and form copy with the Contact page.
  const contactPage = page.sections.some((s) => s.type === "enquiry") ? await getPage("contact") : null;
  const contact = contactPage?.key === "contact" ? contactPage : null;
  const band = ctaBand(settings.footer.cta, { path: page.href, showCtaBand: page.showCtaBand, ctaBand: page.ctaBand });
  return (
    <>
      <SubServicePage page={page} contact={contact} settings={settings} />
      {band && <CtaBand copy={band} id="contact" />}
      <JsonLd data={serviceNode(page, siteUrl())} />
      <JsonLd data={breadcrumbNode(page.breadcrumb, { name: page.name, path: page.href }, siteUrl())} />
      <JsonLd data={faqNode(subServiceFaqs(page))} />
    </>
  );
}
