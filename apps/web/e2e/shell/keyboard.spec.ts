import { expect, test, type Page } from "@playwright/test";
import { answerCookieNotice, settle } from "./targets";

// W2 gate: a keyboard pass of the skip link, the Services mega menu, the mobile drawer and the cookie notice.

const focused = (page: Page) => page.evaluate(() => {
  const el = document.activeElement as HTMLElement | null;
  return el ? (el.getAttribute("aria-label") ?? el.textContent ?? "").trim() : "";
});

test.describe("desktop", () => {
  test.use({ viewport: { width: 1440, height: 900 } });

  test.beforeEach(async ({ context, baseURL, page }) => {
    await answerCookieNotice(context, baseURL);
    await page.goto("/", { waitUntil: "networkidle" });
    await settle(page);
  });

  test("the skip link is first, shows on focus and moves to main", async ({ page }) => {
    await page.keyboard.press("Tab");
    const skip = page.getByRole("link", { name: "Skip to content" });
    await expect(skip).toBeFocused();
    expect((await skip.boundingBox())!.y).toBeGreaterThanOrEqual(0);
    await page.keyboard.press("Enter");
    await expect(page).toHaveURL(/#main$/);
  });

  test("the Services menu opens, is walked and closes from the keyboard", async ({ page }) => {
    const trigger = page.getByRole("button", { name: "Services" });
    const menu = page.getByRole("region", { name: "Services" });
    await page.keyboard.press("Tab"); // skip link
    await page.keyboard.press("Tab"); // logo
    await page.keyboard.press("Tab");
    await expect(trigger).toBeFocused();
    await expect(trigger).toHaveAttribute("aria-expanded", "false");
    await expect(menu).toBeHidden();

    await page.keyboard.press("Enter");
    await expect(trigger).toHaveAttribute("aria-expanded", "true");
    await expect(menu).toBeVisible();

    // ArrowDown enters the panel at the first pillar; Tab walks its links in menu order.
    await page.keyboard.press("ArrowDown");
    await expect.poll(() => focused(page)).toContain("Web Design");
    await page.keyboard.press("Tab");
    await expect.poll(() => focused(page)).toBe("UX research & site map");

    // Escape closes it and returns focus to the trigger.
    await page.keyboard.press("Escape");
    await expect(menu).toBeHidden();
    await expect(trigger).toBeFocused();

    // Tab from the open trigger goes into the panel; Shift+Tab back out closes it.
    await page.keyboard.press("Enter");
    await expect(menu).toBeVisible();
    await page.keyboard.press("Tab");
    await expect.poll(() => focused(page)).toContain("Web Design");
    await page.keyboard.press("Shift+Tab");
    await page.keyboard.press("Shift+Tab");
    await expect(menu).toBeHidden();
  });

  test("the menu lists the 5 pillars and 27 sub-services in menu order", async ({ page }) => {
    const menu = page.getByRole("region", { name: "Services", includeHidden: true });
    const titles = await menu.locator("strong").allTextContents();
    expect(titles).toEqual(["Web Design", "Web Development", "Digital Marketing", "Branding", "Mobile App Development"]);
    expect(await menu.locator("ul a").count()).toBe(27);
  });
});

test.describe("phone", () => {
  test.use({ viewport: { width: 390, height: 844 } });

  test("the drawer opens on the close button, traps Tab and closes back to the menu button", async ({ context, baseURL, page }) => {
    await answerCookieNotice(context, baseURL);
    await page.goto("/", { waitUntil: "networkidle" });
    await settle(page);

    const open = page.getByRole("button", { name: "Open menu" });
    await expect(open).toHaveAttribute("aria-haspopup", "dialog");
    await expect(open).toHaveAttribute("aria-expanded", "false");
    await open.focus();
    await page.keyboard.press("Enter");
    const drawer = page.getByRole("dialog", { name: "Menu" });
    await expect(drawer).toBeVisible();
    await expect(page.getByRole("button", { name: "Close menu" })).toBeFocused();
    // The page behind the open drawer is aria-hidden, so the trigger is read by its label here.
    const trigger = page.locator("button[aria-label=\"Open menu\"]");
    await expect(trigger).toHaveAttribute("aria-expanded", "true");
    expect(await drawer.getAttribute("id")).toBe(await trigger.getAttribute("aria-controls"));

    // Shift+Tab from the first control wraps to the last (focus stays in the drawer).
    await page.keyboard.press("Shift+Tab");
    await page.keyboard.press("Shift+Tab");
    expect(await drawer.evaluate((d) => d.contains(document.activeElement))).toBe(true);
    for (let i = 0; i < 20; i++) await page.keyboard.press("Tab");
    expect(await drawer.evaluate((d) => d.contains(document.activeElement))).toBe(true);

    // The Services group collapses and expands.
    const services = drawer.getByRole("button", { name: "Services" });
    await expect(services).toHaveAttribute("aria-expanded", "true");
    await services.focus();
    await page.keyboard.press("Enter");
    await expect(services).toHaveAttribute("aria-expanded", "false");
    await expect(drawer.getByRole("link", { name: "All services" })).toBeHidden();

    await page.keyboard.press("Escape");
    await expect(drawer).toBeHidden();
    await expect(open).toBeFocused();
    await expect(open).toHaveAttribute("aria-expanded", "false");
  });
});

test.describe("cookie notice", () => {
  test.use({ viewport: { width: 1440, height: 900 } });

  test("is answered from the keyboard, stored for 180 days and reopened from the footer", async ({ context, page }) => {
    await page.goto("/", { waitUntil: "networkidle" });
    await settle(page);
    const notice = page.getByRole("region", { name: "Cookie notice" });
    await expect(notice).toBeVisible();

    // It is the last thing in the tab order, as in the reference: Shift+Tab from the top reaches Accept.
    await page.locator("body").focus();
    await page.keyboard.press("Shift+Tab");
    await expect(page.getByRole("button", { name: "Accept" })).toBeFocused();
    await page.keyboard.press("Enter");
    await expect(notice).toBeHidden();

    const consent = (await context.cookies()).find((c) => c.name === "gs_consent")!;
    expect(consent.value).toBe("analytics:1|marketing:0");
    const days = (consent.expires - Date.now() / 1000) / 86400;
    expect(days).toBeGreaterThan(179.9);
    expect(days).toBeLessThanOrEqual(180);

    const reopen = page.getByRole("button", { name: "Cookie settings" }).filter({ visible: true });
    await reopen.focus();
    await page.keyboard.press("Enter");
    await expect(notice).toBeVisible();
    await expect(page.getByRole("button", { name: "Accept" })).toBeFocused();
    await page.keyboard.press("Shift+Tab");
    await expect(page.getByRole("button", { name: "Reject" })).toBeFocused();
    await page.keyboard.press("Space");
    await expect(notice).toBeHidden();
    expect((await context.cookies()).find((c) => c.name === "gs_consent")!.value).toBe("analytics:0|marketing:0");

    // "load", not "networkidle": a production build keeps some prefetch bodies unread after a reload (I1).
    // The notice is client-only, so wait for hydration (React has claimed the footer button) and a frame
    // for its mount effect, or "hidden" would pass before the stored choice was ever read.
    await page.reload({ waitUntil: "load" });
    await reopen.evaluate((el) => new Promise<void>((done) => {
      const tick = () => Object.keys(el).some((k) => k.startsWith("__reactFiber"))
        ? requestAnimationFrame(() => setTimeout(done, 0)) : setTimeout(tick, 20);
      tick();
    }));
    await expect(notice).toBeHidden();
  });

  test("no analytics or marketing request goes out before consent (NFR-08)", async ({ page }) => {
    const tracked: string[] = [];
    page.on("request", (r) => {
      if (/googletagmanager|google-analytics|facebook\.net|facebook\.com\/tr/.test(r.url())) tracked.push(r.url());
    });
    await page.goto("/", { waitUntil: "networkidle" });
    await expect(page.getByRole("region", { name: "Cookie notice" })).toBeVisible();
    expect(tracked).toEqual([]);
    expect((await page.context().cookies()).map((c) => c.name)).not.toContain("_ga");
  });
});
