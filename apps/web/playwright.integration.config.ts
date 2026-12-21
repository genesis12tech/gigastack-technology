import { defineConfig, devices } from "@playwright/test";

/**
 * I1 end to end against a real CMS and a production build of the website: publish, unpublish, slug
 * change, enquiry, maintenance mode and consent (PRD I1 step 2, NFR-03, NFR-08). Nothing is mocked.
 *
 *   WEB_URL            the website, e.g. https://staging.gigastacktechnology.in
 *   CMS_URL            the CMS, e.g. https://cms-staging.gigastacktechnology.in
 *   CMS_E2E_EMAIL      an Administrator kept for these tests (staging only)
 *   CMS_E2E_PASSWORD
 *
 * The tests change live content and settings and put them back, so they run one at a time, and never
 * against production: the website must run Cloudflare's Turnstile test keys (docs/deploy-hostinger.md).
 */
const WEB_URL = process.env.WEB_URL ?? "";
const CMS_URL = process.env.CMS_URL ?? "";

for (const [name, value] of Object.entries({ WEB_URL, CMS_URL, CMS_E2E_EMAIL: process.env.CMS_E2E_EMAIL, CMS_E2E_PASSWORD: process.env.CMS_E2E_PASSWORD })) {
  if (!value) throw new Error(`${name} must be set for the integration suite`);
}
if (/^https?:\/\/(www\.)?gigastacktechnology\.in\/?$/.test(WEB_URL) || /\/\/cms\.gigastacktechnology\.in/.test(CMS_URL)) {
  throw new Error("The integration suite changes content; it never runs against production.");
}

export default defineConfig({
  testDir: "e2e/integration",
  fullyParallel: false,
  workers: 1,
  forbidOnly: !!process.env.CI,
  retries: 0,
  // A publish may take up to 60 s to reach the site, and the enquiry test waits for the queue.
  timeout: 300_000,
  reporter: process.env.CI ? "github" : "list",
  use: { ...devices["Desktop Chrome"], baseURL: WEB_URL, trace: "retain-on-failure" },
  projects: [
    { name: "cms-sign-in", testMatch: /sign-in\.setup\.ts$/ },
    { name: "integration", testMatch: /\.spec\.ts$/, dependencies: ["cms-sign-in"] },
  ],
});
