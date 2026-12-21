import { defineConfig } from "@playwright/test";
import base from "./playwright.config";

/**
 * I1 step 1: the W2–W7 visual and e2e suites (shell, pages: visual diff < 1 % at 1440/768/390 in both
 * themes, axe, links, keyboard, routing) against a deployed website served by the real CMS, e.g.
 *
 *   WEB_URL=https://staging.gigastacktechnology.in pnpm --filter @gigastack/web test:e2e:staging
 *
 * The reference baselines are still rendered locally from reference/website. Left out: the styleguide
 * (dev only), the enquiry form and its W4 states (they need the CMS stub, and would create leads), and
 * the stub-driven maintenance, empty and prod configs; e2e/integration covers those flows for real.
 */
const WEB_URL = process.env.WEB_URL;
if (!WEB_URL) throw new Error("WEB_URL must be set, e.g. https://staging.gigastacktechnology.in");
process.env.E2E_REMOTE = "1";

export default defineConfig({
  ...base,
  testIgnore: [/maintenance[\\/]/, /empty[\\/]/, /integration[\\/]/, /prod[\\/]/, /contact[\\/]/],
  use: { ...base.use, baseURL: WEB_URL },
  projects: (base.projects ?? []).filter((project) => ["reference", "shell", "pages"].includes(project.name ?? "")),
  webServer: undefined,
});
