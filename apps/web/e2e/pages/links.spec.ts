import { expect, test } from "@playwright/test";
import { answerCookieNotice } from "../shell/targets";
import { TARGETS } from "./targets";

/**
 * Routes later phases build. Links to them are expected to 404 until then; each entry names its phase.
 * Remove an entry when its route lands, and the crawler then requires 200 from it.
 */
export const PENDING_W4: { prefix: string; phase: string }[] = [
  { prefix: "/contact", phase: "W4" },
  { prefix: "/case-studies", phase: "W4" },
  { prefix: "/insights", phase: "W4" },
];

const under = (prefix: string, path: string) =>
  path === prefix || path.startsWith(`${prefix}/`) || path.startsWith(`${prefix}?`);
const pending = (path: string) => PENDING_W4.some(({ prefix }) => under(prefix, path));

// W3 gate: every internal link on the 37 pages answers 200, and every in-page #anchor has its target.
test("internal links on the W3 pages resolve", async ({ browser, baseURL }) => {
  test.setTimeout(600_000);
  const context = await browser.newContext({ baseURL });
  await answerCookieNotice(context, baseURL);
  const page = await context.newPage();
  const links = new Map<string, string>();
  const missingAnchors: string[] = [];

  for (const target of TARGETS) {
    await page.goto(target.route, { waitUntil: "networkidle" });
    const found = await page.evaluate(() => {
      const origin = location.origin;
      const hrefs = [...document.querySelectorAll<HTMLAnchorElement>("a[href]")].map((a) => a.href);
      const anchors = hrefs
        .map((href) => new URL(href))
        .filter((u) => u.origin === origin && u.pathname === location.pathname && u.hash.length > 1)
        .map((u) => decodeURIComponent(u.hash.slice(1)))
        .filter((id) => !document.getElementById(id));
      return { hrefs: hrefs.filter((href) => new URL(href).origin === origin), anchors };
    });
    for (const href of found.hrefs) {
      const url = new URL(href);
      const path = `${url.pathname}${url.search}`;
      if (!links.has(path)) links.set(path, target.route);
    }
    for (const id of found.anchors) missingAnchors.push(`${target.route}#${id}`);
  }

  const failures: string[] = [];
  for (const [path, from] of links) {
    if (pending(path)) continue;
    const response = await page.request.get(path, { maxRedirects: 0 });
    if (response.status() !== 200) failures.push(`${path} → ${response.status()} (first seen on ${from})`);
  }
  await context.close();

  expect(missingAnchors).toEqual([]);
  expect(failures).toEqual([]);
  // Every pending entry is still used, so the list shrinks as routes land.
  for (const { prefix } of PENDING_W4) {
    expect([...links.keys()].some((path) => under(prefix, path)), `${prefix} is still linked`).toBe(true);
  }
});
