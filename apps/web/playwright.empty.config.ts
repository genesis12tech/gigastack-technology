import { defineConfig, devices } from "@playwright/test";

const PORT = 3002;
const MOCK = "http://localhost:4010";
const STUB = "http://localhost:4013";

/**
 * The designed empty states (FR-W05) end to end: /case-studies and /insights when the CMS publishes
 * nothing. Its own run (pnpm test:e2e runs it after playwright.config.ts) because it needs a CMS whose
 * lists are empty: e2e/support/cms-stub.ts --empty.
 */
export default defineConfig({
  testDir: "e2e/empty",
  snapshotPathTemplate: "{testDir}/../__screenshots__/{arg}{ext}",
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: 0,
  reporter: process.env.CI ? "github" : "list",
  use: { ...devices["Desktop Chrome"], baseURL: `http://localhost:${PORT}` },
  expect: { toHaveScreenshot: { maxDiffPixelRatio: 0.01, animations: "disabled" } },
  projects: [
    { name: "empty-reference", testMatch: /reference\.spec\.ts/ },
    { name: "empty-warm", testMatch: /warm\.setup\.ts/, fullyParallel: false },
    { name: "empty", testMatch: /visual\.spec\.ts/, dependencies: ["empty-reference", "empty-warm"] },
  ],
  webServer: [
    {
      command: "pnpm --dir ../.. contracts:mock",
      url: `${MOCK}/health`,
      reuseExistingServer: !process.env.CI,
      timeout: 120_000,
    },
    {
      command: `node e2e/support/cms-stub.ts 4013 ${MOCK} --empty`,
      url: `${STUB}/__enquiries`,
      reuseExistingServer: false,
      timeout: 30_000,
    },
    {
      command: `pnpm exec next dev --port ${PORT}`,
      url: `http://localhost:${PORT}/case-studies`,
      env: { CMS_API_URL: STUB, CMS_API_READ_TOKEN: "mock", CMS_API_MOCK: "1" },
      reuseExistingServer: false,
      timeout: 180_000,
    },
  ],
});
