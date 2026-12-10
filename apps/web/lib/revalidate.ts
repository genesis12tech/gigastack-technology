import "server-only";
import { createHash, timingSafeEqual } from "node:crypto";
import { ALL } from "@/lib/api/tags";

/**
 * The CMS's revalidate webhook (FR-W13, FR-A05), as packages/contracts/openapi/website.yaml defines it:
 * the shared secret in x-revalidate-secret and { tags: [...] } in the body.
 */

/** The tags lib/api/tags.ts gives out, and `all`. Same pattern as the contract's RevalidateRequest. */
const TAG = /^(all|settings|navigation|services|case-studies|insights|redirects|sitemap|(page|legal|service|sub-service|case-study|insight):[a-z0-9-]{1,80})$/;
const MAX_TAGS = 100;

const digest = (value: string) => createHash("sha256").update(value).digest();

/** Constant-time; false when either side is missing or empty, so an unset secret never matches. */
export function checkSecret(header: string | null, secret: string | undefined): boolean {
  if (!header || !secret) return false;
  return timingSafeEqual(digest(header), digest(secret));
}

export type ParsedTags = { ok: true; tags: string[] } | { ok: false; detail: string };

export function parseTags(body: unknown): ParsedTags {
  if (!body || typeof body !== "object" || Array.isArray(body)) return { ok: false, detail: "The body must be a JSON object." };
  const keys = Object.keys(body);
  if (keys.length !== 1 || keys[0] !== "tags") return { ok: false, detail: "The body must hold only `tags`." };
  const { tags } = body as { tags: unknown };
  if (!Array.isArray(tags) || tags.length < 1 || tags.length > MAX_TAGS) {
    return { ok: false, detail: `tags must list 1 to ${MAX_TAGS} cache tags.` };
  }
  const unknown = tags.filter((t) => typeof t !== "string" || !TAG.test(t));
  if (unknown.length) return { ok: false, detail: `Unknown tag: ${unknown.map(String).join(", ")}` };
  return { ok: true, tags: [...new Set(tags as string[])] };
}

/** What to revalidate: `all` alone covers every tag, since every read carries it. */
export function tagsToRevalidate(tags: string[]): string[] {
  return tags.includes(ALL) ? [ALL] : tags;
}
