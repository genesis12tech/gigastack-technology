import AxeBuilder from "@axe-core/playwright";
import { expect, test, type Page } from "@playwright/test";
import { answerCookieNotice, settle } from "./targets";

// W2 gate: the shell is axe clean, light and dark, with the cookie notice, mega menu and drawer open, and on the 404.

async function violations(page: Page): Promise<string[]> {
  // Closed panels finish their visibility transition before axe reads them.
  await page.waitForTimeout(400);
  // heading-order (axe best practice, not a WCAG criterion) is off: reference/website's footer column
  // headings are <h4>, after the page's h1/h2. Kept as the reference has them; flagged at the W2 gate.
  const { violations } = await new AxeBuilder({ page }).disableRules(["heading-order"]).analyze();
  return violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(" ")).join(", ")}`);
}

for (const scheme of ["light", "dark"] as const) {
  test.describe(scheme, () => {
    test.use({ colorScheme: scheme });

    test("home with the cookie notice, 1440", async ({ page }) => {
      await page.setViewportSize({ width: 1440, height: 900 });
      await page.goto("/", { waitUntil: "networkidle" });
      await settle(page);
      await expect(page.getByRole("region", { name: "Cookie notice" })).toBeVisible();
      expect(await violations(page)).toEqual([]);
    });

    test("mega menu open, 1440", async ({ context, baseURL, page }) => {
      await answerCookieNotice(context, baseURL);
      await page.setViewportSize({ width: 1440, height: 900 });
      await page.goto("/", { waitUntil: "networkidle" });
      await settle(page);
      await page.getByRole("button", { name: "Services" }).click();
      await expect(page.getByRole("region", { name: "Services" })).toBeVisible();
      expect(await violations(page)).toEqual([]);
    });

    test("drawer open, 390", async ({ context, baseURL, page }) => {
      await answerCookieNotice(context, baseURL);
      await page.setViewportSize({ width: 390, height: 844 });
      await page.goto("/", { waitUntil: "networkidle" });
      await settle(page);
      await page.getByRole("button", { name: "Open menu" }).click();
      await expect(page.getByRole("dialog", { name: "Menu" })).toBeVisible();
      expect(await violations(page)).toEqual([]);
    });

    test("404, 1440 and 390", async ({ context, baseURL, page }) => {
      await answerCookieNotice(context, baseURL);
      for (const width of [1440, 390]) {
        await page.setViewportSize({ width, height: 900 });
        await page.goto("/nope", { waitUntil: "networkidle" });
        await settle(page);
        expect(await violations(page)).toEqual([]);
      }
    });
  });
}
