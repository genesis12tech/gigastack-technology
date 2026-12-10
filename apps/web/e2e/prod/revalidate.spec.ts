import { expect, test } from "@playwright/test";
import { clearOverrides, override, revalidate } from "./support";

// FR-W13: pages stay cached until the CMS revalidates their tag; then the next visit is fresh.

test.afterEach(async ({ request }) => {
  await clearOverrides(request);
  await revalidate(request, ["all"]);
});

test("a page tag shows the CMS's change on the next visit, and only with the secret", async ({ page, request }) => {
  await page.goto("/about");
  const h1 = page.locator("main h1");
  const before = (await h1.innerText()).trim();

  await override(request, "/pages/about", "hero.headline", "Revalidated about headline.");
  await page.reload();
  await expect(h1).toHaveText(before);

  expect((await revalidate(request, ["page:about"], "wrong")).status()).toBe(401);
  await page.reload();
  await expect(h1).toHaveText(before);

  const res = await revalidate(request, ["page:about"]);
  expect(res.status()).toBe(200);
  expect((await res.json()).revalidated).toEqual(["page:about"]);
  await page.reload();
  await expect(h1).toHaveText("Revalidated about headline.");
});

test("`all` refreshes settings on every page", async ({ page, request }) => {
  await page.goto("/");
  const footer = page.getByRole("contentinfo");
  await expect(footer).not.toContainText("E2E copyright");

  await override(request, "/settings", "footer.copyright", "© {year} E2E copyright");
  await page.reload();
  await expect(footer).not.toContainText("E2E copyright");

  expect((await revalidate(request, ["all"])).status()).toBe(200);
  await page.reload();
  await expect(footer).toContainText("E2E copyright");
  await page.goto("/contact");
  await expect(page.getByRole("contentinfo")).toContainText("E2E copyright");
});

test("after `all`, the routes with params still render their content", async ({ page, request }) => {
  expect((await revalidate(request, ["all"])).status()).toBe(200);
  for (const path of ["/services/web-design", "/services/web-design/landing-page-design", "/case-studies/accounting-firm", "/insights/enquiry-form-fixes"]) {
    await page.goto(path);
    await expect(page.locator("main h1"), path).toBeVisible();
  }
});
