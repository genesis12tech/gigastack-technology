import { defineConfig, devices } from "@playwright/test";

const PORT = 3000;
/** The Prism mock serving the contract fixtures (pnpm contracts:mock): the shell needs /settings and /navigation. */
const MOCK = "http://localhost:4010";
/** e2e/support/cms-stub.ts in front of the mock: answers POST /enquiries and Turnstile's siteverify (W4). */
const STUB = "http://localhost:4012";

/**
 * e2e and visual diff (apps/web/CLAUDE.md). The `reference` project screenshots specimens built from
 * reference/website into e2e/__screenshots__; projects that depend on it compare the app against those
 * images. Screenshots are regenerated every run and not committed.
 */
export default defineConfig({
  testDir: "e2e",
  // e2e/maintenance and e2e/empty need their own CMS stub, e2e/integration a real CMS; each has its own config.
  testIgnore: [/maintenance[\\/]/, /empty[\\/]/, /integration[\\/]/],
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
    // e2e/contact/*.spec.ts (W4): the enquiry form against the CMS stub.
    { name: "contact-warm", testMatch: /contact[\\/]warm\.setup\.ts$/, fullyParallel: false },
    { name: "contact", testMatch: /contact[\\/].+\.spec\.ts$/, dependencies: ["contact-warm"] },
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
      command: `node e2e/support/cms-stub.ts 4012 ${MOCK}`,
      url: `${STUB}/__enquiries`,
      reuseExistingServer: !process.env.CI,
      timeout: 30_000,
    },
    {
      // /styleguide is dev-only.
      command: `pnpm exec next dev --port ${PORT}`,
      url: `http://localhost:${PORT}/styleguide`,
      env: {
        CMS_API_URL: STUB,
        CMS_API_READ_TOKEN: "mock",
        CMS_API_ENQUIRY_TOKEN: "mock",
        CMS_API_MOCK: "1",
        NEXT_PUBLIC_TURNSTILE_SITE_KEY: "e2e-site",
        TURNSTILE_SECRET_KEY: "e2e",
        TURNSTILE_VERIFY_URL: `${STUB}/turnstile/siteverify`,
      },
      reuseExistingServer: !process.env.CI,
      timeout: 180_000,
    },
  ],
});
