import type { APIRequestContext } from "@playwright/test";
import { REVALIDATE_SECRET, STUB_URL } from "../../playwright.prod.config";

/** Changes one field of the stub's answer for a CMS path until clearOverrides(). */
export async function override(request: APIRequestContext, path: string, field: string, value: unknown) {
  const res = await request.post(`${STUB_URL}/__override`, { data: { path, field, value } });
  if (!res.ok()) throw new Error(`override failed: ${res.status()}`);
}

export async function clearOverrides(request: APIRequestContext) {
  await request.delete(`${STUB_URL}/__override`);
}

/** POST /api/revalidate, as the CMS does. */
export function revalidate(request: APIRequestContext, tags: string[], secret: string = REVALIDATE_SECRET) {
  return request.post("/api/revalidate", { headers: { "x-revalidate-secret": secret }, data: { tags } });
}
