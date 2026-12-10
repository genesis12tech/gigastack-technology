import type { Metadata } from "next";
import { Logo } from "@/components/shell/logo";
import { getSettings } from "@/lib/api";

/**
 * Maintenance mode (FR-W10): proxy.ts serves this page, with status 503, for every page while
 * Settings.status.maintenance is on; it is unreachable otherwise. No website design: it follows the
 * CMS preview (.pv-maint): logo, "We’ll be right back", the configured message and the expected time.
 */
export const metadata: Metadata = { robots: { index: false } };

export default async function Maintenance() {
  const settings = await getSettings();
  const { message, expectedBack } = settings.status.maintenance;
  const logo = settings.brand.logos.main;

  return (
    <main id="main" className="min-h-dvh flex flex-col items-center justify-center gap-5 py-16 px-10 text-center bg-gradient-wash max-md:px-(--gutter-mobile)">
      {logo && (
        <span className="[&_img]:h-(--logo-height-mobile)">
          <Logo logo={logo} size="compact" preload />
        </span>
      )}
      <h1 className="type-h2">We’ll be right back</h1>
      <p className="max-w-section-head text-text-secondary">{message}</p>
      {expectedBack && (
        <p>
          <strong>Expected back: {expectedBack}</strong>
        </p>
      )}
    </main>
  );
}
