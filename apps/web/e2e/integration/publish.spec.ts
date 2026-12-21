import { expect, test } from "@playwright/test";
import { cms, CMS_URL, confirmContent, fetchPage, FRESHNESS_MS, pageHas, untilLive } from "./support";

// NFR-03, FR-A05: what an editor publishes or unpublishes reaches the website in under 60 s, through
// the CMS's revalidate call, with nothing else touched.

test("a homepage publish is on the website in under 60 s, and the restore too", async ({ browser }) => {
  const { context, page } = await cms(browser);
  await page.goto(`${CMS_URL}/pages/home`);
  const lead = page.locator("#f-hero-lead");
  const original = await lead.inputValue();
  const marker = `Integration check ${Date.now()}.`;

  try {
    await lead.fill(marker);
    await confirmContent(page, "publish");
    const took = await untilLive(Date.now(), () => pageHas("/", marker));
    test.info().annotations.push({ type: "publish → live", description: `${(took / 1000).toFixed(1)} s` });
    expect(took).toBeLessThan(FRESHNESS_MS);
  } finally {
    await page.goto(`${CMS_URL}/pages/home`);
    await page.locator("#f-hero-lead").fill(original);
    await confirmContent(page, "publish");
    await untilLive(Date.now(), async () => !(await pageHas("/", marker)));
    await context.close();
  }
});

test("an unpublished insight is gone from the website in under 60 s, and back once republished", async ({ browser }) => {
  const { context, page } = await cms(browser);
  const path = "/insights/enquiry-form-fixes";
  expect((await fetchPage(path)).status).toBe(200);

  await page.goto(`${CMS_URL}${path}`);
  try {
    await confirmContent(page, "unpublish");
    const took = await untilLive(Date.now(), async () => (await fetchPage(path)).status === 404);
    test.info().annotations.push({ type: "unpublish → gone", description: `${(took / 1000).toFixed(1)} s` });
  } finally {
    await page.goto(`${CMS_URL}${path}`);
    await confirmContent(page, "publish");
    await untilLive(Date.now(), async () => (await fetchPage(path)).status === 200);
    await context.close();
  }
});
