import { expect, test } from "@playwright/test";
import formFixes from "@gigastack/contracts/fixtures/getInsight/enquiry-form-fixes.json" with { type: "json" };
import mobile from "@gigastack/contracts/fixtures/getInsight/mobile-performance.json" with { type: "json" };
import { DRAFT_PREFIX, VALID_SIGNATURE } from "../support/preview-items";

// The CMS Preview button (FR-W13, W5 decision 8): the signed link opens the draft of that one item.

const INSIGHT = "01j9zq3x8k4m2n5p7r9t1v3w5y";
const link = (signature: string, id = INSIGHT, type = "insight") =>
  `/api/draft?type=${type}&id=${id}&expires=${Math.floor(Date.now() / 1000) + 600}&signature=${signature}`;

test("a valid link shows the draft of that item only, and only to this browser", async ({ page, browser }) => {
  await page.goto(link(VALID_SIGNATURE));
  await expect(page).toHaveURL(formFixes.href);
  await expect(page.locator("main h1")).toHaveText(DRAFT_PREFIX + formFixes.title);

  await page.goto(mobile.href);
  await expect(page.locator("main h1")).toHaveText(mobile.title);

  const other = await browser.newContext();
  const visitor = await other.newPage();
  await visitor.goto(formFixes.href);
  await expect(visitor.locator("main h1")).toHaveText(formFixes.title);
  await other.close();

  await page.goto("/api/draft/disable");
  await expect(page).toHaveURL("/");
  await page.goto(formFixes.href);
  await expect(page.locator("main h1")).toHaveText(formFixes.title);
});

test("a page draft opens on its own route", async ({ page }) => {
  await page.goto(link(VALID_SIGNATURE, "01j9zq3x8k4m2n5p7r9t1v3w5z", "page"));
  await expect(page).toHaveURL("/about");
  await expect(page.locator("main h1")).toContainText(DRAFT_PREFIX.trim());
});

test("a forged link is refused and leaves the published site", async ({ page }) => {
  const res = await page.goto(link("bad"));
  expect(res?.status()).toBe(401);
  await page.goto(formFixes.href);
  await expect(page.locator("main h1")).toHaveText(formFixes.title);
  expect((await page.context().cookies()).map((c) => c.name)).not.toContain("gs_preview");
});
