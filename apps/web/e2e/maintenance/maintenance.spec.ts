import { readFileSync } from "node:fs";
import path from "node:path";
import { expect, test } from "@playwright/test";

// FR-W10 end to end, on a production build whose CMS is in maintenance mode (playwright.maintenance.config.ts):
// the status and headers proxy.ts sets on its rewrite reach the visitor, and draft mode gets through.

const MESSAGE = "Maintenance stub: back shortly.";

/** The build's preview mode id: the __prerender_bypass value draft mode sets. */
function previewModeId(): string {
  const manifest = JSON.parse(readFileSync(path.join(import.meta.dirname, "..", "..", ".next", "prerender-manifest.json"), "utf8"));
  return manifest.preview.previewModeId;
}

test("every page answers 503 with the maintenance message, Retry-After and no-store", async ({ request }) => {
  for (const url of ["/", "/services", "/nope", "/about.html"]) {
    const res = await request.get(url, { maxRedirects: 0 });
    expect(res.status(), url).toBe(503);
    expect(res.headers()["retry-after"], url).toBe("3600");
    expect(res.headers()["cache-control"], url).toContain("no-store");
    expect(await res.text(), url).toContain(MESSAGE);
  }
});

test("redirects wait until maintenance is over", async ({ request }) => {
  expect((await request.get("/our-services", { maxRedirects: 0 })).status()).toBe(503);
});

test("the maintenance page is noindex and shows the message", async ({ page }) => {
  const res = await page.goto("/");
  expect(res!.status()).toBe(503);
  await expect(page.getByRole("heading", { level: 1 })).toBeVisible();
  await expect(page.getByText(MESSAGE)).toBeVisible();
  await expect(page.locator('meta[name="robots"]')).toHaveAttribute("content", /noindex/);
});

test("a CMS preview (draft mode) sees the site; a forged cookie does not", async ({ request }) => {
  const preview = await request.get("/", { headers: { cookie: `__prerender_bypass=${previewModeId()}` } });
  expect(preview.status()).toBe(200);
  expect(await preview.text()).not.toContain(MESSAGE);
  expect((await request.get("/", { headers: { cookie: "__prerender_bypass=forged" } })).status()).toBe(503);
});
