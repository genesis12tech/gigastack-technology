import { expect, test as setup } from "@playwright/test";
import { CMS_STATE, CMS_URL } from "./support";

// Signs in to the CMS once; every spec reuses the session (FR-C01: email and password, no SSO).
setup("sign in to the CMS", async ({ page }) => {
  await page.goto(`${CMS_URL}/sign-in`);
  await page.locator("#email").fill(process.env.CMS_E2E_EMAIL ?? "");
  await page.locator("#password").fill(process.env.CMS_E2E_PASSWORD ?? "");
  await page.getByRole("button", { name: "Sign in securely" }).click();
  // Sign-in checks the password hash and redirects; a cold PHP worker can take a while.
  await expect(page).toHaveURL(`${CMS_URL}/`, { timeout: 30_000 });
  await page.context().storageState({ path: CMS_STATE });
});
