"use server";

import { headers } from "next/headers";
import { redirect } from "next/navigation";
import { postEnquiry } from "@/lib/api/enquiries";
import { verifyTurnstile } from "@/lib/enquiry/turnstile";
import { normaliseEnquiry, type EnquiryFormValues } from "@/lib/enquiry/validate";

/** What the enquiry form sends (the contact page and the sub-service enquiry sections). */
export type EnquirySubmission = {
  values: EnquiryFormValues;
  /** The honeypot: people leave it empty. */
  website: string;
  turnstileToken: string | null;
  /** One per form load; a retry sends the same key, so the CMS never makes a second lead. */
  idempotencyKey: string;
  /** The path the form was sent from. */
  sourcePage: string;
};

/** Anything but success; success and a honeypot hit redirect to the thank-you page instead. */
export type EnquiryActionResult =
  | { status: "invalid"; errors: Record<string, string[]> }
  | { status: "verification-failed" }
  | { status: "rate-limited" }
  | { status: "failed" };

const THANK_YOU = "/contact/thank-you";

/**
 * FR-W07 (PRD W4 step 3): verify Turnstile, drop a filled honeypot, POST /enquiries with the enquiries
 * token, and redirect to /contact/thank-you?ref=LD-xxxx; otherwise tell the form what went wrong.
 */
export async function sendEnquiry(input: EnquirySubmission): Promise<EnquiryActionResult> {
  const forwarded = (await headers()).get("x-forwarded-for");
  const ip = forwarded?.split(",")[0]?.trim() || null;
  if (!(await verifyTurnstile(input.turnstileToken, ip))) return { status: "verification-failed" };
  if (input.website?.trim()) redirect(THANK_YOU);

  const sourcePage = typeof input.sourcePage === "string" && input.sourcePage.startsWith("/") ? input.sourcePage : null;
  const body = { ...normaliseEnquiry(input.values, sourcePage ?? ""), sourcePage };
  const result = await postEnquiry(body, String(input.idempotencyKey).slice(0, 255), ip);
  switch (result.kind) {
    case "created":
      redirect(`${THANK_YOU}?ref=${encodeURIComponent(result.reference)}`);
    case "invalid":
      return { status: "invalid", errors: result.errors };
    case "rate-limited":
      return { status: "rate-limited" };
    default:
      return { status: "failed" };
  }
}
