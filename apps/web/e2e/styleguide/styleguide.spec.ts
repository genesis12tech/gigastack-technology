import AxeBuilder from "@axe-core/playwright";
import { expect, test } from "@playwright/test";
import { MATRIX, settle, VIEWPORT_HEIGHT } from "./matrix";

// W1 gate: /styleguide matches the reference specimens within 1% at 1440 and 390, light and dark.
for (const { width, scheme, name } of MATRIX) {
  test(`/styleguide ${width} ${scheme} matches the reference`, async ({ page }) => {
    await page.setViewportSize({ width, height: VIEWPORT_HEIGHT });
    await page.emulateMedia({ colorScheme: scheme });
    await page.goto("/styleguide", { waitUntil: "networkidle" });
    await settle(page);
    expect(await page.evaluate(() => document.documentElement.dataset.theme)).toBe(scheme);
    await expect(page.locator("main")).toHaveScreenshot(name);
  });
}

for (const scheme of ["light", "dark"] as const) {
  test(`/styleguide ${scheme} has no axe violations`, async ({ page }) => {
    await page.emulateMedia({ colorScheme: scheme });
    await page.goto("/styleguide", { waitUntil: "networkidle" });
    await settle(page);
    const { violations } = await new AxeBuilder({ page }).analyze();
    expect(violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(" ")).join(", ")}`)).toEqual([]);
  });
}
