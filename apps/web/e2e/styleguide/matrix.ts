import type { Page } from "@playwright/test";

/** The gate's sizes and themes (docs/prd.md W1: 1440 and 390, light and dark). */
export const MATRIX = [1440, 390].flatMap((width) =>
  (["light", "dark"] as const).map((scheme) => ({ width, scheme, name: `styleguide-${width}-${scheme}.png` })),
);

export const VIEWPORT_HEIGHT = 900;

/** Waits for web fonts and hides the Next.js dev indicator, which is not part of the page. */
export async function settle(page: Page): Promise<void> {
  await page.addStyleTag({ content: "nextjs-portal{display:none!important}" });
  await page.evaluate(() => document.fonts.ready);
}
