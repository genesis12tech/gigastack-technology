import created from "@gigastack/contracts/fixtures/createEnquiry/201.json";
import invalid from "@gigastack/contracts/fixtures/createEnquiry/422.json";
import limited from "@gigastack/contracts/fixtures/createEnquiry/429.json";
import request from "@gigastack/contracts/fixtures/createEnquiry/request.json";
import { beforeEach, describe, expect, it, vi } from "vitest";

// FR-W07: POST /enquiries with the enquiries token, mapped to what the form shows. Never throws.

const sdk = { createEnquiry: vi.fn() };
vi.mock("./client", () => ({ cmsEnquiryClient: () => ({ sdk }) }));
const { ENQUIRY_TIMEOUT_MS, postEnquiry } = await import("./enquiries");

const answer = (code: number, data?: unknown) => ({
  data: code < 300 ? data : undefined,
  error: code < 300 ? undefined : (data ?? {}),
  response: { status: code },
});
const body = { ...request, website: undefined } as never;

// A fresh mock per test: in Vitest 5 a rejection set after mockReset() fails the test even when caught.
beforeEach(() => {
  sdk.createEnquiry = vi.fn();
});

describe("postEnquiry", () => {
  it("gives up on a CMS that does not answer, as failed (a retry with the same key is safe)", async () => {
    vi.useFakeTimers();
    sdk.createEnquiry.mockImplementation(
      ({ signal }: { signal?: AbortSignal }) =>
        // Hangs like a stuck CMS; only an abort signal ends it.
        new Promise((_, reject) => signal?.addEventListener("abort", () => reject(new Error("aborted")))),
    );
    let settled: unknown = "pending";
    void postEnquiry(body, "k").then((r) => (settled = r));
    await vi.advanceTimersByTimeAsync(10_000);
    expect(ENQUIRY_TIMEOUT_MS).toBeLessThanOrEqual(10_000);
    expect(settled).toEqual({ kind: "failed" });
    vi.useRealTimers();
  });

  it("returns the reference of a created lead, sending the idempotency key", async () => {
    sdk.createEnquiry.mockResolvedValue(answer(201, created));
    expect(await postEnquiry(body, "key-1")).toEqual({ kind: "created", reference: "LD-0149" });
    expect(sdk.createEnquiry).toHaveBeenCalledWith({
      body,
      headers: { "Idempotency-Key": "key-1" },
      signal: expect.any(AbortSignal),
    });
  });

  it("forwards the visitor's IP as X-Forwarded-For so the CMS limits per visitor, and omits it when unknown", async () => {
    sdk.createEnquiry.mockResolvedValue(answer(201, created));
    await postEnquiry(body, "key-1", "203.0.113.9");
    expect(sdk.createEnquiry).toHaveBeenLastCalledWith({
      body,
      headers: { "Idempotency-Key": "key-1", "X-Forwarded-For": "203.0.113.9" },
      signal: expect.any(AbortSignal),
    });
    await postEnquiry(body, "key-1", null);
    expect(sdk.createEnquiry.mock.calls.at(-1)![0].headers).toEqual({ "Idempotency-Key": "key-1" });
  });

  it("returns the field errors of a 422", async () => {
    sdk.createEnquiry.mockResolvedValue(answer(422, invalid));
    expect(await postEnquiry(body, "k")).toEqual({ kind: "invalid", errors: invalid.errors });
  });

  it("maps a 429 to rate-limited", async () => {
    sdk.createEnquiry.mockResolvedValue(answer(429, limited));
    expect(await postEnquiry(body, "k")).toEqual({ kind: "rate-limited" });
  });

  it("maps a 500, a 401 and a 201 off the contract to failed", async () => {
    sdk.createEnquiry.mockResolvedValueOnce(answer(500));
    expect(await postEnquiry(body, "k")).toEqual({ kind: "failed" });
    sdk.createEnquiry.mockResolvedValueOnce(answer(401, { title: "Unauthenticated" }));
    expect(await postEnquiry(body, "k")).toEqual({ kind: "failed" });
    sdk.createEnquiry.mockResolvedValueOnce(answer(201, { reference: "nope" }));
    expect(await postEnquiry(body, "k")).toEqual({ kind: "failed" });
  });

  it("maps a 422 that is not a problem document to failed", async () => {
    sdk.createEnquiry.mockResolvedValue(answer(422, "<html>"));
    expect(await postEnquiry(body, "k")).toEqual({ kind: "failed" });
  });

  it("maps a CMS that cannot be reached to failed", async () => {
    sdk.createEnquiry.mockRejectedValue(new TypeError("fetch failed"));
    expect(await postEnquiry(body, "k")).toEqual({ kind: "failed" });
  });
});
