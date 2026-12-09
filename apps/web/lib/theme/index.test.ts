import fixture from "@gigastack/contracts/fixtures/getSettings/default.json";
import { beforeEach, describe, expect, it, vi } from "vitest";

const getSettings = vi.fn();
const cacheLife = vi.fn();
const cacheTag = vi.fn();
vi.mock("next/cache", () => ({ cacheLife, cacheTag }));
vi.mock("@/lib/api", () => ({ getSettings }));
vi.mock("@/lib/fonts", () => ({
  fontStacks: (fonts?: { heading: string; body: string } | null) => ({
    display: `'${fonts?.heading ?? "Sora"}'`,
    body: `'${fonts?.body ?? "Manrope"}'`,
  }),
}));

const { getTheme } = await import("./index");

describe("getTheme", () => {
  beforeEach(() => {
    getSettings.mockReset();
    cacheLife.mockReset();
    cacheTag.mockReset();
    vi.spyOn(console, "error").mockImplementation(() => {});
  });

  it("builds the theme from published settings, using their fonts and dark-mode policy", async () => {
    const settings = structuredClone(fixture);
    settings.theme.tokens.light["--color-primary"] = "#123456";
    settings.theme.fonts.heading = "Poppins";
    settings.brand.darkMode = "light";
    getSettings.mockResolvedValue(settings);
    const { css, darkMode } = await getTheme();
    expect(darkMode).toBe("light");
    expect(css).toContain("--color-primary:#123456");
    expect(css).toContain("--font-family-display:'Poppins'");
    expect(cacheTag).toHaveBeenCalledWith("settings", "all");
    expect(cacheLife).toHaveBeenCalledWith("max");
  });

  it("falls back to packages/tokens, the default fonts and the reference toggle when the API fails", async () => {
    getSettings.mockRejectedValue(new Error("ECONNREFUSED"));
    expect(await getTheme()).toEqual({
      css: ":root{--font-family-display:'Sora';--font-family-body:'Manrope'}",
      darkMode: "toggle",
    });
    expect(console.error).toHaveBeenCalledOnce();
    expect(cacheTag).toHaveBeenCalledWith("settings", "all");
    expect(cacheLife).toHaveBeenCalledWith("minutes");
    expect(cacheLife).not.toHaveBeenCalledWith("max");
  });
});
