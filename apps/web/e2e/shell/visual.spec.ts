import { expect, test } from "@playwright/test";
import { answerCookieNotice, locate, settle, SHOTS, VIEWPORT_HEIGHT } from "./targets";

// W2 gate: header and footer (and the CTA band, cookie notice, mega menu and drawer) within 1% of the
// reference at 1440, 768 and 390, light and dark.
for (const { part, width, scheme, name } of SHOTS) {
  test(`${part} ${width} ${scheme} matches the reference`, async ({ browser, baseURL }) => {
    const context = await browser.newContext({ baseURL, viewport: { width, height: VIEWPORT_HEIGHT }, colorScheme: scheme });
    if (part !== "cookie-notice") await answerCookieNotice(context, baseURL);
    const page = await context.newPage();
    await page.goto("/", { waitUntil: "networkidle" });
    await settle(page);
    expect(await page.evaluate(() => document.documentElement.dataset.theme)).toBe(scheme);
    await expect(await locate(page, part)).toHaveScreenshot(name);
    await context.close();
  });
}
