import { expect, test } from "@playwright/test";
import { cms, fetchPage, pageHas, publishSettings, settingsTab, untilLive, visitor } from "./support";

// Site settings published in the CMS reach every page in under 60 s: maintenance mode (FR-C15, FR-W13)
// and the analytics tag held back until the visitor consents (FR-W08, NFR-08). Both put the settings
// back as they were.

test("maintenance mode replaces the site in under 60 s and lifts again", async ({ browser }) => {
  const { context, page } = await cms(browser);
  const message = `Back shortly: integration check ${Date.now()}.`;
  await settingsTab(page, "status");
  const toggle = page.locator("#st-maint");
  expect(await toggle.getAttribute("aria-checked")).toBe("false");

  try {
    await toggle.click();
    await page.getByRole("button", { name: "Turn on", exact: true }).click();
    await page.locator("#st-mmsg").fill(message);
    await publishSettings(page);

    await untilLive(Date.now(), async () => {
      const res = await fetchPage("/services");
      return res.status === 503 && (await res.text()).includes(message);
    });
  } finally {
    await settingsTab(page, "status");
    if ((await page.locator("#st-maint").getAttribute("aria-checked")) === "true") {
      await page.locator("#st-maint").click();
      await publishSettings(page);
    }
    await untilLive(Date.now(), async () => (await fetchPage("/services")).status === 200);
    await context.close();
  }
});

test("the analytics tag loads only after the visitor accepts cookies", async ({ browser }) => {
  const { context, page } = await cms(browser);
  const tag = "G-E2EINTEG1";
  await settingsTab(page, "integr");
  const field = page.locator("#in-ga");
  const original = await field.inputValue();

  try {
    await field.fill(tag);
    await publishSettings(page);
    await untilLive(Date.now(), () => pageHas("/", tag));

    // A visitor who has not answered: the notice shows, and nothing from Google loads or sets a cookie.
    const fresh = await browser.newContext({ baseURL: process.env.WEB_URL });
    const visit = await fresh.newPage();
    const requests: string[] = [];
    await visit.route(/googletagmanager\.com|google-analytics\.com/, (route) => {
      requests.push(route.request().url());
      return route.fulfill({ status: 200, contentType: "text/javascript", body: "" });
    });
    await visit.goto("/", { waitUntil: "networkidle" });
    expect(requests).toEqual([]);
    expect((await fresh.cookies()).filter((c) => c.name.startsWith("_ga"))).toEqual([]);

    await visit.getByRole("region", { name: "Cookie notice" }).getByRole("button", { name: "Accept" }).click();
    await expect.poll(() => requests.some((url) => url.includes(`id=${tag}`))).toBe(true);
    await fresh.close();

    // Rejected stays clean.
    const rejected = await visitor(browser);
    const seen: string[] = [];
    await rejected.page.route(/googletagmanager\.com/, (route) => {
      seen.push(route.request().url());
      return route.fulfill({ status: 200, contentType: "text/javascript", body: "" });
    });
    await rejected.page.goto("/", { waitUntil: "networkidle" });
    expect(seen).toEqual([]);
    await rejected.context.close();
  } finally {
    await settingsTab(page, "integr");
    await page.locator("#in-ga").fill(original);
    await publishSettings(page);
    await untilLive(Date.now(), async () => !(await pageHas("/", tag)));
    await context.close();
  }
});
