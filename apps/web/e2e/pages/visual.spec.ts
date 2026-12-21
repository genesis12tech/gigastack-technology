import { expect, test } from "@playwright/test";
import { answerCookieNotice } from "../shell/targets";
import { appStateShots } from "./state-shots";
import { STATES } from "./states";
import { MASK, SCHEMES, settlePage, shotName, TARGETS, VIEWPORT_HEIGHT, WIDTHS } from "./targets";

// W3 and W4 gate: every page's <main> within 1% of its reference/website page at 1440, 768 and 390, light and dark.
for (const target of TARGETS) {
  for (const width of WIDTHS) {
    for (const scheme of SCHEMES) {
      test(`${target.route} ${width} ${scheme} matches the reference`, async ({ browser, baseURL }) => {
        const context = await browser.newContext({ baseURL, viewport: { width, height: VIEWPORT_HEIGHT }, colorScheme: scheme });
        await answerCookieNotice(context, baseURL);
        const page = await context.newPage();
        await page.goto(target.route, { waitUntil: "networkidle" });
        await settlePage(page);
        expect(await page.evaluate(() => document.documentElement.dataset.theme)).toBe(scheme);
        await expect(page.locator("main")).toHaveScreenshot(shotName(target, width, scheme), {
          mask: MASK.map((s) => page.locator(s)),
        });
        await context.close();
      });
    }
  }
}

// W4 states against the reference's simulated answers (e2e/pages/states.ts).
// They post to the CMS stub, so not against a deployed site (playwright.staging.config.ts).
if (!process.env.E2E_REMOTE) appStateShots(STATES.filter((s) => !s.emptyRun));
