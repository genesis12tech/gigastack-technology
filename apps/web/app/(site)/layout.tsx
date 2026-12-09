import { SiteShell } from "@/components/shell/site-shell";
import { JsonLd } from "@/components/seo/json-ld";
import { getNavigation, getSettings } from "@/lib/api";
import { businessNode } from "@/lib/seo/json-ld";
import { siteUrl } from "@/lib/site";

/**
 * Opts the public routes out of Cache Components' static-shell validation. Without it, revalidating a
 * layout tag (settings, navigation, all) made Next regenerate the param routes' shells at runtime, where
 * the header's usePathname() and the pages' params count as request data, so those pages failed with
 * NEXT_STATIC_GEN_BAILOUT and rendered without content (found in W5's production e2e). Every page is
 * still prerendered (check:prerender).
 */
export const instant = false;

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
