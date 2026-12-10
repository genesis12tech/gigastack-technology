import settings from "@gigastack/contracts/fixtures/getSettings/default.json";
import caseStudies from "@gigastack/contracts/fixtures/listCaseStudies/default.json";
import accounting from "@gigastack/contracts/fixtures/getCaseStudy/accounting-firm.json";
import insights from "@gigastack/contracts/fixtures/listInsights/default.json";
import formFixes from "@gigastack/contracts/fixtures/getInsight/enquiry-form-fixes.json";
import contact from "@gigastack/contracts/fixtures/getPage/contact.json";
import { afterEach, describe, expect, it, vi } from "vitest";
import { pageMetadata } from "@/lib/metadata";
import { ogCard } from "@/lib/seo/og";
import { jsonLdTypes } from "@/test/json-ld-types";

// W4 routes: generateStaticParams lists what the API publishes; unknown slugs are notFound(); metadata
// comes from the page's Seo through Settings.

const NOT_FOUND = new Error("NEXT_NOT_FOUND");
vi.mock("next/navigation", () => ({
  notFound: () => {
    throw NOT_FOUND;
  },
  useSearchParams: () => new URLSearchParams(),
  usePathname: () => "/insights",
}));

const api = {
  getSettings: vi.fn(async () => settings),
  listCaseStudies: vi.fn(async () => caseStudies),
  getCaseStudy: vi.fn(async (slug: string) => (slug === "accounting-firm" ? accounting : null)),
  listInsights: vi.fn(async () => insights),
  getInsight: vi.fn(async (slug: string) => (slug === "enquiry-form-fixes" ? formFixes : null)),
  getPage: vi.fn(async () => contact),
};
vi.mock("@/lib/api", () => api);

const params = <T,>(value: T) => ({ params: Promise.resolve(value) });
afterEach(() => vi.clearAllMocks());

describe("/case-studies", async () => {
  const hub = await import("./case-studies/page");

  it("renders the list", async () => {
    await expect(hub.default()).resolves.toBeTruthy();
  });

  it("takes its metadata from the hub's Seo", async () => {
    expect(await hub.generateMetadata()).toEqual(pageMetadata(caseStudies.hub.seo, settings as never, { path: "/case-studies" }));
  });
});

describe("JSON-LD on the W4 routes", async () => {
  const csHub = await import("./case-studies/page");
  const csDetail = await import("./case-studies/[slug]/page");
  const inHub = await import("./insights/page");
  const inDetail = await import("./insights/[slug]/page");

  it("gives the hubs and case studies their breadcrumb", async () => {
    expect(jsonLdTypes(await csHub.default())).toEqual(["BreadcrumbList"]);
    expect(jsonLdTypes(await inHub.default())).toEqual(["BreadcrumbList"]);
    expect(jsonLdTypes(await csDetail.default(params({ slug: "accounting-firm" })))).toEqual(["BreadcrumbList"]);
  });

  it("describes an insight as an Article with its breadcrumb", async () => {
    expect(jsonLdTypes(await inDetail.default(params({ slug: "enquiry-form-fixes" }))).sort()).toEqual(["Article", "BreadcrumbList"]);
  });
});

describe("/case-studies/[slug]", async () => {
  const detail = await import("./case-studies/[slug]/page");

  it("prerenders every published case study", async () => {
    expect(await detail.generateStaticParams()).toEqual(caseStudies.items.map((item) => ({ slug: item.slug })));
  });

  it("is notFound() for an unknown slug, with empty metadata", async () => {
    await expect(detail.default(params({ slug: "nope" }))).rejects.toBe(NOT_FOUND);
    expect(await detail.generateMetadata(params({ slug: "nope" }))).toEqual({});
  });

  it("renders a published case study with metadata from its Seo", async () => {
    await expect(detail.default(params({ slug: "accounting-firm" }))).resolves.toBeTruthy();
    expect(await detail.generateMetadata(params({ slug: "accounting-firm" }))).toEqual(
      pageMetadata(accounting.seo, settings as never, { path: accounting.href, og: ogCard("case-study", ["accounting-firm"], accounting.title) }),
    );
  });
});

describe("/insights", async () => {
  const hub = await import("./insights/page");

  it("renders the list", async () => {
    await expect(hub.default()).resolves.toBeTruthy();
  });

  it("takes its metadata from the hub's Seo", async () => {
    expect(await hub.generateMetadata()).toEqual(pageMetadata(insights.hub.seo, settings as never, { path: "/insights" }));
  });
});

describe("/insights/[slug]", async () => {
  const detail = await import("./insights/[slug]/page");

  it("prerenders every published article", async () => {
    expect(await detail.generateStaticParams()).toEqual(insights.items.map((item) => ({ slug: item.slug })));
  });

  it("is notFound() for an unknown slug, with empty metadata", async () => {
    await expect(detail.default(params({ slug: "nope" }))).rejects.toBe(NOT_FOUND);
    expect(await detail.generateMetadata(params({ slug: "nope" }))).toEqual({});
  });

  it("renders a published article with metadata from its Seo", async () => {
    await expect(detail.default(params({ slug: "enquiry-form-fixes" }))).resolves.toBeTruthy();
    expect(await detail.generateMetadata(params({ slug: "enquiry-form-fixes" }))).toEqual(
      pageMetadata(formFixes.seo, settings as never, {
        path: formFixes.href,
        type: "article",
        publishedTime: formFixes.publishedOn,
        og: ogCard("insight", ["enquiry-form-fixes"], formFixes.title),
      }),
    );
  });
});

describe("/contact", async () => {
  const route = await import("./contact/page");

  it("renders the contact page", async () => {
    await expect(route.default()).resolves.toBeTruthy();
  });

  it("takes its metadata from the contact page's Seo", async () => {
    expect(await route.generateMetadata()).toEqual(pageMetadata(contact.seo, settings as never, { path: "/contact" }));
  });
});

describe("/contact/thank-you", async () => {
  const route = await import("./contact/thank-you/page");

  it("renders the thank-you page", async () => {
    await expect(route.default()).resolves.toBeTruthy();
  });

  it("is noindex, follow", async () => {
    const meta = await route.generateMetadata();
    expect(meta).toEqual(pageMetadata(contact.thankYou.seo, settings as never, { path: "/contact/thank-you" }));
    expect(meta.robots).toEqual({ index: false, follow: true });
  });
});
