import { expect, test } from "@playwright/test";
import { clearOverrides, override, revalidate } from "./support";

// Settings.integrations.scripts (W5 decision 3), in a real browser: unmarked scripts run on load; a
// script marked data-consent="analytics" runs only once the visitor accepts.

test.afterEach(async ({ request }) => {
  await clearOverrides(request);
  await revalidate(request, ["all"]);
});

test("custom scripts run, and a marked one waits for consent", async ({ page, request }) => {
  await override(
    request,
    "/settings",
    "integrations.scripts.head",
    '<script>window.__unmarked = (window.__unmarked || 0) + 1;</script><script data-consent="analytics">window.__analytics = (window.__analytics || 0) + 1;</script>',
  );
  expect((await revalidate(request, ["settings"])).status()).toBe(200);

  await page.goto("/");
  await expect.poll(() => page.evaluate(() => (window as unknown as { __unmarked?: number }).__unmarked)).toBe(1);
  expect(await page.evaluate(() => (window as unknown as { __analytics?: number }).__analytics)).toBeUndefined();

  await page.getByRole("region", { name: "Cookie notice" }).getByRole("button", { name: "Accept" }).click();
  await expect.poll(() => page.evaluate(() => (window as unknown as { __analytics?: number }).__analytics)).toBe(1);
});
