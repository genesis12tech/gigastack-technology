import AxeBuilder from "@axe-core/playwright";
import valid from "@gigastack/contracts/fixtures/createEnquiry/request.json" with { type: "json" };
import { expect, type Page, test } from "@playwright/test";
import { answerCookieNotice } from "../shell/targets";
import { fakeTurnstile, SUB_SERVICE } from "./turnstile-fake";

// W4 gate (FR-W07): the enquiry form against the CMS stub (e2e/support/cms-stub.ts), which answers
// POST /enquiries by the company field and records every body it is sent.

const STUB = "http://localhost:4012";
/** A sent enquiry waits on the action, the stub and the thank-you render. */
const REDIRECT = { timeout: 15_000 };

type Recorded = { message: string; sourcePage: string | null; company: string | null };

async function recorded(): Promise<Recorded[]> {
  const res = await fetch(`${STUB}/__enquiries`);
  return (await res.json()) as Recorded[];
}

function marker(title: string): string {
  return `${valid.message} [${title.replace(/\W+/g, "-")}-${Date.now()}]`;
}

async function fill(page: Page, message: string, company = valid.company) {
  await page.locator("#f-name").fill(valid.name);
  await page.locator("#f-email").fill(valid.email);
  await page.locator("#f-company").fill(company);
  await page.locator("#f-service").selectOption(valid.service);
  await page.locator("#f-message").fill(message);
}

const submit = (page: Page) => page.locator("#enquiry button[type=submit]").click();

test.describe("contact enquiry", () => {
  test.beforeEach(async ({ context, baseURL }) => {
    await answerCookieNotice(context, baseURL);
  });

  test("empty submit focuses the alert with a link per required field", async ({ context, page }) => {
    await fakeTurnstile(context);
    await page.goto("/contact");
    await submit(page);
    const alert = page.locator("#form-alert");
    await expect(alert).toBeFocused();
    await expect(alert.locator("a")).toHaveCount(4);
  });

  test("an invalid email shows the reference message", async ({ context, page }) => {
    await fakeTurnstile(context);
    await page.goto("/contact");
    await fill(page, marker("invalid"));
    await page.locator("#f-email").fill("alex@harbourline");
    await submit(page);
    await expect(page.locator("#f-email-err")).toBeVisible();
    await expect(page.locator("#f-email-err")).toContainText("Use a valid email, e.g. name@company.com");
  });

  test("a sent enquiry lands on the thank-you page with its reference", async ({ context, page }) => {
    await fakeTurnstile(context);
    await page.goto("/contact");
    const message = marker("success");
    await fill(page, message);
    await submit(page);
    await expect(page).toHaveURL(/\/contact\/thank-you\?ref=LD-0149$/, REDIRECT);
    await expect(page.locator("#ty-ref")).toContainText("LD-0149");
    const body = (await recorded()).find((b) => b.message === message);
    expect(body?.sourcePage).toBe("/contact");
  });

  test("a 422 focuses the alert and marks the field", async ({ context, page }) => {
    await fakeTurnstile(context);
    await page.goto("/contact");
    await fill(page, marker("422"), "status-422");
    await submit(page);
    const alert = page.locator("#form-alert");
    await expect(alert).toBeFocused();
    await expect(alert).toContainText("Some information needs another check.");
    await expect(page.locator("#f-email")).toHaveAttribute("aria-invalid", "true");
  });

  test("a corrected resend after a 422 is saved (fresh spam token, new key)", async ({ context, page }) => {
    await fakeTurnstile(context);
    await page.goto("/contact");
    const message = marker("422-resend");
    await fill(page, message, "status-422");
    await submit(page);
    await expect(page.locator("#form-alert")).toContainText("Some information needs another check.");
    await page.locator("#f-company").fill(valid.company);
    await submit(page);
    await expect(page).toHaveURL(/\/contact\/thank-you\?ref=LD-0149$/, REDIRECT);
    const sent = (await recorded()).filter((b) => b.message === message);
    expect(sent.map((b) => b.company)).toEqual(["status-422", valid.company]);
  });

  test("a 500 keeps the typed values and says it could not be saved", async ({ context, page }) => {
    await fakeTurnstile(context);
    await page.goto("/contact");
    const message = marker("500");
    await fill(page, message, "status-500");
    await submit(page);
    await expect(page.locator("#form-alert")).toContainText("Your enquiry could not be saved");
    await expect(page.locator("#f-name")).toHaveValue(valid.name);
    await expect(page.locator("#f-message")).toHaveValue(message);
  });

  test("a filled honeypot is dropped and still thanked", async ({ context, page }) => {
    await fakeTurnstile(context);
    await page.goto("/contact");
    const message = marker("honeypot");
    await fill(page, message);
    await page.locator("[name=website]").fill("https://spam.example", { force: true });
    await submit(page);
    await expect(page).toHaveURL(/\/contact\/thank-you$/, REDIRECT);
    expect((await recorded()).some((b) => b.message === message)).toBe(false);
  });

  test("a failed Turnstile check says so and sends nothing", async ({ context, page }) => {
    await fakeTurnstile(context, "e2e-fail");
    await page.goto("/contact");
    const message = marker("turnstile");
    await fill(page, message);
    await submit(page);
    await expect(page.locator("#form-alert")).toContainText("The verification check did not pass");
    expect((await recorded()).some((b) => b.message === message)).toBe(false);
  });

  test("a sub-service form records its own page as the source", async ({ context, page }) => {
    await fakeTurnstile(context);
    await page.goto(SUB_SERVICE);
    const message = marker("sub-service");
    await page.locator("#f-name").fill(valid.name);
    await page.locator("#f-email").fill(valid.email);
    await page.locator("#f-message").fill(message);
    await submit(page);
    await expect(page).toHaveURL(/\/contact\/thank-you\?ref=LD-0149$/, REDIRECT);
    const body = (await recorded()).find((b) => b.message === message);
    expect(body?.sourcePage).toBe(SUB_SERVICE);
  });

  test("the error state is axe clean", async ({ context, page }) => {
    await fakeTurnstile(context);
    await page.goto("/contact");
    await submit(page);
    await expect(page.locator("#form-alert")).toBeFocused();
    const { violations } = await new AxeBuilder({ page }).disableRules(["heading-order"]).analyze();
    expect(violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(" ")).join(", ")}`)).toEqual([]);
  });
});
