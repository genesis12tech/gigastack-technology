import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Home } from "@/components/sections/home";
import { CtaBand } from "@/components/shell/cta-band";
import { getPage, getSettings } from "@/lib/api";
import { pageMetadata } from "@/lib/metadata";
import { ogCard } from "@/lib/seo/og";
import { ctaBand } from "@/lib/shell";

async function load() {
  const [page, settings] = await Promise.all([getPage("home"), getSettings()]);
  return { page: page.key === "home" ? page : null, settings };
}

export async function generateMetadata(): Promise<Metadata> {
  const { page, settings } = await load();
  return page ? pageMetadata(page.seo, settings, { path: "/", og: ogCard("home", [], page.hero.headline) }) : {};
}

/** reference/website home. The CTA band is the page's last section (section#contact). */
export default async function HomeRoute() {
  const { page, settings } = await load();
  if (!page) notFound();
  const band = ctaBand(settings.footer.cta, { path: "/", showCtaBand: page.showCtaBand, ctaBand: page.ctaBand });
  return (
    <>
      <Home page={page} homepage={settings.homepage} />
      {band && <CtaBand copy={band} id="contact" />}
    </>
  );
}
