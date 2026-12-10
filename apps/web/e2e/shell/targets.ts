import path from "node:path";
import type { BrowserContext, Locator, Page } from "@playwright/test";
import { fakeTurnstile } from "../contact/turnstile-fake";

/**
 * The W2 visual gate: header and footer (plus the CTA band, cookie notice, mega menu and drawer) at
 * 1440, 768 and 390, light and dark, against reference/website's home page. The same selectors find
 * each part in the reference and in the app, so both screenshots cover the same element.
 */
export const REFERENCE_HOME = path.join(
  import.meta.dirname, "..", "..", "..", "..", "reference", "website", "gigastack-technology-home.html",
);
export const VIEWPORT_HEIGHT = 900;
export const SCHEMES = ["light", "dark"] as const;
export const WIDTHS = [1440, 768, 390] as const;

export type Part = "header" | "footer" | "cta-band" | "cookie-notice" | "mega-menu" | "drawer";

export type Shot = { part: Part; width: (typeof WIDTHS)[number]; scheme: (typeof SCHEMES)[number]; name: string };

/** The parts each width has: the mega menu from 1100px, the drawer below. */
export const SHOTS: Shot[] = WIDTHS.flatMap((width) =>
  SCHEMES.flatMap((scheme) =>
    (["header", "footer", "cta-band", "cookie-notice", width >= 1100 ? "mega-menu" : "drawer"] as const).map((part) => ({
      part,
      width,
      scheme,
      name: `shell-${part}-${width}-${scheme}.png`,
    })),
  ),
);

/**
 * A visitor who has already answered the cookie notice, in the reference (localStorage) or the app
 * (gs_consent). The context also gets the stand-in Turnstile (W4): the e2e dev server has a site key, and
 * no run should reach Cloudflare. A spec that routes its own fakeTurnstile afterwards takes precedence.
 */
export async function answerCookieNotice(context: BrowserContext, baseURL?: string): Promise<void> {
  await fakeTurnstile(context);
  await context.addInitScript(() => {
    try {
      localStorage.setItem("gigastack-technology-cookie-consent", "rejected");
    } catch {}
  });
  if (baseURL) await context.addCookies([{ name: "gs_consent", value: "analytics:0|marketing:0", url: baseURL }]);
}

/** Hides what is not part of the design (the dev indicator, the reference's "All pages" pill) and waits for fonts. */
export async function settle(page: Page): Promise<void> {
  await page.addStyleTag({ content: "nextjs-portal,.gigastack-technology-demo-pill{display:none!important}" });
  await page.evaluate(() => document.fonts.ready);
}

/**
 * Opens the part if it needs opening, and returns it. The footer and the CTA band are screenshot with
 * the page content above them hidden (in both pages alike): an element at a fractional page offset
 * rounds to a screenshot one pixel taller or shorter, and the app's placeholder home page is not the
 * reference's home page.
 */
export async function locate(page: Page, part: Part): Promise<Locator> {
  switch (part) {
    case "header":
      return page.locator("header").first();
    case "footer":
      await page.addStyleTag({ content: "main{display:none!important}" });
      return page.locator("footer").filter({ visible: true });
    case "cta-band":
      await page.addStyleTag({ content: "main>:not(#contact){display:none!important}" });
      return page.locator("#contact");
    case "cookie-notice":
      return page.getByRole("region", { name: "Cookie notice" });
    case "mega-menu": {
      await page.locator("header").getByText("Services", { exact: true }).first().hover();
      const menu = page.getByRole("region", { name: "Services" });
      await menu.waitFor({ state: "visible" });
      return menu;
    }
    case "drawer": {
      await page.getByRole("button", { name: "Open menu" }).click();
      const drawer = page.getByRole("dialog", { name: "Menu" });
      await drawer.waitFor({ state: "visible" });
      return drawer;
    }
  }
}
