import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { TURNSTILE_TIMEOUT_MS, verifyTurnstile } from "./turnstile";

// FR-W07: the Server Action checks the Cloudflare Turnstile token on the website's server before any
// enquiry reaches the CMS. Anything but a clear { success: true } is a failed check.

const fetchMock = vi.fn();
const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status, headers: { "content-type": "application/json" } });

beforeEach(() => {
  vi.stubGlobal("fetch", fetchMock);
  vi.stubEnv("TURNSTILE_SECRET_KEY", "secret");
  vi.stubEnv("TURNSTILE_VERIFY_URL", "http://verify.test/siteverify");
});
afterEach(() => {
  vi.unstubAllGlobals();
  vi.unstubAllEnvs();
  fetchMock.mockReset();
});

describe("verifyTurnstile", () => {
  it("fails a check whose endpoint does not answer, instead of holding the visitor", async () => {
    vi.useFakeTimers();
    fetchMock.mockImplementation(
      (_url: string, init: RequestInit) =>
        new Promise((_, reject) => init.signal?.addEventListener("abort", () => reject(new Error("aborted")))),
    );
    let settled: unknown = "pending";
    void verifyTurnstile("tok", null).then((r) => (settled = r));
    await vi.advanceTimersByTimeAsync(10_000);
    expect(TURNSTILE_TIMEOUT_MS).toBeLessThanOrEqual(10_000);
    expect(settled).toBe(false);
    vi.useRealTimers();
  });

  it("passes a token Cloudflare accepts, posting secret, response and remoteip", async () => {
    fetchMock.mockResolvedValue(json({ success: true }));
    expect(await verifyTurnstile("tok", "203.0.113.9")).toBe(true);
    const [url, init] = fetchMock.mock.calls[0]!;
    expect(url).toBe("http://verify.test/siteverify");
    const body = init.body as URLSearchParams;
    expect(body.get("secret")).toBe("secret");
    expect(body.get("response")).toBe("tok");
    expect(body.get("remoteip")).toBe("203.0.113.9");
  });

  it("uses Cloudflare's endpoint when none is configured", async () => {
    vi.stubEnv("TURNSTILE_VERIFY_URL", "");
    fetchMock.mockResolvedValue(json({ success: true }));
    await verifyTurnstile("tok", null);
    expect(fetchMock.mock.calls[0]![0]).toBe("https://challenges.cloudflare.com/turnstile/v0/siteverify");
  });

  it("fails without a token, without asking Cloudflare", async () => {
    expect(await verifyTurnstile(null, null)).toBe(false);
    expect(await verifyTurnstile("", null)).toBe(false);
    expect(fetchMock).not.toHaveBeenCalled();
  });

  it("fails when Cloudflare rejects the token", async () => {
    fetchMock.mockResolvedValue(json({ success: false, "error-codes": ["invalid-input-response"] }));
    expect(await verifyTurnstile("tok", null)).toBe(false);
  });

  it("fails when the endpoint errors, answers non-JSON or cannot be reached", async () => {
    fetchMock.mockResolvedValueOnce(json({ success: true }, 500));
    expect(await verifyTurnstile("tok", null)).toBe(false);
    fetchMock.mockResolvedValueOnce(new Response("<html>", { status: 200 }));
    expect(await verifyTurnstile("tok", null)).toBe(false);
    fetchMock.mockRejectedValueOnce(new TypeError("fetch failed"));
    expect(await verifyTurnstile("tok", null)).toBe(false);
  });

  it("fails when the secret is not configured", async () => {
    vi.stubEnv("TURNSTILE_SECRET_KEY", "");
    expect(await verifyTurnstile("tok", null)).toBe(false);
    expect(fetchMock).not.toHaveBeenCalled();
  });
});
