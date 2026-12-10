import path from "node:path";
import { expect, test } from "@playwright/test";
import { MATRIX, settle, VIEWPORT_HEIGHT } from "./matrix";
import { referenceStyleguide } from "./reference";

// Baselines: the specimens as reference/website renders them. styleguide.spec.ts compares against these.
for (const { width, scheme, name } of MATRIX) {
  test(`reference ${width} ${scheme}`, async ({ page }) => {
    await page.setViewportSize({ width, height: VIEWPORT_HEIGHT });
    await page.emulateMedia({ colorScheme: scheme });
    await page.setContent(referenceStyleguide(), { waitUntil: "networkidle" });
    await settle(page);
    expect(await page.evaluate(() => document.documentElement.dataset.theme)).toBe(scheme);
    await page.locator("main").screenshot({
      path: path.join(import.meta.dirname, "..", "__screenshots__", name),
      animations: "disabled",
    });
  });
}
