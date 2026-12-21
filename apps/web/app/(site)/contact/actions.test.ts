import request from "@gigastack/contracts/fixtures/createEnquiry/request.json";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { EnquiryFormValues } from "@/lib/enquiry/validate";

// FR-W07, PRD W4 step 3: verify Turnstile, drop the honeypot, post, redirect to the thank-you page.

class Redirect extends Error {
  constructor(readonly to: string) {
    super("NEXT_REDIRECT");
  }
}
vi.mock("next/navigation", () => ({
  redirect: (to: string) => {
    throw new Redirect(to);
  },
}));
vi.mock("next/headers", () => ({ headers: async () => new Headers({ "x-forwarded-for": "203.0.113.9, 10.0.0.1" }) }));
const verifyTurnstile = vi.fn();
vi.mock("@/lib/enquiry/turnstile", () => ({ verifyTurnstile }));
const postEnquiry = vi.fn();
vi.mock("@/lib/api/enquiries", () => ({ postEnquiry }));

const { sendEnquiry } = await import("./actions");

const values: EnquiryFormValues = {
  name: request.name, email: request.email, company: request.company ?? "", phone: "+91", city: "", budget: "",
  service: request.service, message: request.message,
};
const input = { values, website: "", turnstileToken: "tok", idempotencyKey: "key-1", sourcePage: "/contact" };
const redirectOf = async (p: Promise<unknown>) => {
  try {
    await p;
  } catch (e) {
    if (e instanceof Redirect) return e.to;
    throw e;
  }
  return null;
};

beforeEach(() => {
  vi.clearAllMocks();
  verifyTurnstile.mockResolvedValue(true);
});

describe("sendEnquiry", () => {
  it("checks the token with the visitor's IP and stops when the check fails, without posting", async () => {
    verifyTurnstile.mockResolvedValue(false);
    expect(await sendEnquiry(input)).toEqual({ status: "verification-failed" });
    expect(verifyTurnstile).toHaveBeenCalledWith("tok", "203.0.113.9");
    expect(postEnquiry).not.toHaveBeenCalled();
  });

  it("drops a filled honeypot: thank-you without a reference, nothing posted", async () => {
    expect(await redirectOf(sendEnquiry({ ...input, website: "http://spam" }))).toBe("/contact/thank-you");
    expect(postEnquiry).not.toHaveBeenCalled();
  });

  it("posts the normalised enquiry with the idempotency key and redirects with the reference", async () => {
    postEnquiry.mockResolvedValue({ kind: "created", reference: "LD-0149" });
    expect(await redirectOf(sendEnquiry(input))).toBe("/contact/thank-you?ref=LD-0149");
    const [body, key] = postEnquiry.mock.calls[0]!;
    expect(key).toBe("key-1");
    expect(body).toMatchObject({ name: request.name, phone: null, sourcePage: "/contact" });
    expect(body).not.toHaveProperty("website");
  });

  it("forwards the visitor's IP to the CMS so its rate limit is per visitor", async () => {
    postEnquiry.mockResolvedValue({ kind: "failed" });
    await sendEnquiry(input);
    expect(postEnquiry).toHaveBeenCalledWith(expect.anything(), "key-1", "203.0.113.9");
  });

  it("returns the CMS's field errors, a rate limit and a failure for the form to show", async () => {
    postEnquiry.mockResolvedValueOnce({ kind: "invalid", errors: { email: ["Some information needs another check."] } });
    expect(await sendEnquiry(input)).toEqual({ status: "invalid", errors: { email: ["Some information needs another check."] } });
    postEnquiry.mockResolvedValueOnce({ kind: "rate-limited" });
    expect(await sendEnquiry(input)).toEqual({ status: "rate-limited" });
    postEnquiry.mockResolvedValueOnce({ kind: "failed" });
    expect(await sendEnquiry(input)).toEqual({ status: "failed" });
  });

  it("sends a source page that is not a site path as /contact's own", async () => {
    postEnquiry.mockResolvedValue({ kind: "created", reference: "LD-0150" });
    await redirectOf(sendEnquiry({ ...input, sourcePage: "https://evil.test" }));
    expect(postEnquiry.mock.calls[0]![0].sourcePage).toBeNull();
  });
});
