import AxeBuilder from "@axe-core/playwright";
import { expect, test } from "@playwright/test";
import { answerCookieNotice } from "../shell/targets";
import { SCHEMES, settlePage, TARGETS, VIEWPORT_HEIGHT } from "./targets";

// W3 gate: every page axe clean, light and dark, at desktop and phone (the phone adds the sticky CTA and
// the stacked enquiry form). heading-order stays off as in the W2 shell spec: the footer's <h4> headings.
for (const target of TARGETS) {
  for (const scheme of SCHEMES) {
    test(`${target.route} ${scheme} is axe clean`, async ({ browser, baseURL }) => {
      // Two full-page loads and two axe passes: the default 30s is too tight once 47 pages share the server.
      test.setTimeout(60_000);
      const context = await browser.newContext({ baseURL, colorScheme: scheme });
      await answerCookieNotice(context, baseURL);
      const page = await context.newPage();
      for (const width of [1440, 390]) {
        await page.setViewportSize({ width, height: VIEWPORT_HEIGHT });
        await page.goto(target.route, { waitUntil: "networkidle" });
        await settlePage(page);
        const { violations } = await new AxeBuilder({ page }).disableRules(["heading-order"]).analyze();
        expect(
          violations.map((v) => `${width}px ${v.id}: ${v.nodes.map((n) => n.target.join(" ")).join(", ")}`),
        ).toEqual([]);
      }
      await context.close();
    });
  }
}
