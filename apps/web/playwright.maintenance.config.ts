import { defineConfig, devices } from "@playwright/test";

const PORT = 3001;
const MOCK = "http://localhost:4010";
const STUB = "http://localhost:4011";

/**
 * Maintenance mode (FR-W10) end to end. Its own run (pnpm test:e2e runs it after playwright.config.ts)
 * because it needs a different CMS, one in maintenance mode (e2e/maintenance/cms-stub.ts), and a
 * production build: only `next start` has a preview mode id, and it is what serves the 503.
 */
export default defineConfig({
  testDir: "e2e/maintenance",
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: 0,
  reporter: process.env.CI ? "github" : "list",
  use: { ...devices["Desktop Chrome"], baseURL: `http://localhost:${PORT}` },
  webServer: [
    {
      command: "pnpm --dir ../.. contracts:mock",
      url: `${MOCK}/health`,
      reuseExistingServer: !process.env.CI,
      timeout: 120_000,
    },
    {
      command: `node e2e/maintenance/cms-stub.ts 4011 ${MOCK}`,
      url: `${STUB}/health`,
      reuseExistingServer: false,
      timeout: 30_000,
    },
    {
      command: `pnpm exec next build && pnpm exec next start --port ${PORT}`,
      url: `http://localhost:${PORT}/favicon.ico`,
      env: { CMS_API_URL: STUB, CMS_API_READ_TOKEN: "mock", CMS_API_MOCK: "1" },
      reuseExistingServer: false,
      timeout: 600_000,
    },
  ],
});
