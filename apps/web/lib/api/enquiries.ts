import "server-only";
import { type EnquiryRequest, zCreateEnquiryResponse, zProblem } from "@gigastack/api-client";
import { cmsEnquiryClient } from "./client";

/** What the CMS made of an enquiry, as the form needs it. */
export type PostEnquiryResult =
  | { kind: "created"; reference: string }
  | { kind: "invalid"; errors: Record<string, string[]> }
  | { kind: "rate-limited" }
  | { kind: "failed" };

/** A CMS that has not answered by then is a failed send; the form's retry reuses the key, so it is safe. */
export const ENQUIRY_TIMEOUT_MS = 10_000;

/**
 * POST /enquiries with the enquiries token (FR-A02, NFR-06). The Idempotency-Key is the form's, so a
 * retried send never makes a second lead. The visitor's IP goes as X-Forwarded-For, which the CMS rate-limits on. Never throws: anything off the contract is `failed`.
 */
export async function postEnquiry(
  body: EnquiryRequest,
  idempotencyKey: string,
  visitorIp: string | null = null,
): Promise<PostEnquiryResult> {
  const abort = new AbortController();
  const timer = setTimeout(() => abort.abort(), ENQUIRY_TIMEOUT_MS);
  try {
    const result = await cmsEnquiryClient().sdk.createEnquiry({
      body,
      headers: { "Idempotency-Key": idempotencyKey, ...(visitorIp ? { "X-Forwarded-For": visitorIp } : {}) },
      signal: abort.signal,
    });
    const status = result.response?.status ?? 0;
    if (status === 201 || status === 200) {
      const created = zCreateEnquiryResponse.safeParse(result.data);
      return created.success ? { kind: "created", reference: created.data.reference } : { kind: "failed" };
    }
    if (status === 422) {
      const problem = zProblem.safeParse(result.error);
      return problem.success ? { kind: "invalid", errors: problem.data.errors } : { kind: "failed" };
    }
    if (status === 429) return { kind: "rate-limited" };
    console.error(`[api] POST enquiries failed: ${status}`);
    return { kind: "failed" };
  } catch (error) {
    console.error(`[api] POST enquiries failed: ${error instanceof Error ? error.message : String(error)}`);
    return { kind: "failed" };
  } finally {
    clearTimeout(timer);
  }
}
