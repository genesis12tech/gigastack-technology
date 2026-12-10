import { expect, test } from "@playwright/test";
import sitemapFixture from "@gigastack/contracts/fixtures/getSitemap/default.json" with { type: "json" };

// NFR-09: canonical, Open Graph, Twitter and JSON-LD on every public route; sitemap.xml and robots.txt.

const indexable = sitemapFixture.filter((e) => e.indexable).map((e) => e.path);

for (const path of indexable) {
  test(`${path} has its SEO head`, async ({ page, request, baseURL }) => {
    await page.goto(path);
    const head = page.locator("head");
    await expect(head.locator('link[rel="canonical"]')).toHaveCount(1);
    await expect(head.locator('meta[property="og:title"]')).toHaveCount(1);
    // Next writes the home URL without its trailing slash; compare as URLs.
    const ogUrl = await head.locator('meta[property="og:url"]').getAttribute("content");
    expect(new URL(ogUrl!).href).toBe(new URL(path, baseURL).href);
    await expect(head.locator('meta[name="twitter:card"]')).toHaveCount(1);
    await expect(page.locator('meta[name="robots"][content*="noindex"]')).toHaveCount(0);

    const image = page.locator('meta[property="og:image"]');
    if ((await image.count()) > 0) {
      const res = await request.get((await image.first().getAttribute("content"))!);
      expect(res.status()).toBe(200);
      expect(res.headers()["content-type"]).toMatch(/^image\//);
    }

    const blocks = await page.locator('script[type="application/ld+json"]').allTextContents();
    const nodes = blocks.map((b) => JSON.parse(b) as { "@id"?: string; "@type": string });
    expect(nodes.some((n) => n["@id"] === new URL("/#organization", baseURL).href)).toBe(true);
  });
}

test("the five templates point og:image at their card", async ({ page }) => {
  for (const [path, card] of [
    ["/", "/og/home"],
    ["/services/web-design", "/og/service/web-design"],
    ["/services/web-design/landing-page-design", "/og/sub-service/web-design/landing-page-design"],
    ["/case-studies/accounting-firm", "/og/case-study/accounting-firm"],
    ["/insights/enquiry-form-fixes", "/og/insight/enquiry-form-fixes"],
  ] as const) {
    await page.goto(path);
    await expect(page.locator('meta[property="og:image"]')).toHaveAttribute("content", new RegExp(`${card}$`));
  }
});

test("a card is revalidated, not cached as immutable, so it follows a CMS edit", async ({ request }) => {
  const res = await request.get("/og/insight/enquiry-form-fixes");
  expect(res.status()).toBe(200);
  expect(res.headers()["content-type"]).toBe("image/png");
  const cacheControl = res.headers()["cache-control"] ?? "";
  expect(cacheControl).not.toContain("immutable");
  expect(cacheControl).toMatch(/\bmax-age=0\b/);
});

test("the thank-you page is noindex", async ({ page }) => {
  await page.goto("/contact/thank-you");
  await expect(page.locator('meta[name="robots"]')).toHaveAttribute("content", /noindex/);
});

test("sitemap.xml lists the 46 indexable routes and robots.txt names it", async ({ request, baseURL }) => {
  const xml = await (await request.get("/sitemap.xml")).text();
  expect(xml.match(/<loc>/g)).toHaveLength(46);
  expect(xml).not.toContain("/contact/thank-you");
  const robots = await (await request.get("/robots.txt")).text();
  expect(robots).toContain(`Sitemap: ${new URL("/sitemap.xml", baseURL).href}`);
  expect(robots).toContain("Disallow: /api/");
});
