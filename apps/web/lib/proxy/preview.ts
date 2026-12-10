/**
 * CMS users still see the site during maintenance (FR-W10). The CMS Preview button opens the site in
 * Next.js draft mode (docs/prd.md: API, Preview; set up in W5), which sets the __prerender_bypass cookie
 * to this build's preview mode id: a value only the server knows, so the cookie is its own signature.
 *
 * Next does not expose that id to proxy.ts in the Node runtime (process.env.__NEXT_PREVIEW_MODE_ID is
 * only set for the edge runtime), so it is read from the build's prerender manifest, as `next start` and
 * the standalone server do. `next dev` writes no preview id, so there is no bypass in development.
 */
import { timingSafeEqual } from "node:crypto";
import { readFileSync } from "node:fs";
import path from "node:path";

export const PREVIEW_COOKIE = "__prerender_bypass";

let cached: string | null | undefined;

export function previewModeId(dir: string = process.cwd()): string | null {
  if (cached !== undefined) return cached;
  try {
    const manifest = JSON.parse(readFileSync(path.join(dir, ".next", "prerender-manifest.json"), "utf8")) as {
      preview?: { previewModeId?: unknown };
    };
    const id = manifest.preview?.previewModeId;
    cached = typeof id === "string" && id.length > 0 ? id : null;
  } catch {
    cached = null;
  }
  return cached;
}

/** For tests. */
export function resetPreviewModeId(): void {
  cached = undefined;
}

/** Whether the draft-mode cookie carries this build's preview id (constant-time comparison). */
export function isPreview(cookie: string | undefined, expected: string | null): boolean {
  if (!cookie || !expected) return false;
  const a = Buffer.from(cookie);
  const b = Buffer.from(expected);
  return a.length === b.length && timingSafeEqual(a, b);
}
