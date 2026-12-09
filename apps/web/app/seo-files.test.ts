import settings from "@gigastack/contracts/fixtures/getSettings/default.json";
import sitemapFixture from "@gigastack/contracts/fixtures/getSitemap/default.json";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

// sitemap.xml from GET /sitemap and robots.txt honouring the indexing switch (FR-W12; W5 decision 2).

const current = { settings: settings as typeof settings };
vi.mock("@/lib/api", () => ({
  getSettings: vi.fn(async () => current.settings),
  getSitemap: vi.fn(async () => sitemapFixture),
}));

const { default: sitemap } = await import("./sitemap");
const { default: robots } = await import("./robots");

const withSeo = (patch: Partial<typeof settings.seo>) => {
  current.settings = { ...settings, seo: { ...settings.seo, ...patch } };
};

beforeEach(() => {
  current.settings = settings;
  vi.stubEnv("SITE_ENV", "production");
  vi.stubEnv("SITE_URL", "https://gigastacktechnology.in");
});
afterEach(() => vi.unstubAllEnvs());

describe("sitemap.xml", () => {
  it("lists every indexable published route with its last-modified date", async () => {
    const entries = await sitemap();
    const indexable = sitemapFixture.filter((e) => e.indexable);
    expect(entries).toEqual(indexable.map((e) => ({ url: `https://gigastacktechnology.in${e.path}`, lastModified: e.lastModified })));
    expect(entries).toHaveLength(46);
    expect(entries.map((e) => e.url)).not.toContain("https://gigastacktechnology.in/contact/thank-you");
  });

  it("is empty when the sitemap is switched off", async () => {
    withSeo({ sitemap: false });
    expect(await sitemap()).toEqual([]);
  });

  it("is empty when the site is not indexable", async () => {
    withSeo({ indexing: false });
    expect(await sitemap()).toEqual([]);
    withSeo({ indexing: true });
    vi.stubEnv("SITE_ENV", "staging");
    expect(await sitemap()).toEqual([]);
  });
});

describe("robots.txt", () => {
  it("lets crawlers in, keeps them out of /api/ and /og/, and names the sitemap", async () => {
    expect(await robots()).toEqual({
      rules: [{ userAgent: "*", allow: "/", disallow: ["/api/", "/og/"] }],
      sitemap: "https://gigastacktechnology.in/sitemap.xml",
    });
  });

  it("leaves the sitemap line out when the sitemap is off", async () => {
    withSeo({ sitemap: false });
    expect(await robots()).toEqual({ rules: [{ userAgent: "*", allow: "/", disallow: ["/api/", "/og/"] }] });
  });

  it("disallows everything when the site is not indexable", async () => {
    withSeo({ indexing: false });
    expect(await robots()).toEqual({ rules: [{ userAgent: "*", disallow: "/" }] });
    withSeo({ indexing: true });
    vi.stubEnv("SITE_ENV", "staging");
    expect(await robots()).toEqual({ rules: [{ userAgent: "*", disallow: "/" }] });
  });
});
