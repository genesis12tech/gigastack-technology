import { SiteShell } from "@/components/shell/site-shell";
import { JsonLd } from "@/components/seo/json-ld";
import { getNavigation, getSettings } from "@/lib/api";
import { businessNode } from "@/lib/seo/json-ld";
import { siteUrl } from "@/lib/site";

/** Every public page: the site shell from GET /settings and GET /navigation (FR-W02), and the business's JSON-LD (FR-W12). */
export default async function SiteLayout({ children }: LayoutProps<"/">) {
  const [settings, navigation] = await Promise.all([getSettings(), getNavigation()]);
  return (
    <SiteShell settings={settings} navigation={navigation}>
      {children}
      <JsonLd data={businessNode(settings, siteUrl())} />
    </SiteShell>
  );
}
