// pnpm contracts:smoke — starts Prism on the fixture-backed mock spec, requests every response
// fixture with `Prefer: [code=<status>, ]example=<key>` and asserts the body equals the fixture.
import { spawn } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createServer } from 'node:net';
import { dirname, join } from 'node:path';
import { isDeepStrictEqual } from 'node:util';
import { fileURLToPath } from 'node:url';
import { fixtureTarget, listFixtures, loadSpec, type Spec } from './lib/contracts/spec.ts';

const PORT = 4010;
const BASE = `http://127.0.0.1:${PORT}`;
const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const CONTRACTS = join(ROOT, 'packages', 'contracts');
const FIXTURES = join(CONTRACTS, 'fixtures');
const METHODS = ['get', 'post'];
const MISSING = 'does-not-exist';
const ULID = '01J9ZQ3X8K4M2N5P7R9T1V3W5Y';

function portFree(): Promise<boolean> {
  return new Promise((resolve) => {
    const s = createServer();
    s.once('error', () => resolve(false));
    s.once('listening', () => s.close(() => resolve(true)));
    s.listen(PORT, '127.0.0.1');
  });
}

function findOperation(spec: Spec, operationId: string) {
  for (const [path, item] of Object.entries<Spec>(spec.paths)) {
    for (const method of METHODS) {
      if (item[method]?.operationId === operationId) return { path, method, op: item[method] as Spec };
    }
  }
  throw new Error(`No operation ${operationId}`);
}

/** Path parameters for one fixture: derived from the key for 200s, valid-looking values for errors. */
function pathParams(operationId: string, status: string, key: string, body: Spec): Record<string, string> {
  const ok = status === '200';
  switch (operationId) {
    case 'getPage':
      return { key: ok ? key : 'home' };
    case 'getLegalPage':
    case 'getCaseStudy':
    case 'getInsight':
      return { slug: ok ? key : MISSING };
    case 'getService':
      return { pillar: ok ? key : MISSING };
    case 'getSubService':
      return { pillar: ok ? body.pillar : 'web-development', slug: ok ? key : MISSING };
    case 'getPreview':
      return { type: 'page', id: ULID };
    default:
      return {};
  }
}

function queryFor(operationId: string): string {
  return operationId === 'getPreview' ? '?expires=1893456000&signature=test' : '';
}

type Row = { op: string; id: string; status: number | string; ok: boolean; note: string };

/** Media type the spec declares for this operation's response (shared $ref responses resolved). */
function expectedMedia(spec: Spec, op: Spec, status: string): string {
  let response = op.responses?.[status];
  const ref = response?.$ref;
  if (typeof ref === 'string' && ref.startsWith('#/components/responses/')) {
    response = spec.components?.responses?.[ref.slice('#/components/responses/'.length)];
  }
  return Object.keys(response?.content ?? {})[0] ?? 'application/json';
}

async function run(spec: Spec): Promise<Row[]> {
  const rows: Row[] = [];
  for (const rel of listFixtures(FIXTURES)) {
    const t = fixtureTarget(rel);
    if (t.kind === 'request') continue;
    const body = JSON.parse(readFileSync(join(FIXTURES, rel), 'utf8'));
    const { path, method, op } = findOperation(spec, t.operationId);
    const params = pathParams(t.operationId, t.status, t.key, body);
    const url =
      BASE + path.replace(/\{(\w+)\}/g, (_, n) => encodeURIComponent(params[n] ?? MISSING)) + queryFor(t.operationId);
    const headers: Record<string, string> = {
      Prefer: t.status === '200' ? `example=${t.key}` : `code=${t.status}, example=${t.key}`,
    };
    if (op.security?.length !== 0) headers.Authorization = 'Bearer test';
    let init: RequestInit = { method: method.toUpperCase(), headers };
    let curl = `curl -s${method === 'post' ? ' -X POST' : ''}`;
    if (method === 'post') {
      const reqBody = readFileSync(join(FIXTURES, t.operationId, 'request.json'), 'utf8');
      headers['Content-Type'] = 'application/json';
      init = { ...init, body: reqBody };
      curl += ` -H 'Content-Type: application/json' --data @packages/contracts/fixtures/${t.operationId}/request.json`;
    }
    for (const [k, v] of Object.entries(headers)) if (k !== 'Content-Type') curl += ` -H '${k}: ${v}'`;
    console.log(`${curl} '${url}'`);

    const id = `${t.operationId}/${t.key}`;
    try {
      const res = await fetch(url, { ...init, signal: AbortSignal.timeout(10_000) });
      const text = await res.text();
      let got: unknown;
      try {
        got = JSON.parse(text);
      } catch {
        got = text;
      }
      const want = Number(t.status);
      const wantType = expectedMedia(spec, op, t.status);
      const gotType = (res.headers.get('content-type') ?? '').split(';')[0].trim();
      if (res.status !== want) rows.push({ op: t.operationId, id, status: res.status, ok: false, note: `expected ${want}` });
      else if (gotType !== wantType) rows.push({ op: t.operationId, id, status: res.status, ok: false, note: `content-type ${gotType}, expected ${wantType}` });
      else if (!isDeepStrictEqual(got, body)) rows.push({ op: t.operationId, id, status: res.status, ok: false, note: 'body differs from fixture' });
      else rows.push({ op: t.operationId, id, status: res.status, ok: true, note: '' });
    } catch (e) {
      rows.push({ op: t.operationId, id, status: 'ERR', ok: false, note: String(e) });
    }
  }
  return rows;
}

