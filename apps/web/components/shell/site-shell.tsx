import type { Navigation, Settings } from "@gigastack/api-client";
import type { ReactNode } from "react";
import { AnnouncementBar } from "./announcement-bar";
import { ConsentedScripts, CookieBanner } from "./cookie-banner";
import { FloatingButtons } from "./floating-buttons";
import { SiteFooter } from "./site-footer";
import { SiteHeader } from "./site-header";

/**
 * Every page's frame (FR-W02, FR-W08, FR-W09), built from GET /settings and GET /navigation: skip link,
 * announcement bar, header, main#main, footer, floating buttons, cookie notice and the consented tags.
 * Pages render their sections (and their CTA band, see ctaBand in lib/shell) inside main.
 */
export function SiteShell({ settings, navigation, children }: { settings: Settings; navigation: Navigation; children: ReactNode }) {
  const privacy = navigation.legal.find((l) => l.href === "/privacy-policy")?.href ?? null;
  return (
    <>
      {/* Reference .skip-link: off screen until focused. */}
      <a
        href="#main"
        className={[
          "absolute left-4 -top-(--offset-offscreen) z-30 py-3 px-4 rounded-md bg-surface-card text-primary shadow-raised font-semibold",
          "focus:top-4 focus:outline-none focus:shadow-focus",
        ].join(" ")}
      >
        Skip to content
      </a>
      <AnnouncementBar settings={settings} />
      <SiteHeader settings={settings} navigation={navigation} />
      <main id="main">{children}</main>
      <SiteFooter settings={settings} navigation={navigation} />
      <FloatingButtons settings={settings} />
      {settings.cookies.enabled && (
        <CookieBanner
          text={settings.cookies.bannerText}
          style={settings.cookies.style}
          categories={settings.cookies.categories}
          privacyHref={privacy}
        />
      )}
      <ConsentedScripts analytics={settings.integrations.analytics} noticeEnabled={settings.cookies.enabled} />
    </>
  );
}
