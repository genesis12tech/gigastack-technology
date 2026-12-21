import { expect, type Page, test } from "@playwright/test";
import { cms, CMS_URL, fetchPage, untilLive } from "./support";

// Changing a published slug keeps the old address working with a 301 (FR-C05, FR-W12), on the
// website, in under 60 s.

/** Publishes a new slug and waits for the CMS to answer the publish (Livewire's POST). */
async function moveSlug(page: Page, from: string, to: string): Promise<void> {
  await page.goto(`${CMS_URL}/insights/${from}`);
  // The editable Slug field; the SEO panel repeats the address read-only under the same id.
  await page.locator('input#f-slug[wire\\:model="form.slug"]').fill(to);
  await page.locator("#publish").click();
  const published = page.waitForResponse((res) => res.url().includes("/livewire") && res.request().method() === "POST", { timeout: 60_000 });
  await page.locator('[aria-labelledby="publish-title"] .dialog-actions button:last-child').click();
  expect((await published).ok()).toBe(true);
}

/** Whether the CMS has the insight at this slug (its editor opens). */
async function cmsHas(page: Page, slug: string): Promise<boolean> {
  const res = await page.goto(`${CMS_URL}/insights/${slug}`);
  return res?.status() === 200;
}

function location(res: Response): string {
  return new URL(res.headers.get("location") ?? "", "http://x").pathname;
}

test("a published slug change answers the old address with a 301 to the new one", async ({ browser }) => {
  const { context, page } = await cms(browser);
  const slug = "service-pages";
  const moved = `${slug}-e2e`;

  try {
    await moveSlug(page, slug, moved);
    const took = await untilLive(Date.now(), async () => {
      const res = await fetchPage(`/insights/${slug}`);
      return res.status === 301 && location(res) === `/insights/${moved}`;
    });
    test.info().annotations.push({ type: "slug change → 301", description: `${(took / 1000).toFixed(1)} s` });
    expect((await fetchPage(`/insights/${moved}`)).status).toBe(200);
  } finally {
    if (await cmsHas(page, moved)) {
      await moveSlug(page, moved, slug);
      await untilLive(Date.now(), async () => (await fetchPage(`/insights/${slug}`)).status === 200);
      // The detour address keeps pointing home, so a link shared meanwhile still works.
      const back = await fetchPage(`/insights/${moved}`);
      expect(back.status).toBe(301);
      expect(location(back)).toBe(`/insights/${slug}`);
    }
    await context.close();
  }
});
