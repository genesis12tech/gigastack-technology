// @vitest-environment jsdom
import { ThemeProvider } from "next-themes";
import { createElement } from "react";
import { renderToStaticMarkup } from "react-dom/server";
import { beforeEach, describe, expect, it } from "vitest";
import { THEME_STORAGE_KEY, themeProviderProps, type DarkModePolicy } from "./dark-mode";

/** Runs the provider's no-flash script, as the browser does before first paint, and returns data-theme. */
function firstPaintTheme(policy: DarkModePolicy, device: "light" | "dark"): string | null {
  window.matchMedia = ((query: string) => ({
    matches: query === "(prefers-color-scheme: dark)" && device === "dark",
  })) as unknown as typeof window.matchMedia;
  document.documentElement.removeAttribute("data-theme");
  const html = renderToStaticMarkup(createElement(ThemeProvider, themeProviderProps(policy)));
  const script = /<script[^>]*>([\s\S]*)<\/script>/.exec(html)?.[1];
  if (!script) throw new Error("ThemeProvider rendered no script");
  new Function(script)();
  return document.documentElement.getAttribute("data-theme");
}

describe("themeProviderProps", () => {
  beforeEach(() => localStorage.clear());

  describe("device (follow the visitor's device)", () => {
    it("follows the device", () => {
      expect(firstPaintTheme("device", "dark")).toBe("dark");
      expect(firstPaintTheme("device", "light")).toBe("light");
    });

    it("ignores a choice stored while the toggle was offered", () => {
      localStorage.setItem(THEME_STORAGE_KEY, "dark");
      expect(firstPaintTheme("device", "light")).toBe("light");
    });
  });

  describe("toggle (device + header switch)", () => {
    it("follows the device until the visitor chooses", () => {
      expect(firstPaintTheme("toggle", "dark")).toBe("dark");
      expect(firstPaintTheme("toggle", "light")).toBe("light");
    });

    it("uses the visitor's stored choice over the device", () => {
      localStorage.setItem(THEME_STORAGE_KEY, "dark");
      expect(firstPaintTheme("toggle", "light")).toBe("dark");
      localStorage.setItem(THEME_STORAGE_KEY, "light");
      expect(firstPaintTheme("toggle", "dark")).toBe("light");
    });
  });

  describe("light (light only)", () => {
    it("is light on a dark device and with a stored dark choice", () => {
      localStorage.setItem(THEME_STORAGE_KEY, "dark");
      expect(firstPaintTheme("light", "dark")).toBe("light");
    });
  });

  it("uses data-theme and the reference storage key, and leaves color-scheme to the CSS", () => {
    const props = themeProviderProps("toggle");
    expect(props).toMatchObject({ attribute: "data-theme", storageKey: "gigastack-technology-theme", enableColorScheme: false });
  });
});
