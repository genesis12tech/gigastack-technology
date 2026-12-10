import "server-only";

/** A generated Zod schema; only parse is needed, so apps/web does not depend on zod itself. */
type ZodType<T> = { parse(data: unknown): T };

/** What a generated SDK call resolves to without throwOnError. */
type SdkResult = { data?: unknown; error?: unknown; response?: Response | { status: number } };

/**
 * Checks a CMS response and parses it with the contract's Zod schema. Anything but a 200 that matches
 * the contract throws, so a failure is never cached: the CMS sends a revalidate when it publishes,
 * and an error stays uncached until then.
 */
export function parse<T>(what: string, result: SdkResult, schema: ZodType<T>): T {
  const status = result.response?.status ?? 0;
  if (result.error !== undefined || status < 200 || status > 299) {
    throw new Error(`[api] GET ${what} failed: ${status}`);
  }
  return schema.parse(result.data);
}

/**
 * The same for content that may be missing: a 404 (unknown, or still a draft) is null, so the page can
 * call notFound(). The null is cached under the item's tag, which the CMS revalidates on publish.
 */
export function parseOrNull<T>(what: string, result: SdkResult, schema: ZodType<T>): T | null {
  if (result.response?.status === 404) return null;
  return parse(what, result, schema);
}
