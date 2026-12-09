import settings from "@gigastack/contracts/fixtures/getSettings/default.json";
import { afterEach, describe, expect, it, vi } from "vitest";
import { rootMetadata } from "./metadata";

// Root defaults (W5): metadataBase from SITE_URL, title and description defaults from Settings.seo,
// and the search-engine verification tags from Settings.integrations.verification when set.

afterEach(() => vi.unstubAllEnvs());

const withVerification = (google: string | null, bing: string | null) =>
  ({ ...settings, integrations: { ...settings.integrations, verification: { google, bing } } }) as never;

describe("rootMetadata", () => {
  it("sets the base URL, title and description defaults from Settings", () => {
    vi.stubEnv("SITE_URL", "http://localhost:3100");
    const meta = rootMetadata(settings as never);
    expect(String(meta.metadataBase)).toBe("http://localhost:3100/");
    expect(meta.title).toEqual({ default: settings.seo.defaultTitle, template: "%s" });
    expect(meta.description).toBe(settings.seo.defaultDescription);
    expect(meta.applicationName).toBe(settings.brand.name);
  });

  it("adds Google and Bing verification only when set", () => {
    expect(rootMetadata(withVerification(null, null)).verification).toBeUndefined();
    expect(rootMetadata(withVerification("g-token", "b-token")).verification).toEqual({
      google: "g-token",
      other: { "msvalidate.01": "b-token" },
    });
    expect(rootMetadata(withVerification("g-token", null)).verification).toEqual({ google: "g-token" });
  });
});
