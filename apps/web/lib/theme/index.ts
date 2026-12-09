import "server-only";
import type { Settings } from "@gigastack/api-client";
import { cacheLife, cacheTag } from "next/cache";
import { getSettings } from "@/lib/api/settings";
import { fontStacks } from "@/lib/fonts";
import { buildThemeCss } from "./theme-css";

/**
 * The CSS for the root layout <style>, cached under the `settings` tag. If the API fails, the site
 * falls back to packages/tokens (app/styles/tokens.css) with the default fonts instead of failing the
 * page, and the fallback is cached for minutes only, so pages pick up the published theme once the
 * API is back without waiting for a revalidate call.
 */
export async function getThemeCss(): Promise<string> {
  "use cache";
  cacheTag("settings");
  let settings: Settings | null = null;
  try {
    settings = await getSettings();
    cacheLife("max");
  } catch (error) {
    console.error("[theme] settings unavailable, using packages/tokens defaults:", error);
    cacheLife("minutes");
  }
  return buildThemeCss(settings?.theme ?? null, fontStacks(settings?.theme.fonts));
}
