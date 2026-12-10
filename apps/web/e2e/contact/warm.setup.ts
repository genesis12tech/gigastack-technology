import { expect, test } from "@playwright/test";
import { SUB_SERVICE } from "./turnstile-fake";

// next dev compiles a route on its first request. Compiling the enquiry routes one at a time before the
// parallel specs start keeps them clear of first-compile latency and of Turbopack's manifest renames
// racing on Windows (EPERM), which otherwise fail whichever spec reaches a cold route first.
for (const route of ["/contact", "/contact/thank-you", SUB_SERVICE]) {
  test(`compile ${route}`, async ({ request }) => {
    test.setTimeout(120_000);
    await expect(async () => {
      expect((await request.get(route)).status()).toBe(200);
    }).toPass({ timeout: 110_000 });
  });
}
