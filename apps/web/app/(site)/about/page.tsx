import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { About } from "@/components/sections/about";
import { CtaBand } from "@/components/shell/cta-band";
import { getPage, getSettings } from "@/lib/api";
import { pageMetadata } from "@/lib/metadata";
import { ctaBand } from "@/lib/shell";

async function load() {
  const [page, settings] = await Promise.all([getPage("about"), getSettings()]);
  return { page: page.key === "about" ? page : null, settings };
}

export async function generateMetadata(): Promise<Metadata> {
  const { page, settings } = await load();
  return page ? pageMetadata(page.seo, settings, { path: "/about" }) : {};
}

/** reference/website about. */
export default async function AboutRoute() {
  const { page, settings } = await load();
  if (!page) notFound();
  const band = ctaBand(settings.footer.cta, { path: "/about", showCtaBand: page.showCtaBand, ctaBand: page.ctaBand });
  return (
    <>
      <About page={page} />
      {band && <CtaBand copy={band} id="contact" />}
    </>
  );
}
