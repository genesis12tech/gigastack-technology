/**
 * The proxy's cache, by tag. Next 16.5 runs neither "use cache" nor the fetch data cache inside
 * proxy.ts (checked in W2: every proxy request reached the API, in dev and in `next start`), so the proxy
 * keeps the settings and redirects it needs here, under the same tags as lib/api. The store lives on
 * globalThis, which proxy.ts and route handlers share in one server process, so the revalidate route
 * (FR-W13) clears it with forgetTags alongside revalidateTag.
 *
 * - Entries expire after TTL_MS even if no one clears them, so a missed webhook (or none, before W5)
 *   delays a CMS change by at most that long.
 * - Concurrent misses share one load.
 * - A load that was running when one of its tags was forgotten does not store its (older) result.
 * - When a load fails, the last good value (or the fallback) is served and the load is retried after
 *   RETRY_MS, instead of calling the API on every request while it is down.
 */
type Entry = { value: unknown; tags: readonly string[]; expires: number };
type Pending = { promise: Promise<unknown>; tags: readonly string[]; token: object };
type Store = { entries: Map<string, Entry>; pending: Map<string, Pending>; generations: Map<string, number> };

const STORE = Symbol.for("gigastack-technology.proxy-tag-cache");
export const TTL_MS = 60_000;
export const RETRY_MS = 30_000;

function store(): Store {
  const g = globalThis as unknown as Record<symbol, Store | undefined>;
  return (g[STORE] ??= { entries: new Map(), pending: new Map(), generations: new Map() });
}

/** A fingerprint of the tags' generations: it changes whenever one of them is forgotten. */
function stamp(s: Store, tags: readonly string[]): string {
  return tags.map((t) => s.generations.get(t) ?? 0).join(",");
}

/** The cached value for key, or load()'s, kept for TTL_MS or until one of its tags is forgotten. */
export function remember<T>(key: string, tags: readonly string[], load: () => Promise<T>, fallback: T): Promise<T> {
  const s = store();
  const hit = s.entries.get(key);
  if (hit && hit.expires > Date.now()) return Promise.resolve(hit.value as T);
  const pending = s.pending.get(key);
  if (pending) return pending.promise as Promise<T>;

  const started = stamp(s, tags);
  const token = {};
  const promise = (async () => {
    try {
      // Deferred, so the pending entry is set before even a synchronous throw settles it.
      const value = await Promise.resolve().then(load);
      if (stamp(s, tags) === started) s.entries.set(key, { value, tags, expires: Date.now() + TTL_MS });
      return value;
    } catch (error) {
      console.error(`[proxy] ${key}:`, error instanceof Error ? error.message : error);
      const value = (hit?.value as T | undefined) ?? fallback;
      if (stamp(s, tags) === started) s.entries.set(key, { value, tags, expires: Date.now() + RETRY_MS });
      return value;
    } finally {
      if (s.pending.get(key)?.token === token) s.pending.delete(key);
    }
  })();
  s.pending.set(key, { promise, tags, token });
  return promise;
}

/** Drops every entry, and every running load, carrying any of the tags (the revalidate route calls this with revalidateTag). */
export function forgetTags(tags: readonly string[]): void {
  const s = store();
  for (const t of tags) s.generations.set(t, (s.generations.get(t) ?? 0) + 1);
  for (const [key, entry] of s.entries) if (entry.tags.some((t) => tags.includes(t))) s.entries.delete(key);
  for (const [key, p] of s.pending) if (p.tags.some((t) => tags.includes(t))) s.pending.delete(key);
}
