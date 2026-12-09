/**
 * Settings.brand.darkMode as next-themes props (FR-W03). The provider's inline script sets data-theme
 * before first paint, as the reference's head script does.
 *
 * - device: follow the visitor's device; no switch, so no stored choice.
 * - toggle: follow the device until the visitor uses the header switch; the choice is stored under the
 *   reference key and wins over the device.
 * - light:  light only.
 *
 * next-themes applies whatever its storage key holds, so a choice stored while the toggle was offered
 * would keep applying after the CMS switches to device mode, with no switch to undo it. Device mode
 * therefore reads a key nothing writes. The visitor's choice stays under the reference key and applies
 * again if the toggle comes back.
 */
import type { Settings } from "@gigastack/api-client";
import type { ThemeProviderProps } from "next-themes";

export type DarkModePolicy = Settings["brand"]["darkMode"];

/** reference/website and apps/web/CLAUDE.md. */
export const THEME_STORAGE_KEY = "gigastack-technology-theme";

/** The reference behaviour, used when Settings are unavailable. */
export const DEFAULT_DARK_MODE: DarkModePolicy = "toggle";

type ProviderProps = Omit<ThemeProviderProps, "children">;

export function themeProviderProps(policy: DarkModePolicy): ProviderProps {
  const base = {
    attribute: "data-theme",
    themes: ["light", "dark"],
    // The [data-theme] rules in the reference CSS set color-scheme; no inline style on <html>.
    enableColorScheme: false,
  } satisfies ProviderProps;

  switch (policy) {
    case "light":
      return { ...base, storageKey: THEME_STORAGE_KEY, enableSystem: false, defaultTheme: "light", forcedTheme: "light" };
    case "device":
      return { ...base, storageKey: `${THEME_STORAGE_KEY}-device`, enableSystem: true, defaultTheme: "system" };
    case "toggle":
      return { ...base, storageKey: THEME_STORAGE_KEY, enableSystem: true, defaultTheme: "system" };
  }
}
