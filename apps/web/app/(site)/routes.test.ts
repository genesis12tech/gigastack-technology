import settings from "@gigastack/contracts/fixtures/getSettings/default.json";
import services from "@gigastack/contracts/fixtures/listServices/default.json";
import webDesign from "@gigastack/contracts/fixtures/getService/web-design.json";
import landing from "@gigastack/contracts/fixtures/getSubService/landing-page-design.json";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { pageMetadata } from "@/lib/metadata";
import { ogCard } from "@/lib/seo/og";
import { jsonLdTypes } from "@/test/json-ld-types";

// W3 routes: generateStaticParams lists what the API publishes; unknown slugs and a sub-service under the
// wrong pillar are notFound(); metadata comes from the page's Seo through Settings.

const NOT_FOUND = new Error("NEXT_NOT_FOUND");
vi.mock("next/navigation", () => ({
  notFound: () => {
    throw NOT_FOUND;
  },
}));

const api = {
  getSettings: vi.fn(async () => settings),
  listServices: vi.fn(async () => services),
  getService: vi.fn(async (pillar: string) => (pillar === "web-design" ? webDesign : null)),
  getSubService: vi.fn(async (_pillar: string, slug: string) => (slug === "landing-page-design" ? landing : null)),
  getPage: vi.fn(async () => null),
};
vi.mock("@/lib/api", () => api);

const pillarRoute = await import("./services/[pillar]/page");
const serviceRoute = await import("./services/[pillar]/[service]/page");
const params = <T,>(value: T) => ({ params: Promise.resolve(value) });

describe("/services/[pillar]", () => {
  it("prerenders every published pillar", async () => {
    expect(await pillarRoute.generateStaticParams()).toEqual(services.items.map((item) => ({ pillar: item.slug })));
  });

  it("is notFound() for an unknown pillar, with empty metadata", async () => {
    await expect(pillarRoute.default(params({ pillar: "nope" }))).rejects.toBe(NOT_FOUND);
    expect(await pillarRoute.generateMetadata(params({ pillar: "nope" }))).toEqual({});
  });

  it("takes its metadata from the pillar's Seo", async () => {
    expect(await pillarRoute.generateMetadata(params({ pillar: "web-design" }))).toEqual(
      pageMetadata(webDesign.seo, settings as never, { path: webDesign.href, og: ogCard("service", ["web-design"], webDesign.headline) }),
    );
  });
});

describe("JSON-LD on the service routes", () => {
  it("describes a pillar as a Service with its breadcrumb and FAQs", async () => {
    const tree = await pillarRoute.default(params({ pillar: "web-design" }));
    expect(jsonLdTypes(tree).sort()).toEqual(["BreadcrumbList", "FAQPage", "Service"]);
  });

  it("describes a sub-service as a Service with its breadcrumb and FAQs", async () => {
    const tree = await serviceRoute.default(params({ pillar: "web-design", service: "landing-page-design" }));
    expect(jsonLdTypes(tree).sort()).toEqual(["BreadcrumbList", "FAQPage", "Service"]);
  });
});

describe("/services/[pillar]/[service]", () => {
  it("prerenders every published sub-service under its pillar (27)", async () => {
    const list = await serviceRoute.generateStaticParams();
    expect(list).toHaveLength(27);
    expect(list).toContainEqual({ pillar: "web-design", service: "landing-page-design" });
  });

  it("is notFound() for an unknown slug", async () => {
    await expect(serviceRoute.default(params({ pillar: "web-design", service: "nope" }))).rejects.toBe(NOT_FOUND);
  });

  it("is notFound() for a sub-service asked for under another pillar", async () => {
    await expect(serviceRoute.default(params({ pillar: "branding", service: "landing-page-design" }))).rejects.toBe(
      NOT_FOUND,
    );
    expect(await serviceRoute.generateMetadata(params({ pillar: "branding", service: "landing-page-design" }))).toEqual({});
  });

  it("renders under its own pillar, without the Contact page when it has no enquiry section", async () => {
    await expect(serviceRoute.default(params({ pillar: "web-design", service: "landing-page-design" }))).resolves.toBeTruthy();
    expect(api.getPage).not.toHaveBeenCalled();
  });
});

