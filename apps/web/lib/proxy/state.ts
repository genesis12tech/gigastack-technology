/**
 * What proxy.ts needs from the CMS: whether maintenance mode is on (FR-W10) and the redirects (FR-W11).
 * Read through the SDK directly, since lib/api's reads use "use cache", which does not run in the proxy,
 * and kept by tag in the proxy's own cache (tag-cache.ts).
 */
import { zGetSettingsResponse, zListRedirectsResponse, type Redirect } from "@gigastack/api-client";
import { cmsReadClient } from "@/lib/api/client";
import { parse } from "@/lib/api/read";
import { tagsFor } from "@/lib/api/tags";
import { remember } from "./tag-cache";

export type Maintenance = { enabled: boolean; message: string | null };
export type ProxyState = { maintenance: Maintenance; redirects: Redirect[] };

const SITE_UP: Maintenance = { enabled: false, message: null };

export async function proxyState(): Promise<ProxyState> {
  const [maintenance, redirects] = await Promise.all([
    // If settings cannot be read, the site stays up.
    remember("settings:maintenance", tagsFor.getSettings(), async () => {
      const settings = parse("settings", await cmsReadClient().sdk.getSettings(), zGetSettingsResponse);
      const { enabled, message } = settings.status.maintenance;
      return { enabled, message: message ?? null };
    }, SITE_UP),
    remember("redirects", tagsFor.listRedirects(), async () => {
      return parse("redirects", await cmsReadClient().sdk.listRedirects(), zListRedirectsResponse);
    }, [] as Redirect[]),
  ]);
  return { maintenance, redirects };
}
