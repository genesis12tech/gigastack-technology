/**
 * The proxy's cache, by tag. Next 16.5 runs neither "use cache" nor the fetch data cache inside
 * proxy.ts (checked in W2: every proxy request reached the API, in dev and in `next start`), so the proxy
 * keeps the settings and redirects it needs here, under the same tags as lib/api. The store lives on
 * globalThis, which proxy.ts and route handlers share in one server process, so the revalidate route
 * (FR-W13) clears it with forgetTags alongside revalidateTag.
 *
 * A failed load is not cached for long: the proxy retries after RETRY_MS instead of calling the API on
 * every request while it is down.
 */
type Entry = { value: unknown; tags: readonly string[]; expires: number };

const STORE = Symbol.for("gigastack-technology.proxy-tag-cache");
export const RETRY_MS = 30_000;

function store(): Map<string, Entry> {
  const g = globalThis as unknown as Record<symbol, Map<string, Entry> | undefined>;
  return (g[STORE] ??= new Map());
}

/**
 * The cached value for key, or load(): its result is kept until one of its tags is forgotten.
 * When load throws, fallback is kept for RETRY_MS.
 */
export async function remember<T>(key: string, tags: readonly string[], load: () => Promise<T>, fallback: T): Promise<T> {
  const cache = store();
  const hit = cache.get(key);
  if (hit && hit.expires > Date.now()) return hit.value as T;
  try {
    const value = await load();
    cache.set(key, { value, tags, expires: Number.POSITIVE_INFINITY });
    return value;
  } catch (error) {
    console.error(`[proxy] ${key}:`, error instanceof Error ? error.message : error);
    cache.set(key, { value: fallback, tags, expires: Date.now() + RETRY_MS });
    return fallback;
  }
}

/** Drops every entry carrying any of the tags (the revalidate route calls this with revalidateTag). */
export function forgetTags(tags: readonly string[]): void {
  const cache = store();
  for (const [key, entry] of cache) {
    if (entry.tags.some((t) => tags.includes(t))) cache.delete(key);
  }
}
