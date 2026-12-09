import { defineConfig, devices } from "@playwright/test";

const PORT = 3000;
/** The Prism mock serving the contract fixtures (pnpm contracts:mock): the shell needs /settings and /navigation. */
const MOCK = "http://localhost:4010";

/**
 * e2e and visual diff (apps/web/CLAUDE.md). The `reference` project screenshots specimens built from
 * reference/website into e2e/__screenshots__; projects that depend on it compare the app against those
 * images. Screenshots are regenerated every run and not committed.
 */
export default defineConfig({
  testDir: "e2e",
  snapshotPathTemplate: "{testDir}/__screenshots__/{arg}{ext}",
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: 0,
  reporter: process.env.CI ? "github" : "list",
  use: { ...devices["Desktop Chrome"], baseURL: `http://localhost:${PORT}` },
  expect: { toHaveScreenshot: { maxDiffPixelRatio: 0.01, animations: "disabled" } },
  projects: [
    { name: "reference", testMatch: /reference\.spec\.ts/ },
    { name: "styleguide", testMatch: /styleguide\.spec\.ts/, dependencies: ["reference"] },
    // e2e/shell/*.spec.ts other than its reference.spec.ts.
    { name: "shell", testMatch: /shell[\\/](?!reference\.)[^\\/]+\.spec\.ts$/, dependencies: ["reference"] },
    // e2e/pages/*.spec.ts (W3) other than its reference.spec.ts.
    { name: "pages", testMatch: /pages[\\/](?!reference\.)[^\\/]+\.spec\.ts$/, dependencies: ["reference"] },
  ],
  webServer: [
    {
      command: "pnpm --dir ../.. contracts:mock",
      // Prism answers 401 without a token, which counts as ready.
      url: `${MOCK}/health`,
      reuseExistingServer: !process.env.CI,
      timeout: 120_000,
    },
    {
      // /styleguide is dev-only.
      command: `pnpm exec next dev --port ${PORT}`,
      url: `http://localhost:${PORT}/styleguide`,
      env: { CMS_API_URL: MOCK, CMS_API_READ_TOKEN: "mock", CMS_API_MOCK: "1" },
      reuseExistingServer: !process.env.CI,
      timeout: 180_000,
    },
  ],
});
