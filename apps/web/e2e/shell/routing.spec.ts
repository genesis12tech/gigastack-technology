import { expect, test } from "@playwright/test";

// FR-W10 and FR-W11 against the mock: redirects from GET /redirects, the Settings 404, and no public /maintenance.
// Maintenance mode itself (503 + message, draft-mode bypass) is covered by the proxy unit tests: the mock
// always answers maintenance: false.

test("a 301 from GET /redirects keeps the query string", async ({ request }) => {
  const res = await request.get("/our-services?ref=nav", { maxRedirects: 0 });
  expect(res.status()).toBe(301);
  expect(new URL(res.headers().location!, "http://x").pathname + new URL(res.headers().location!, "http://x").search)
    .toBe("/services?ref=nav");
});

test("an unknown page answers 404 with the Settings heading inside the shell", async ({ page }) => {
  const res = await page.goto("/nope");
  expect(res!.status()).toBe(404);
  await expect(page.getByRole("heading", { level: 1 })).toHaveText("This page isn’t available");
  await expect(page.getByRole("banner")).toBeVisible();
  await expect(page.getByRole("link", { name: "Back to Homepage" })).toHaveAttribute("href", "/");
  await expect(page.locator("main#main")).toHaveCount(1);
});

test("the maintenance page is not reachable while maintenance is off", async ({ request }) => {
  expect((await request.get("/maintenance")).status()).toBe(404);
});
