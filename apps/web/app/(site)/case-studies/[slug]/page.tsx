import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { CaseStudyArticle } from "@/components/sections/case-studies";
import { CtaBand } from "@/components/shell/cta-band";
import { getCaseStudy, getSettings, listCaseStudies } from "@/lib/api";
import { pageMetadata } from "@/lib/metadata";
import { ogCard } from "@/lib/seo/og";
import { ctaBand } from "@/lib/shell";
import { JsonLd } from "@/components/seo/json-ld";
import { breadcrumbNode } from "@/lib/seo/json-ld";
import { siteUrl } from "@/lib/site";

type Props = { params: Promise<{ slug: string }> };

/**
 * A slug that generateStaticParams did not list renders on request, so navigating to it may wait on
 * the server. The (site) layout's instant = false does not reach child pages (Next 16.5 instant docs).
 */
export const instant = false;

/** Every published case study (GET /case-studies, list order). */
export async function generateStaticParams() {
  const { items } = await listCaseStudies();
  return items.map((item) => ({ slug: item.slug }));
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const [study, settings] = await Promise.all([getCaseStudy(slug), getSettings()]);
  return study ? pageMetadata(study.seo, settings, { path: study.href, og: ogCard("case-study", [study.slug], study.title) }) : {};
}

/** reference/website case-study-<slug>. */
export default async function CaseStudyRoute({ params }: Props) {
  const { slug } = await params;
  const [study, settings] = await Promise.all([getCaseStudy(slug), getSettings()]);
  if (!study) notFound();
  const band = ctaBand(settings.footer.cta, { path: study.href, showCtaBand: study.showCtaBand, ctaBand: study.ctaBand });
  return (
    <>
      <CaseStudyArticle study={study} />
      {band && <CtaBand copy={band} id="contact" />}
      <JsonLd data={breadcrumbNode(study.breadcrumb, { name: study.name, path: study.href }, siteUrl())} />
    </>
  );
}
