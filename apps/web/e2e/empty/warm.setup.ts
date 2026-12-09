import { expect, test } from "@playwright/test";

// As e2e/contact/warm.setup.ts: compile the list routes one at a time before the parallel shots, so no
// shot waits on next dev's first compile.
for (const route of ["/case-studies", "/insights"]) {
  test(`compile ${route}`, async ({ request }) => {
    test.setTimeout(120_000);
    await expect(async () => {
      expect((await request.get(route)).status()).toBe(200);
    }).toPass({ timeout: 110_000 });
  });
}
