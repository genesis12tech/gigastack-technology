import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { ContactPageView } from "@/components/sections/contact";
import { getPage, getSettings } from "@/lib/api";
import { pageMetadata } from "@/lib/metadata";

async function load() {
  const [page, settings] = await Promise.all([getPage("contact"), getSettings()]);
  return { page: page.key === "contact" ? page : null, settings };
}

export async function generateMetadata(): Promise<Metadata> {
  const { page, settings } = await load();
  return page ? pageMetadata(page.seo, settings, { path: "/contact" }) : {};
}

/** reference/website contact: the enquiry form with no CTA band (FR-W07). */
export default async function ContactRoute() {
  const { page, settings } = await load();
  if (!page) notFound();
  return <ContactPageView page={page} settings={settings} />;
}
