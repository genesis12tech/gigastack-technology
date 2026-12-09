import type { Metadata } from "next";
import { ServicesHubPage } from "@/components/sections/services-hub";
import { CtaBand } from "@/components/shell/cta-band";
import { getSettings, listServices } from "@/lib/api";
import { pageMetadata } from "@/lib/metadata";
import { ctaBand } from "@/lib/shell";

export async function generateMetadata(): Promise<Metadata> {
  const [services, settings] = await Promise.all([listServices(), getSettings()]);
  return pageMetadata(services.hub.seo, settings, { path: "/services" });
}

/** reference/website services (the hub, from listServices.hub). */
export default async function ServicesRoute() {
  const [services, settings] = await Promise.all([listServices(), getSettings()]);
  const { hub } = services;
  const band = ctaBand(settings.footer.cta, { path: "/services", showCtaBand: hub.showCtaBand, ctaBand: hub.ctaBand });
  return (
    <>
      <ServicesHubPage hub={hub} pillars={services.items} />
      {band && <CtaBand copy={band} id="contact" />}
    </>
  );
}
