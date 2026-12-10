import { afterEach, describe, expect, it, vi } from "vitest";
import { indexable, isProduction, siteUrl } from "./site";

// W5 decision 2: indexable only on production with Settings.seo.indexing on and the page not noindex.

afterEach(() => vi.unstubAllEnvs());

const settings = (indexing: boolean) => ({ seo: { indexing } }) as never;

describe("siteUrl", () => {
  it("defaults to the production domain", () => {
    vi.stubEnv("SITE_URL", "");
    expect(siteUrl().href).toBe("https://gigastacktechnology.in/");
  });

  it("follows SITE_URL", () => {
    vi.stubEnv("SITE_URL", "http://localhost:3100");
    expect(siteUrl().href).toBe("http://localhost:3100/");
  });
});

describe("isProduction", () => {
  it("is true only for SITE_ENV=production; unset counts as staging", () => {
    vi.stubEnv("SITE_ENV", "production");
    expect(isProduction()).toBe(true);
    vi.stubEnv("SITE_ENV", "staging");
    expect(isProduction()).toBe(false);
    vi.stubEnv("SITE_ENV", "");
    expect(isProduction()).toBe(false);
  });
});

describe("indexable", () => {
  const cases = [
    { env: "production", indexing: true, noindex: false, expected: true },
    { env: "production", indexing: true, noindex: true, expected: false },
    { env: "production", indexing: false, noindex: false, expected: false },
    { env: "production", indexing: false, noindex: true, expected: false },
    { env: "staging", indexing: true, noindex: false, expected: false },
    { env: "staging", indexing: true, noindex: true, expected: false },
    { env: "staging", indexing: false, noindex: false, expected: false },
    { env: "staging", indexing: false, noindex: true, expected: false },
  ];
  it.each(cases)("$env, indexing $indexing, noindex $noindex → $expected", ({ env, indexing, noindex, expected }) => {
    vi.stubEnv("SITE_ENV", env);
    expect(indexable(settings(indexing), { noindex })).toBe(expected);
  });

  it("without a page, follows the site alone", () => {
    vi.stubEnv("SITE_ENV", "production");
    expect(indexable(settings(true))).toBe(true);
  });
});
