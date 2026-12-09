import "server-only";
import { zGetSettingsResponse, type Settings } from "@gigastack/api-client";
import { cacheLife, cacheTag } from "next/cache";
import { cmsReadClient } from "./client";

/**
 * GET /settings, cached under the `settings` tag until the CMS revalidates it (docs/prd.md).
 * Throws when the API fails or the payload does not match the contract; errors are not cached.
 */
export async function getSettings(): Promise<Settings> {
  "use cache";
  cacheTag("settings");
  cacheLife("max");
  const { data } = await cmsReadClient().sdk.getSettings({ throwOnError: true });
  return zGetSettingsResponse.parse(data);
}