async function waitForPrism(isDead: () => boolean): Promise<void> {
  const deadline = Date.now() + 60_000;
  while (Date.now() < deadline) {
    if (isDead()) throw new Error('Prism exited before it was ready');
    try {
      await fetch(`${BASE}/health`);
      return;
    } catch {
      await new Promise((r) => setTimeout(r, 250));
    }
  }
  throw new Error('Prism did not answer within 60s');
}

async function main() {
  if (!(await portFree())) {
    console.error(`Port ${PORT} is already in use. Stop the process using it (is pnpm contracts:mock running?) and retry.`);
    process.exit(2);
  }
  const prismJs = join(CONTRACTS, 'node_modules', '@stoplight', 'prism-cli', 'dist', 'index.js');
  const prism = spawn(
    process.execPath,
    [prismJs, 'mock', join(CONTRACTS, 'dist', 'openapi.mock.json'), '--port', String(PORT), '--host', '127.0.0.1'],
    { stdio: ['ignore', 'pipe', 'pipe'] },
  );
  let exited = false;
  let log = '';
  prism.on('exit', () => (exited = true));
  prism.stdout.on('data', (d) => (log += d));
  prism.stderr.on('data', (d) => (log += d));
  const stop = () => {
    if (!exited) prism.kill();
  };
  process.on('exit', stop);
  process.on('SIGINT', () => process.exit(130));
  process.on('SIGTERM', () => process.exit(143));

  let rows: Row[] = [];
  try {
    await waitForPrism(() => exited);
    const spec = loadSpec(join(CONTRACTS, 'dist', 'openapi.json'));
    rows = await run(spec);
    const expected = listFixtures(FIXTURES).filter((r) => fixtureTarget(r).kind === 'response').length;
    const covered = new Set(rows.map((r) => r.op));
    const uncovered = Object.values<Spec>(spec.paths)
      .flatMap((item) => METHODS.map((m) => item[m]?.operationId))
      .filter((id): id is string => !!id && !covered.has(id));
    const problems: string[] = [];
    if (rows.length === 0) problems.push('no fixtures were smoke-tested');
    if (rows.length !== expected) problems.push(`${rows.length} rows but ${expected} response fixtures`);
    if (uncovered.length) problems.push(`operations without a smoke row: ${uncovered.join(', ')}`);
    if (problems.length) throw new Error(problems.join('; '));
  } catch (e) {
    console.error(String(e));
    console.error(log.slice(-2000));
    stop();
    process.exit(1);
  }
  stop();

  const w = Math.max(...rows.map((r) => r.id.length));
  console.log('');
  for (const r of rows) console.log(`${r.ok ? 'OK  ' : 'FAIL'} ${r.id.padEnd(w)}  ${r.status}  ${r.note}`);
  const failed = rows.filter((r) => !r.ok).length;
  console.log(`\n${rows.length - failed}/${rows.length} OK, ${failed} failed`);
  process.exit(failed ? 1 : 0);
}

await main();
