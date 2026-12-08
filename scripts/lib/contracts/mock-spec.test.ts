import { test } from 'node:test';
import assert from 'node:assert/strict';
import { mkdirSync, mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { buildMockSpec } from './mock-spec.ts';

const json = (schema: object, extra: object = {}) => ({
  content: { 'application/json': { schema, example: { stale: true }, ...extra } },
});

function makeSpec() {
  return {
    openapi: '3.0.3',
    paths: {
      '/a': {
        get: {
          operationId: 'a',
          responses: { '200': json({ type: 'object' }), '404': json({ type: 'object' }) },
        },
      },
    },
  };
}

function makeFixtures() {
  const dir = mkdtempSync(join(tmpdir(), 'mock-spec-'));
  mkdirSync(join(dir, 'a'));
  writeFileSync(join(dir, 'a', 'a.json'), JSON.stringify({ n: 'a' }));
  writeFileSync(join(dir, 'a', 'x.json'), JSON.stringify({ n: 'x' }));
  writeFileSync(join(dir, 'a', 'default.json'), JSON.stringify({ n: 'default' }));
  writeFileSync(join(dir, 'a', '404.json'), JSON.stringify({ n: 'missing' }));
  return dir;
}

test('buildMockSpec adds one example per fixture, default first, and drops inline example', () => {
  const out = buildMockSpec(makeSpec(), makeFixtures());
  const ok = out.paths['/a'].get.responses['200'].content['application/json'];
  assert.deepEqual(Object.keys(ok.examples), ['default', 'a', 'x']);
  assert.deepEqual(ok.examples.x, { value: { n: 'x' } });
  assert.equal('example' in ok, false);
  const nf = out.paths['/a'].get.responses['404'].content['application/json'];
  assert.deepEqual(Object.keys(nf.examples), ['404']);
});

test('buildMockSpec does not mutate the input', () => {
  const spec = makeSpec();
  const before = JSON.stringify(spec);
  buildMockSpec(spec, makeFixtures());
  assert.equal(JSON.stringify(spec), before);
});

test('buildMockSpec inlines shared $ref responses per operation', () => {
  const spec = {
    openapi: '3.0.3',
    paths: { '/a': { get: { operationId: 'a', responses: { '200': json({ type: 'object' }), '404': { $ref: '#/components/responses/P' } } } } },
    components: { responses: { P: { description: 'nf', content: { 'application/problem+json': { schema: { type: 'object' } } } } } },
  };
  const out = buildMockSpec(spec, makeFixtures());
  const resp = out.paths['/a'].get.responses['404'];
  assert.equal(resp.$ref, undefined);
  assert.deepEqual(Object.keys(resp.content['application/problem+json'].examples), ['404']);
  assert.equal('examples' in spec.components.responses.P.content['application/problem+json'], false);
});
