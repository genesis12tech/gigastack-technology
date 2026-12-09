import { expect, test } from "@playwright/test";
import { fakeTurnstile } from "../contact/turnstile-fake";

// NFR-07: security headers on every path, the CSP on every page, and nothing the site needs blocked by it.

const BASE = ["x-content-type-options", "referrer-policy", "x-frame-options", "permissions-policy", "strict-transport-security"];

for (const path of ["/", "/contact", "/sitemap.xml", "/robots.txt"]) {
  test(`${path} carries the security headers`, async ({ request }) => {
    const res = await request.get(path);
    expect(res.status()).toBe(200);
    const headers = res.headers();
    for (const name of BASE) expect(headers[name], name).toBeTruthy();
    expect(headers["x-content-type-options"]).toBe("nosniff");
    expect(headers["referrer-policy"]).toBe("strict-origin-when-cross-origin");
  });
}

test("pages carry the CSP", async ({ request }) => {
  for (const path of ["/", "/contact", "/insights/enquiry-form-fixes"]) {
    const csp = (await request.get(path)).headers()["content-security-policy"] ?? "";
    expect(csp, path).toContain("default-src 'self'");
    expect(csp, path).toContain("frame-ancestors 'none'");
  }
});

test("the webhook answers only POST, with the security headers", async ({ request }) => {
  const res = await request.get("/api/revalidate");
  expect(res.status()).toBe(405);
  expect(res.headers()["x-content-type-options"]).toBe("nosniff");
});

test("the contact page and its form load without CSP violations", async ({ page, context }) => {
  await fakeTurnstile(context);
  const violations: string[] = [];
  page.on("console", (m) => {
    if (/Content Security Policy|Refused to/i.test(m.text())) violations.push(m.text());
  });
  await page.goto("/contact");
  await expect(page.locator("form")).toBeVisible();
  await page.waitForLoadState("networkidle");
  expect(violations).toEqual([]);
});
