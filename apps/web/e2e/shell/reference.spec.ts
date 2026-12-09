import path from "node:path";
import { pathToFileURL } from "node:url";
import { expect, test } from "@playwright/test";
import { answerCookieNotice, locate, REFERENCE_HOME, settle, SHOTS, VIEWPORT_HEIGHT } from "./targets";

// Baselines: the shell as reference/website's home page renders it. visual.spec.ts compares against these.
for (const { part, width, scheme, name } of SHOTS) {
  test(`reference ${part} ${width} ${scheme}`, async ({ browser }) => {
    const context = await browser.newContext({ viewport: { width, height: VIEWPORT_HEIGHT }, colorScheme: scheme });
    if (part !== "cookie-notice") await answerCookieNotice(context);
    const page = await context.newPage();
    await page.goto(pathToFileURL(REFERENCE_HOME).href, { waitUntil: "networkidle" });
    await settle(page);
    expect(await page.evaluate(() => document.documentElement.dataset.theme)).toBe(scheme);
    const target = await locate(page, part);
    await target.screenshot({
      path: path.join(import.meta.dirname, "..", "__screenshots__", name),
      animations: "disabled",
    });
    await context.close();
  });
}
