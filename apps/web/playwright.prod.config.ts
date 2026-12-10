import { defineConfig, devices } from "@playwright/test";

const PORT = 3002;
const MOCK = "http://localhost:4010";
const STUB = "http://localhost:4013";
export const REVALIDATE_SECRET = "e2e-secret";
export const STUB_URL = STUB;

/**
 * W5 end to end against a production build (`next start`): revalidation, draft preview, security
 * headers, the SEO head on every route and custom scripts. Its own CMS stub (e2e/support/cms-stub.ts),
 * whose /__override changes answers, so one worker: the overrides are shared by every test.
 */
export default defineConfig({
  testDir: "e2e/prod",
  fullyParallel: false,
  workers: 1,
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
      command: `node e2e/support/cms-stub.ts 4013 ${MOCK}`,
      url: `${STUB}/__enquiries`,
      reuseExistingServer: false,
      timeout: 30_000,
    },
    {
      command: `pnpm exec next build && pnpm exec next start --port ${PORT}`,
      url: `http://localhost:${PORT}/favicon.ico`,
      env: {
        CMS_API_URL: STUB,
        CMS_API_READ_TOKEN: "mock",
        CMS_API_ENQUIRY_TOKEN: "mock",
        CMS_API_MOCK: "1",
        SITE_ENV: "production",
        SITE_URL: `http://localhost:${PORT}`,
        REVALIDATE_SECRET,
        NEXT_PUBLIC_TURNSTILE_SITE_KEY: "e2e-site",
        TURNSTILE_SECRET_KEY: "e2e",
        TURNSTILE_VERIFY_URL: `${STUB}/turnstile/siteverify`,
      },
      reuseExistingServer: false,
      timeout: 600_000,
    },
  ],
});
