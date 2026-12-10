import { readdirSync, readFileSync } from 'node:fs';
import { dirname, join, relative, sep } from 'node:path';
import { fileURLToPath } from 'node:url';
import { Ajv } from 'ajv';
import addFormats from 'ajv-formats';

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export type Spec = Record<string, any>;
export type FixtureTarget = {
  operationId: string;
  status: string;
  kind: 'request' | 'response';
  key: string;
};

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', '..', '..');
const DEFAULT_SPEC = join(ROOT, 'packages', 'contracts', 'dist', 'openapi.json');
const DEFAULT_FIXTURES = join(ROOT, 'packages', 'contracts', 'fixtures');
const METHODS = ['get', 'put', 'post', 'delete', 'options', 'head', 'patch', 'trace'];

export function loadSpec(path: string = DEFAULT_SPEC): Spec {
  return JSON.parse(readFileSync(path, 'utf8'));
}

export function fixtureTarget(rel: string): FixtureTarget {
  const parts = rel.split(/[\\/]/);
  if (parts.length !== 2) throw new Error(`Invalid fixture path: ${rel}`);
  const [operationId, file] = parts;
  const m = /^(?:(request)|(\d{3})(?:-[a-z0-9-]+)?|[a-z0-9][a-z0-9-]*)\.json$/.exec(file);
  if (!m) throw new Error(`Invalid fixture name: ${rel}`);
  const key = file.slice(0, -'.json'.length);
  if (m[1]) return { operationId, status: '', kind: 'request', key };
  return { operationId, status: m[2] ?? '200', kind: 'response', key };
}

function operations(spec: Spec): Array<{ operationId: string; op: Spec }> {
  const out: Array<{ operationId: string; op: Spec }> = [];
  for (const item of Object.values<Spec>(spec.paths ?? {})) {
    for (const method of METHODS) {
      const op = item?.[method];
      if (op?.operationId) out.push({ operationId: op.operationId, op });
    }
  }
  return out;
}

function jsonSchema(content: Spec | undefined): object | undefined {
  return (content?.['application/json'] ?? content?.['application/problem+json'])?.schema;
}

export function schemaFor(spec: Spec, t: FixtureTarget): object {
  const found = operations(spec).find((o) => o.operationId === t.operationId);
  if (!found) throw new Error(`Unknown operationId: ${t.operationId}`);
  if (t.kind === 'request') {
    const s = jsonSchema(found.op.requestBody?.content);
    if (!s) throw new Error(`No request body for ${t.operationId}`);
    return s;
  }
  let response = found.op.responses?.[t.status];
  // Shared responses (components.responses) stay as internal $refs in the bundle.
  const ref = response?.$ref;
  if (typeof ref === 'string' && ref.startsWith('#/components/responses/')) {
    response = spec.components?.responses?.[ref.slice('#/components/responses/'.length)];
  }
  const s = jsonSchema(response?.content);
  if (!s) throw new Error(`No ${t.status} response for ${t.operationId}`);
  return s;
}

const ajv = new Ajv({ strict: false, allErrors: true });
(addFormats as unknown as (a: Ajv) => void)(ajv);
const cache = new WeakMap<object, ReturnType<Ajv['compile']>>();

function compiled(spec: Spec, schema: object) {
  let v = cache.get(schema);
  if (!v) {
    // Ajv 8 supports OpenAPI 3.0 `nullable` natively. Components are inlined so internal
    // `#/components/...` refs left by the bundle resolve against the compiled root.
    v = ajv.compile({ ...schema, components: spec.components });
    cache.set(schema, v);
  }
  return v;
}

function findDataImages(data: unknown, pointer = ''): string[] {
  if (typeof data === 'string') {
    return data.includes('data:image') ? [`${pointer || '/'}: contains an inline data:image URI`] : [];
  }
  if (Array.isArray(data)) return data.flatMap((v, i) => findDataImages(v, `${pointer}/${i}`));
  if (data && typeof data === 'object') {
    return Object.entries(data).flatMap(([k, v]) => findDataImages(v, `${pointer}/${k}`));
  }
  return [];
}

export function validateFixture(
  spec: Spec,
  rel: string,
  data: unknown,
): { ok: boolean; errors: string[] } {
  const validate = compiled(spec, schemaFor(spec, fixtureTarget(rel)));
  const errors: string[] = [];
  if (!validate(data)) {
    for (const e of validate.errors ?? []) {
      errors.push(`${e.instancePath || '/'} ${e.message ?? 'invalid'}`);
    }
  }
  errors.push(...findDataImages(data));
  return { ok: errors.length === 0, errors };
}

export function listFixtures(dir: string = DEFAULT_FIXTURES): string[] {
  const out: string[] = [];
  const walk = (d: string) => {
    for (const e of readdirSync(d, { withFileTypes: true })) {
      if (e.isDirectory()) walk(join(d, e.name));
      else if (e.name.endsWith('.json')) out.push(relative(dir, join(d, e.name)).split(sep).join('/'));
    }
  };
  try {
    walk(dir);
  } catch {
    return [];
  }
  return out.sort();
}

export function missingOperations(spec: Spec, rels: string[]): string[] {
  const covered = new Set<string>();
  for (const rel of rels) {
    const t = fixtureTarget(rel);
    if (t.kind === 'response' && (t.status === '200' || t.status === '201')) covered.add(t.operationId);
  }
  // An operation that never answers 200 or 201 (a redirect, say) has no body to fix.
  return operations(spec)
    .filter((o) => o.op.responses?.['200'] || o.op.responses?.['201'])
    .map((o) => o.operationId)
    .filter((id) => !covered.has(id));
}
