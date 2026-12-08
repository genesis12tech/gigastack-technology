import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { fixtureTarget, listFixtures, type Spec } from './spec.ts';

const METHODS = ['get', 'put', 'post', 'delete', 'options', 'head', 'patch', 'trace'];
const MEDIA = ['application/json', 'application/problem+json'];

/**
 * Returns a deep copy of the spec where every response fixture is an entry in the matching
 * response's `examples` (keyed by fixture key), so Prism can serve it via `Prefer: example=<key>`.
 * `default` (or the first key) is listed first and any inline `example` is removed.
 */
export function buildMockSpec(spec: Spec, fixturesDir: string): Spec {
  const out: Spec = structuredClone(spec);
  const byOp = new Map<string, Array<{ status: string; key: string; value: unknown }>>();
  for (const rel of listFixtures(fixturesDir)) {
    const t = fixtureTarget(rel);
    if (t.kind !== 'response') continue;
    const value = JSON.parse(readFileSync(join(fixturesDir, rel), 'utf8'));
    const list = byOp.get(t.operationId) ?? [];
    list.push({ status: t.status, key: t.key, value });
    byOp.set(t.operationId, list);
  }

  for (const item of Object.values<Spec>(out.paths ?? {})) {
    for (const method of METHODS) {
      const op = item?.[method];
      const fixtures = op?.operationId ? byOp.get(op.operationId) : undefined;
      if (!fixtures) continue;
      const statuses = [...new Set(fixtures.map((f) => f.status))];
      for (const status of statuses) {
        let response = op.responses?.[status];
        const ref = response?.$ref;
        if (typeof ref === 'string' && ref.startsWith('#/components/responses/')) {
          // Inline a private copy so examples never leak into other operations.
          response = structuredClone(out.components?.responses?.[ref.slice('#/components/responses/'.length)]);
          op.responses[status] = response;
        }
        const mediaType = MEDIA.find((m) => response?.content?.[m]);
        if (!mediaType) throw new Error(`No JSON ${status} response for ${op.operationId}`);
        const media = response.content[mediaType];
        delete media.example;
        const own = fixtures.filter((f) => f.status === status);
        const first = own.find((f) => f.key === 'default') ?? own[0];
        const ordered = [first, ...own.filter((f) => f !== first)];
        media.examples = Object.fromEntries(ordered.map((f) => [f.key, { value: f.value }]));
      }
    }
  }
  return out;
}
