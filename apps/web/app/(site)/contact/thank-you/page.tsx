import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { ThankYou } from "@/components/sections/contact";
import { getPage, getSettings } from "@/lib/api";
import { pageMetadata } from "@/lib/metadata";

async function load() {
  const [page, settings] = await Promise.all([getPage("contact"), getSettings()]);
  return { copy: page.key === "contact" ? page.thankYou : null, settings };
}

/** Noindex, follow: the thank-you Seo sets noindex (FR-W12). */
export async function generateMetadata(): Promise<Metadata> {
  const { copy, settings } = await load();
  return copy ? pageMetadata(copy.seo, settings, { path: "/contact/thank-you" }) : {};
}

/** reference/website thank-you, where a sent enquiry lands with ?ref=LD-xxxx (FR-W07). */
export default async function ThankYouRoute() {
  const { copy } = await load();
  if (!copy) notFound();
  return <ThankYou copy={copy} />;
}
