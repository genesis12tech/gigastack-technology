import valid from "@gigastack/contracts/fixtures/createEnquiry/request.json" with { type: "json" };
import { expect, test } from "@playwright/test";
import { cms, CMS_URL, visitor } from "./support";

// FR-W07 → FR-A02 → FR-C12: an enquiry on the website becomes a lead in the CMS inbox with its LD
// reference, and its notification email goes out. The website must run Cloudflare's Turnstile test keys
// (always pass); the lead stays on staging, marked with the company "E2E integration".

/** The queue runs every minute on Hostinger; give the notification two runs. */
const QUEUE_WAIT_MS = Number(process.env.E2E_QUEUE_WAIT_MS ?? 130_000);

test("an enquiry reaches the inbox with its LD reference, and its email does not fail", async ({ browser }) => {
  const web = await visitor(browser);
  const message = `${valid.message} [integration ${Date.now()}]`;

  await web.page.goto("/contact");
  await web.page.locator("#f-name").fill(valid.name);
  await web.page.locator("#f-email").fill(valid.email);
  await web.page.locator("#f-company").fill("E2E integration");
  await web.page.locator("#f-service").selectOption(valid.service);
  await web.page.locator("#f-message").fill(message);
  // Turnstile's test key passes on its own once the widget has loaded.
  await expect(web.page.locator('#enquiry input[name="cf-turnstile-response"]')).toHaveValue(/.+/, { timeout: 30_000 });
  await web.page.locator("#enquiry button[type=submit]").click();

  await expect(web.page).toHaveURL(/\/contact\/thank-you\?ref=LD-\d{4,}$/, { timeout: 30_000 });
  const reference = new URL(web.page.url()).searchParams.get("ref") ?? "";
  await expect(web.page.locator("#ty-ref")).toContainText(reference);
  await web.context.close();

  const admin = await cms(browser);
  await admin.page.goto(`${CMS_URL}/leads`);
  await expect(admin.page.getByText(reference).first()).toBeVisible();

  await admin.page.goto(`${CMS_URL}/leads/${reference}`);
  await expect(admin.page.getByText(message)).toBeVisible();
  await admin.page.waitForTimeout(QUEUE_WAIT_MS);
  await admin.page.reload();
  await expect(admin.page.getByText("Notification email not delivered")).toHaveCount(0);
  await admin.context.close();
});