describe("pageMetadata", () => {
  const seo = { metaTitle: "Web design", metaDescription: "About web design.", canonicalUrl: null, socialImage: null, noindex: false };
  const image = { url: "https://cms.example/og.png", width: 1200, height: 630, alt: "A card", srcset: [] };
  const card = { url: "/og/service/web-design", width: 1200 as const, height: 630 as const, alt: "Web design" };
  const withSeo = (patch: Record<string, unknown>) => ({ ...settings, seo: { ...settings.seo, ...patch } }) as never;
  beforeEach(() => vi.stubEnv("SITE_ENV", "production"));
  afterEach(() => vi.unstubAllEnvs());

  it("puts the title through the Settings pattern and keeps the description", () => {
    const meta = pageMetadata(seo, settings as never, { path: "/services/web-design" });
    expect(meta.title).toEqual({ absolute: settings.seo.titlePattern.replaceAll("{page}", "Web design") });
    expect(meta.description).toBe("About web design.");
    expect(meta.robots).toBeUndefined();
  });

  it("falls back to the Settings defaults and honours noindex", () => {
    const meta = pageMetadata({ ...seo, metaTitle: null, metaDescription: null, noindex: true }, settings as never, { path: "/" });
    expect(meta.title).toEqual({ absolute: settings.seo.defaultTitle });
    expect(meta.description).toBe(settings.seo.defaultDescription);
    expect(meta.robots).toEqual({ index: false, follow: true });
  });

  it("is noindex on staging and when Settings.seo.indexing is off", () => {
    vi.stubEnv("SITE_ENV", "staging");
    expect(pageMetadata(seo, settings as never, { path: "/" }).robots).toEqual({ index: false, follow: true });
    vi.stubEnv("SITE_ENV", "production");
    expect(pageMetadata(seo, withSeo({ indexing: false }), { path: "/" }).robots).toEqual({ index: false, follow: true });
  });

  it("is canonical to its own path unless the page names a canonical URL", () => {
    expect(pageMetadata(seo, settings as never, { path: "/services/web-design" }).alternates).toEqual({ canonical: "/services/web-design" });
    expect(pageMetadata({ ...seo, canonicalUrl: "https://example.com/x" }, settings as never, { path: "/a" }).alternates).toEqual({
      canonical: "https://example.com/x",
    });
  });

  it("has Open Graph and Twitter tags from Settings, with the page's own image first", () => {
    const meta = pageMetadata({ ...seo, socialImage: image }, withSeo({ socialImage: { ...image, url: "/default.png" } }), {
      path: "/services/web-design",
      og: card,
    });
    const title = settings.seo.titlePattern.replaceAll("{page}", "Web design");
    const img = { url: image.url, width: 1200, height: 630, alt: "A card" };
    expect(meta.openGraph).toEqual({
      type: "website",
      url: "/services/web-design",
      title,
      description: "About web design.",
      siteName: settings.brand.name,
      images: [img],
    });
    expect(meta.twitter).toEqual({ card: settings.seo.twitterCard, title, description: "About web design.", images: [img] });
  });

  it("uses the template card, then the Settings image, when the page has none", () => {
    const withDefault = withSeo({ socialImage: { ...image, url: "/default.png", alt: "Default" } });
    expect((pageMetadata(seo, withDefault, { path: "/a", og: card }).openGraph as { images: unknown }).images).toEqual([card]);
    expect((pageMetadata(seo, withDefault, { path: "/a" }).openGraph as { images: unknown }).images).toEqual([
      { url: "/default.png", width: 1200, height: 630, alt: "Default" },
    ]);
    expect((pageMetadata(seo, settings as never, { path: "/a" }).openGraph as { images?: unknown }).images).toBeUndefined();
  });

  it("marks articles with their publish date", () => {
    const meta = pageMetadata(seo, settings as never, { path: "/insights/x", type: "article", publishedTime: "2026-03-02" });
    expect(meta.openGraph).toMatchObject({ type: "article", publishedTime: "2026-03-02" });
  });

  it("leaves Open Graph and Twitter out when Settings.seo.openGraph is off", () => {
    const meta = pageMetadata(seo, withSeo({ openGraph: false }), { path: "/a", og: card });
    expect(meta.openGraph).toBeUndefined();
    expect(meta.twitter).toBeUndefined();
  });
});

describe("mockExample", () => {
  const before = process.env.CMS_API_MOCK;
  beforeEach(() => vi.resetModules());
  afterEach(() => {
    process.env.CMS_API_MOCK = before;
  });

  it("names the fixture against the mock and adds nothing against the CMS", async () => {
    const { mockExample } = await import("@/lib/api/client");
    process.env.CMS_API_MOCK = "1";
    expect(mockExample("cms")).toEqual({ headers: { Prefer: "example=cms" } });
    delete process.env.CMS_API_MOCK;
    expect(mockExample("cms")).toEqual({});
  });
});
