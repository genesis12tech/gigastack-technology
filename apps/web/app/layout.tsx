import type { Metadata } from "next";
import { ThemeProvider } from "next-themes";
import { announcementInstaller } from "@/lib/announcement";
import { getSettings } from "@/lib/api";
import { scriptsInstaller } from "@/lib/custom-scripts";
import { rootMetadata } from "@/lib/metadata";
import { getTheme } from "@/lib/theme";
import { themeProviderProps } from "@/lib/theme/dark-mode";
import "./globals.css";

/** Defaults from Settings.seo, the base URL and the verification tags (FR-W12). */
export async function generateMetadata(): Promise<Metadata> {
  return rootMetadata(await getSettings());
}

export default async function RootLayout({ children }: LayoutProps<"/">) {
  // Published theme (Settings.theme) over the packages/tokens defaults in globals.css, and the
  // Settings.brand.darkMode policy (FR-W03, FR-W04).
  const [theme, settings] = await Promise.all([getTheme(), getSettings()]);
  // Settings.integrations.scripts, held for consent where data-consent marks them (lib/custom-scripts).
  const gate = { consentGate: settings.integrations.analytics.consentGate, noticeEnabled: settings.cookies.enabled };
  const headScripts = scriptsInstaller(settings.integrations.scripts.head, "head", gate);
  const bodyScripts = scriptsInstaller(settings.integrations.scripts.body, "body", gate);

  return (
    // next-themes sets data-theme before hydration.
    <html lang="en" suppressHydrationWarning>
      <head>
        <style id="theme" dangerouslySetInnerHTML={{ __html: theme.css }} />
        {/* Announcement bar schedule and dismissal, for every bar that mounts in this document (lib/announcement). */}
        <script dangerouslySetInnerHTML={{ __html: announcementInstaller() }} />
        {headScripts && <script dangerouslySetInnerHTML={{ __html: headScripts }} />}
      </head>
      <body>
        <ThemeProvider {...themeProviderProps(theme.darkMode)}>{children}</ThemeProvider>
        {bodyScripts && <script dangerouslySetInnerHTML={{ __html: bodyScripts }} />}
      </body>
    </html>
  );
}
