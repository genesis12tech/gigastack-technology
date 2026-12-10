import { expect, test } from "@playwright/test";
import { clearOverrides, override, revalidate } from "./support";

// Settings.integrations.analytics (FR-W08, NFR-08) in a real browser: the GA4 loader is fetched only
// once the visitor accepts, so it stays off the first load of every page (NFR-01).

test.afterEach(async ({ request }) => {
  await clearOverrides(request);
  await revalidate(request, ["all"]);
});

test("GA4 loads only after the visitor accepts", async ({ page, request }) => {
  await override(request, "/settings", "integrations.analytics.ga4", "G-E2ETEST01");
  expect((await revalidate(request, ["settings"])).status()).toBe(200);

  const tags: string[] = [];
  await page.route(/googletagmanager\.com/, (route) => {
    tags.push(route.request().url());
    return route.fulfill({ status: 200, contentType: "text/javascript", body: "" });
  });

  await page.goto("/", { waitUntil: "networkidle" });
  expect(tags).toEqual([]);

  await page.getByRole("region", { name: "Cookie notice" }).getByRole("button", { name: "Accept" }).click();
  await expect.poll(() => tags.some((url) => url.includes("gtag/js?id=G-E2ETEST01"))).toBe(true);
});
