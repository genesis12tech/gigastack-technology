import "server-only";
import {
  zCaseStudy, zGetPageResponse, zInsight, zLegalPage, zService, zSubService, type GetPreviewData,
} from "@gigastack/api-client";
import { cookies, draftMode } from "next/headers";
import { isProduction } from "@/lib/site";
import { cmsReadClient } from "./client";

/**
 * Draft mode for the CMS Preview button (FR-W13; W5 decision 8; contract: website.yaml enableDraft).
 * /api/draft checks the CMS's signed link by asking GET /preview/{type}/{id} with it, turns draft mode
 * on and stores the item in the httpOnly gs_preview cookie. While draft mode is on, the getter for that
 * one item (lib/api/index.ts) serves its draft; every other read stays published. cookies() is read
 * only behind draftMode().isEnabled, so every page still prerenders.
 */

export type PreviewType = GetPreviewData["path"]["type"];
export const PREVIEW_TYPES: readonly PreviewType[] = ["page", "legal", "service", "sub-service", "case-study", "insight"];
export const PREVIEW_ITEM_COOKIE = "gs_preview";
export const ULID = /^[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}$/;

export type PreviewCookie = { type: PreviewType; key: string; id: string; expires: number; signature: string };
export type Previewed = { key: string; path: string; data: unknown };

/** The contract's preview response is a union with no discriminator: the schema follows the asked type. */
const SCHEMAS = {
  page: zGetPageResponse,
  legal: zLegalPage,
  service: zService,
  "sub-service": zSubService,
  "case-study": zCaseStudy,
  insight: zInsight,
} as const;

const PAGE_PATHS: Record<string, string> = { home: "/", about: "/about", contact: "/contact" };

/** The key each getter is called with, and the page the item lives on. */
function locate(type: PreviewType, data: Record<string, unknown>): { key: string; path: string } | null {
  if (type === "page") {
    const key = String(data.key);
    const path = PAGE_PATHS[key];
    return path ? { key, path } : null;
  }
  if (type === "legal") return { key: String(data.slug), path: `/${String(data.slug)}` };
  return { key: String(data.slug), path: String(data.href) };
}

/** The item's draft if the CMS accepts the signed values, else null. Never cached. */
export async function fetchPreview(type: PreviewType, id: string, expires: number, signature: string): Promise<Previewed | null> {
  const result = await cmsReadClient().sdk.getPreview({ path: { type, id }, query: { expires, signature }, cache: "no-store" });
  if (result.response?.status !== 200 || result.error !== undefined) return null;
  const parsed = SCHEMAS[type].safeParse(result.data);
  if (!parsed.success) return null;
  const data = parsed.data as Record<string, unknown>;
  const where = locate(type, data);
  return where ? { ...where, data } : null;
}

export function parsePreviewCookie(value: string | undefined): PreviewCookie | null {
  if (!value) return null;
  try {
    const c = JSON.parse(value) as Partial<PreviewCookie>;
    const valid =
      PREVIEW_TYPES.includes(c.type as PreviewType) &&
      typeof c.key === "string" &&
      typeof c.id === "string" &&
      ULID.test(c.id) &&
      Number.isInteger(c.expires) &&
      typeof c.signature === "string" &&
      c.signature.length > 0;
    return valid ? (c as PreviewCookie) : null;
  } catch {
    return null;
  }
}

/** The draft of this item when it is the one being previewed, else null (then the published read is used). */
export async function draftFor<T>(type: PreviewType, key: string): Promise<T | null> {
  if (!(await draftMode()).isEnabled) return null;
  const c = parsePreviewCookie((await cookies()).get(PREVIEW_ITEM_COOKIE)?.value);
  if (!c || c.type !== type || c.key !== key) return null;
  const found = await fetchPreview(c.type, c.id, c.expires, c.signature);
  return found && found.key === key ? (found.data as T) : null;
}

export function previewCookieOptions(expires: number) {
  return {
    httpOnly: true,
    sameSite: "lax" as const,
    secure: isProduction(),
    path: "/",
    maxAge: Math.max(0, expires - Math.floor(Date.now() / 1000)),
  };
}
