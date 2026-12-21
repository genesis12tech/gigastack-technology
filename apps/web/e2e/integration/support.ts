import path from "node:path";
import { type Browser, type BrowserContext, expect, type Page } from "@playwright/test";

export const CMS_URL = (process.env.CMS_URL ?? "").replace(/\/$/, "");
export const WEB_URL = (process.env.WEB_URL ?? "").replace(/\/$/, "");
export const CMS_STATE = path.join(import.meta.dirname, "../../test-results/.cms-session.json");

/** NFR-03: a publish reaches the live site in under 60 s. */
export const FRESHNESS_MS = 60_000;

/** A page of the CMS admin, signed in as the e2e Administrator (sign-in.setup.ts). */
export async function cms(browser: Browser): Promise<{ context: BrowserContext; page: Page }> {
  const context = await browser.newContext({ storageState: CMS_STATE, viewport: { width: 1440, height: 1024 } });
  return { context, page: await context.newPage() };
}

/** A visitor who has answered the cookie notice (rejected), so the banner does not cover the page. */
export async function visitor(browser: Browser, consent = "analytics:0|marketing:0"): Promise<{ context: BrowserContext; page: Page }> {
  const context = await browser.newContext({ baseURL: WEB_URL });
  await context.addCookies([{ name: "gs_consent", value: consent, url: WEB_URL }]);
  return { context, page: await context.newPage() };
}

/**
 * Polls the website until `check` passes, as a visitor would by reloading, and returns how long that
 * took. Fails once FRESHNESS_MS has passed since `since`.
 */
export async function untilLive(since: number, check: () => Promise<boolean>): Promise<number> {
  for (;;) {
    if (await check().catch(() => false)) return Date.now() - since;
    if (Date.now() - since > FRESHNESS_MS) throw new Error(`Not live after ${FRESHNESS_MS / 1000} s`);
    await new Promise((resolve) => setTimeout(resolve, 2_000));
  }
}

/** GET on the website without following redirects; the body only when asked. */
export async function fetchPage(pathname: string): Promise<Response> {
  return fetch(`${WEB_URL}${pathname}`, { redirect: "manual", cache: "no-store", headers: { "cache-control": "no-cache" } });
}

export async function pageHas(pathname: string, text: string): Promise<boolean> {
  const res = await fetchPage(pathname);
  return res.status === 200 && (await res.text()).includes(text);
}

/** Confirms a content editor's Publish or Unpublish dialog (reference publish-confirm, unpublish-confirm). */
export async function confirmContent(page: Page, action: "publish" | "unpublish"): Promise<void> {
  await page.locator(`#${action}`).click();
  await page.locator(`[aria-labelledby="${action}-title"] .dialog-actions button:last-child`).click();
  await expect(page.getByText(action === "publish" ? /^Published\./ : /^Unpublished\./).first()).toBeVisible({ timeout: 30_000 });
}

/** Publishes the Site settings draft through its confirm dialog. */
export async function publishSettings(page: Page): Promise<void> {
  await page.locator("#publish").click();
  await page.getByRole("button", { name: /^Publish v\d+$/ }).click();
  await expect(page.getByText(/^Published v\d+\. The website updates within a minute\./)).toBeVisible({ timeout: 30_000 });
}

/** Opens a Site settings tab (the editor follows the URL hash). */
export async function settingsTab(page: Page, tab: "status" | "integr"): Promise<void> {
  await page.goto(`${CMS_URL}/settings#${tab}`);
  await expect(page.locator(`#sec-${tab}`)).toBeVisible();
}
