import { SiteShell } from "@/components/shell/site-shell";
import { getNavigation, getSettings } from "@/lib/api";

/** Every public page: the site shell from GET /settings and GET /navigation (FR-W02). */
export default async function SiteLayout({ children }: LayoutProps<"/">) {
  const [settings, navigation] = await Promise.all([getSettings(), getNavigation()]);
  return (
    <SiteShell settings={settings} navigation={navigation}>
      {children}
    </SiteShell>
  );
}
