import path from "node:path";
import { pathToFileURL } from "node:url";
import { expect, test } from "@playwright/test";
import { answerCookieNotice } from "../shell/targets";
import { type State, stateShot } from "./states";
import { MASK, REFERENCE_DIR, SCHEMES, settlePage, VIEWPORT_HEIGHT, WIDTHS } from "./targets";

const SHOTS = path.join(import.meta.dirname, "..", "__screenshots__");

/** Baselines: the reference page's <main> after the state's actions. */
export function referenceStateShots(states: State[]): void {
  for (const state of states) {
    for (const width of WIDTHS) {
      for (const scheme of SCHEMES) {
        test(`reference state ${state.name} ${width} ${scheme}`, async ({ browser }) => {
          const context = await browser.newContext({ viewport: { width, height: VIEWPORT_HEIGHT }, colorScheme: scheme });
          await answerCookieNotice(context);
          const page = await context.newPage();
          const [file, query = ""] = state.reference.split("?");
          const url = pathToFileURL(path.join(REFERENCE_DIR, file!)).href + (query ? `?${query}` : "");
          await page.goto(url, { waitUntil: "networkidle" });
          await settlePage(page);
          await state.act(page, "reference");
          await page.locator("main").screenshot({
            path: path.join(SHOTS, stateShot(state, width, scheme)),
            animations: "disabled",
            mask: MASK.map((s) => page.locator(s)),
          });
          await context.close();
        });
      }
    }
  }
}

/** The app's <main> after the same actions, within 1% of the reference shot. */
export function appStateShots(states: State[]): void {
  for (const state of states) {
    for (const width of WIDTHS) {
      for (const scheme of SCHEMES) {
        test(`state ${state.name} ${width} ${scheme} matches the reference`, async ({ browser, baseURL }) => {
          const context = await browser.newContext({ baseURL, viewport: { width, height: VIEWPORT_HEIGHT }, colorScheme: scheme });
          await answerCookieNotice(context, baseURL);
          const page = await context.newPage();
          await page.goto(state.route, { waitUntil: "networkidle" });
          await settlePage(page);
          await state.act(page, "app");
          await expect(page.locator("main")).toHaveScreenshot(stateShot(state, width, scheme), {
            mask: MASK.map((s) => page.locator(s)),
          });
          await context.close();
        });
      }
    }
  }
}
