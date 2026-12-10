import { revalidateTag } from "next/cache";
import { forgetTags } from "@/lib/proxy/tag-cache";
import { checkSecret, parseTags, tagsToRevalidate } from "@/lib/revalidate";

/**
 * POST /api/revalidate (FR-W13; contract: packages/contracts/openapi/website.yaml, revalidateTags).
 * Each tag expires at once ({ expire: 0 }), so the next visit renders fresh content (PRD: live within
 * 60 seconds). The proxy's own cache (maintenance, redirects) is cleared for the same tags.
 */

const problem = (status: 400 | 401, title: string, detail?: string, errors: Record<string, string[]> = {}) =>
  Response.json(
    { type: "about:blank", title, status, ...(detail ? { detail } : {}), errors },
    { status, headers: { "content-type": "application/problem+json" } },
  );

export async function POST(request: Request) {
  if (!checkSecret(request.headers.get("x-revalidate-secret"), process.env.REVALIDATE_SECRET)) {
    return problem(401, "Unauthorized");
  }

  let body: unknown;
  try {
    body = await request.json();
  } catch {
    return problem(400, "Invalid revalidate request", "The body is not JSON.", { body: ["Not JSON."] });
  }
  const parsed = parseTags(body);
  if (!parsed.ok) return problem(400, "Invalid revalidate request", parsed.detail, { tags: [parsed.detail] });

  const tags = tagsToRevalidate(parsed.tags);
  for (const tag of tags) revalidateTag(tag, { expire: 0 });
  forgetTags(tags);
  return Response.json({ revalidated: tags, now: new Date().toISOString() });
}
