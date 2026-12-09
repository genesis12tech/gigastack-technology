/**
 * Lighthouse budgets (PRD NFR-01, NFR-09, Launch): mobile, on the four budget pages, median of 3 runs.
 * Run by scripts/lighthouse.ts (pnpm lighthouse), which starts the mock API and `next start` on :3100.
 */
const BASE = "http://localhost:3100";
const median = (opts) => ["error", { ...opts, aggregationMethod: "median-run" }];

module.exports = {
  ci: {
    collect: {
      url: ["/", "/services/web-design", "/services/web-design/landing-page-design", "/contact"].map((p) => BASE + p),
      numberOfRuns: 3,
      // Default settings: Lighthouse's mobile emulation and throttling.
      chromePath: process.env.CHROME_PATH,
      settings: { chromeFlags: "--headless=new --no-sandbox" },
    },
    assert: {
      assertions: {
        "categories:performance": median({ minScore: 0.9 }),
        "categories:accessibility": median({ minScore: 1 }),
        "categories:seo": median({ minScore: 1 }),
        "largest-contentful-paint": median({ maxNumericValue: 2500 }),
        "cumulative-layout-shift": median({ maxNumericValue: 0.05 }),
      },
    },
    upload: { target: "filesystem", outputDir: ".lighthouseci/report" },
  },
};
