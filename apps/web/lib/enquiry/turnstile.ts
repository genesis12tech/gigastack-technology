import "server-only";

/**
 * Cloudflare Turnstile, checked by the website's server (W4 decision 3: the token never reaches the
 * CMS). TURNSTILE_SECRET_KEY is server-only; TURNSTILE_VERIFY_URL lets e2e point at a stub.
 */
const CLOUDFLARE = "https://challenges.cloudflare.com/turnstile/v0/siteverify";

/** True only when Cloudflare answers { success: true }; a missing token, secret or answer is a fail. */
export async function verifyTurnstile(token: string | null, remoteIp: string | null): Promise<boolean> {
  const secret = process.env.TURNSTILE_SECRET_KEY;
  if (!token || !secret) return false;
  const body = new URLSearchParams({ secret, response: token });
  if (remoteIp) body.set("remoteip", remoteIp);
  try {
    const res = await fetch(process.env.TURNSTILE_VERIFY_URL || CLOUDFLARE, { method: "POST", body, cache: "no-store" });
    if (!res.ok) return false;
    const answer = (await res.json()) as { success?: unknown };
    return answer.success === true;
  } catch {
    return false;
  }
}
