import { cookies, draftMode } from "next/headers";
import type { NextRequest } from "next/server";
import { fetchPreview, PREVIEW_ITEM_COOKIE, PREVIEW_TYPES, previewCookieOptions, ULID, type PreviewType } from "@/lib/api/preview";

/**
 * GET /api/draft?type&id&expires&signature (contract: website.yaml enableDraft). The CMS checks its own
 * signature: a 200 from GET /preview/{type}/{id} with these values lets the visitor into draft mode for
 * that item, and the redirect takes them to its page.
 */

const problem = (status: 400 | 401, title: string, detail?: string, errors: Record<string, string[]> = {}) =>
  Response.json(
    { type: "about:blank", title, status, ...(detail ? { detail } : {}), errors },
    { status, headers: { "content-type": "application/problem+json" } },
  );

export async function GET(request: NextRequest) {
  const q = new URL(request.url).searchParams;
  const type = q.get("type");
  const id = q.get("id");
  const expires = Number(q.get("expires"));
  const signature = q.get("signature");

  const errors: Record<string, string[]> = {};
  if (!type || !PREVIEW_TYPES.includes(type as PreviewType)) errors.type = ["Required: one of " + PREVIEW_TYPES.join(", ") + "."];
  if (!id || !ULID.test(id)) errors.id = ["Required: the item's ULID."];
  if (!q.get("expires") || !Number.isInteger(expires)) errors.expires = ["Required: unix seconds."];
  if (!signature) errors.signature = ["Required."];
  if (Object.keys(errors).length) {
    return problem(400, "Invalid preview link", "type, id, expires and signature are required.", errors);
  }

  const found = await fetchPreview(type as PreviewType, id!, expires, signature!);
  if (!found) return problem(401, "This preview link has expired or is not valid");

  (await draftMode()).enable();
  (await cookies()).set(
    PREVIEW_ITEM_COOKIE,
    JSON.stringify({ type, key: found.key, id, expires, signature }),
    previewCookieOptions(expires),
  );
  return new Response(null, { status: 307, headers: { location: found.path } });
}
