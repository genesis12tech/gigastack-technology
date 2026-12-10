import settings from "@gigastack/contracts/fixtures/getSettings/default.json";
import services from "@gigastack/contracts/fixtures/listServices/default.json";
import webDesign from "@gigastack/contracts/fixtures/getService/web-design.json";
import landing from "@gigastack/contracts/fixtures/getSubService/landing-page-design.json";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { pageMetadata } from "@/lib/metadata";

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
      pageMetadata(webDesign.seo, settings as never),
    );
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
  const seo = { metaTitle: "Web design", metaDescription: "About web design.", noindex: false };

  it("puts the title through the Settings pattern and keeps the description", () => {
    const meta = pageMetadata(seo, settings as never);
    expect(meta.title).toEqual({ absolute: settings.seo.titlePattern.replaceAll("{page}", "Web design") });
    expect(meta.description).toBe("About web design.");
    expect(meta.robots).toBeUndefined();
  });

  it("falls back to the Settings defaults and honours noindex", () => {
    const meta = pageMetadata({ metaTitle: null, metaDescription: null, noindex: true }, settings as never);
    expect(meta.title).toEqual({ absolute: settings.seo.defaultTitle });
    expect(meta.description).toBe(settings.seo.defaultDescription);
    expect(meta.robots).toEqual({ index: false, follow: true });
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
