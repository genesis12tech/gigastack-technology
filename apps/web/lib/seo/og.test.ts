import settings from "@gigastack/contracts/fixtures/getSettings/default.json";
import home from "@gigastack/contracts/fixtures/getPage/home.json";
import webDesign from "@gigastack/contracts/fixtures/getService/web-design.json";
import landing from "@gigastack/contracts/fixtures/getSubService/landing-page-design.json";
import accounting from "@gigastack/contracts/fixtures/getCaseStudy/accounting-firm.json";
import formFixes from "@gigastack/contracts/fixtures/getInsight/enquiry-form-fixes.json";
import { describe, expect, it, vi } from "vitest";
import { ogCard } from "./og";
import { ogCardFor } from "./og-text";

// W5 decision 5: Open Graph cards are route handlers at /og/<template>/<...key>, used by metadata only
// when the page has no social image of its own.

vi.mock("@/lib/api", () => ({
  getSettings: vi.fn(async () => settings),
  getPage: vi.fn(async (key: string) => (key === "home" ? home : null)),
  getService: vi.fn(async (pillar: string) => (pillar === "web-design" ? webDesign : null)),
  getSubService: vi.fn(async (_p: string, slug: string) => (slug === "landing-page-design" ? landing : null)),
  getCaseStudy: vi.fn(async (slug: string) => (slug === "accounting-firm" ? accounting : null)),
  getInsight: vi.fn(async (slug: string) => (slug === "enquiry-form-fixes" ? formFixes : null)),
}));

describe("ogCard", () => {
  it("builds the card URL from the template and key", () => {
    expect(ogCard("sub-service", ["web-design", "landing-page-design"], "Landing pages")).toEqual({
      url: "/og/sub-service/web-design/landing-page-design",
      width: 1200,
      height: 630,
      alt: "Landing pages",
    });
    expect(ogCard("home", [], "Home").url).toBe("/og/home");
  });
});

describe("ogCardFor", () => {
  it("takes each template's h1 as the title", async () => {
    expect((await ogCardFor("home", []))?.title).toBe(home.hero.headline);
    expect((await ogCardFor("service", ["web-design"]))?.title).toBe(webDesign.headline);
    expect((await ogCardFor("sub-service", ["web-design", "landing-page-design"]))?.title).toBe(landing.hero.headline);
    expect((await ogCardFor("case-study", ["accounting-firm"]))?.title).toBe(accounting.title);
    expect((await ogCardFor("insight", ["enquiry-form-fixes"]))?.title).toBe(formFixes.title);
  });

  it("is null for an unknown item, a wrong pillar, a wrong key length or an unknown template", async () => {
    expect(await ogCardFor("insight", ["nope"])).toBeNull();
    expect(await ogCardFor("sub-service", ["branding", "landing-page-design"])).toBeNull();
    expect(await ogCardFor("insight", [])).toBeNull();
    expect(await ogCardFor("home", ["x"])).toBeNull();
    expect(await ogCardFor("legal" as never, ["terms"])).toBeNull();
  });
});

describe("GET /og/[template]/[[...key]]", () => {
  const call = async (template: string, key?: string[]) => {
    const { GET } = await import("@/app/og/[template]/[[...key]]/route");
    return GET(new Request(`http://localhost/og/${template}`), { params: Promise.resolve({ template, key }) });
  };

  it("answers a 1200×630 PNG for a known item", async () => {
    const res = await call("insight", ["enquiry-form-fixes"]);
    expect(res.status).toBe(200);
    expect(res.headers.get("content-type")).toBe("image/png");
    const png = Buffer.from(await res.arrayBuffer());
    expect(png.readUInt32BE(16)).toBe(1200);
    expect(png.readUInt32BE(20)).toBe(630);
  }, 30_000);

  it("is 404 for an unknown slug or template", async () => {
    expect((await call("insight", ["nope"])).status).toBe(404);
    expect((await call("legal", ["terms"])).status).toBe(404);
  });
});
