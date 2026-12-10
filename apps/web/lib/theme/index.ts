import "server-only";
import type { Settings } from "@gigastack/api-client";
import { cacheLife, cacheTag } from "next/cache";
import { getSettings } from "@/lib/api";
import { tagsFor } from "@/lib/api/tags";
import { fontStacks } from "@/lib/fonts";
import { DEFAULT_DARK_MODE, type DarkModePolicy } from "./dark-mode";
import { buildThemeCss } from "./theme-css";

export type Theme = {
  /** CSS for the root layout <style>. */
  css: string;
  /** Settings.brand.darkMode, for the ThemeProvider. */
  darkMode: DarkModePolicy;
};

/**
 * The published theme, cached under the `settings` tag. If the API fails, the site falls back to
 * packages/tokens (app/styles/tokens.css) with the default fonts and the reference dark-mode toggle
 * instead of failing the page, and the fallback is cached for minutes only, so pages pick up the
 * published theme once the API is back without waiting for a revalidate call.
 */
export async function getTheme(): Promise<Theme> {
  "use cache";
  cacheTag(...tagsFor.getSettings());
  let settings: Settings | null = null;
  try {
    settings = await getSettings();
    cacheLife("max");
  } catch (error) {
    console.error("[theme] settings unavailable, using packages/tokens defaults:", error);
    cacheLife("minutes");
  }
  return {
    css: buildThemeCss(settings?.theme ?? null, fontStacks(settings?.theme.fonts)),
    darkMode: settings?.brand.darkMode ?? DEFAULT_DARK_MODE,
  };
}
