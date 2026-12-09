import { defineConfig, devices } from "@playwright/test";

const PORT = 3000;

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
  ],
  webServer: {
    // /styleguide is dev-only.
    command: `pnpm exec next dev --port ${PORT}`,
    url: `http://localhost:${PORT}/styleguide`,
    reuseExistingServer: !process.env.CI,
    timeout: 180_000,
  },
});
