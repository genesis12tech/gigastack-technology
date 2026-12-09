import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { CtaBand } from "@/components/shell/cta-band";
import { LegalArticle } from "@/components/sections/legal";
import { getLegalPage, getSettings } from "@/lib/api";
import { pageMetadata } from "@/lib/metadata";
import { ctaBand } from "@/lib/shell";

const SLUG = "privacy-policy";

export async function generateMetadata(): Promise<Metadata> {
  const [page, settings] = await Promise.all([getLegalPage(SLUG), getSettings()]);
  return page ? pageMetadata(page.seo, settings, { path: "/privacy-policy" }) : {};
}

/** reference/website privacy-policy (FR-W: legal pages). A page still in Draft is a 404. */
export default async function PrivacyPolicy() {
  const [page, settings] = await Promise.all([getLegalPage(SLUG), getSettings()]);
  if (!page) notFound();
  const band = ctaBand(settings.footer.cta, { path: `/${SLUG}`, showCtaBand: page.showCtaBand });
  return (
    <>
      <LegalArticle page={page} settings={settings} />
      {band && <CtaBand copy={band} id="contact" />}
    </>
  );
}
