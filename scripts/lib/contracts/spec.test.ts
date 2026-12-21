import { test } from 'node:test';
import assert from 'node:assert/strict';
import { fileURLToPath } from 'node:url';
import { fixtureTarget, loadSpec, missingOperations, schemaFor, validateFixture } from './spec.ts';

const json = (schema: object) => ({ content: { 'application/json': { schema } } });

const spec = {
  openapi: '3.0.3',
  paths: {
    '/health': {
      get: {
        operationId: 'getHealth',
        responses: {
          '200': json({
            type: 'object',
            required: ['status'],
            properties: { status: { type: 'string' } },
          }),
        },
      },
    },
    '/enquiries': {
      post: {
        operationId: 'createEnquiry',
        requestBody: json({ type: 'object', properties: { name: { type: 'string' } } }),
        responses: {
          '201': json({ type: 'object' }),
          '422': {
            content: { 'application/problem+json': { schema: { type: 'object' } } },
          },
        },
      },
    },
    '/settings': {
      get: {
        operationId: 'getSettings',
        responses: {
          '200': json({
            type: 'object',
            properties: { tagline: { type: 'string', nullable: true } },
          }),
          '404': json({ type: 'object' }),
        },
      },
    },
  },
};

test('fixtureTarget maps response and request fixtures', () => {
  assert.deepEqual(fixtureTarget('createEnquiry/422.json'), {
    operationId: 'createEnquiry',
    status: '422',
    kind: 'response',
    key: '422',
  });
  assert.equal(fixtureTarget('createEnquiry/request.json').kind, 'request');
  assert.equal(fixtureTarget('getSettings/default.json').status, '200');
  const slug = fixtureTarget('getSubService/web-design.json');
  assert.equal(slug.status, '200');
  assert.equal(slug.kind, 'response');
  assert.equal(slug.key, 'web-design');
  const prefixed = fixtureTarget('getService/404-foo.json');
  assert.equal(prefixed.status, '404');
  assert.equal(prefixed.key, '404-foo');
  assert.throws(() => fixtureTarget('getService/Bad_Name.json'), /Invalid fixture name/);
  assert.throws(() => fixtureTarget('getService/x.txt'), /Invalid fixture name/);
});

test('schemaFor resolves schemas and throws on unknowns', () => {
  assert.deepEqual(schemaFor(spec, fixtureTarget('createEnquiry/422.json')), { type: 'object' });
  assert.throws(() => schemaFor(spec, fixtureTarget('nope/default.json')), /Unknown operationId/);
  assert.throws(() => schemaFor(spec, fixtureTarget('getHealth/404.json')), /No 404 response/);
});

test('validateFixture checks types', () => {
  assert.equal(validateFixture(spec, 'getHealth/default.json', { status: 'ok' }).ok, true);
  assert.equal(validateFixture(spec, 'getHealth/default.json', { status: 5 }).ok, false);
});

test('nullable accepts null', () => {
  assert.equal(validateFixture(spec, 'getSettings/default.json', { tagline: null }).ok, true);
});

test('data:image strings are rejected with a pointer', () => {
  const r = validateFixture(spec, 'getHealth/default.json', {
    status: 'data:image/png;base64,AAAA',
  });
  assert.equal(r.ok, false);
  assert.ok(r.errors.some((e) => e.includes('/status')));
});

test('missingOperations lists operations lacking a 200/201 fixture', () => {
  const missing = missingOperations(spec, ['getSettings/404.json', 'getHealth/default.json']);
  assert.deepEqual(missing.sort(), ['createEnquiry', 'getSettings']);
});

test('missingOperations surfaces a bad fixture name', () => {
  assert.throws(() => missingOperations(spec, ['getHealth/Bad_Name.json']), /Invalid fixture name/);
});

test('internal $ref (nested, nullable) resolves against components', () => {
  const refSpec = {
    openapi: '3.0.3',
    paths: {
      '/foo': {
        get: {
          operationId: 'getFoo',
          responses: {
            '200': json({
              type: 'object',
              required: ['data'],
              properties: { data: { $ref: '#/components/schemas/Foo' } },
            }),
          },
        },
      },
    },
    components: {
      schemas: {
        Foo: {
          type: 'object',
          required: ['name', 'bar'],
          properties: {
            name: { type: 'string', nullable: true },
            bar: { $ref: '#/components/schemas/Bar' },
          },
        },
        Bar: { type: 'object', properties: { n: { type: 'integer' } } },
      },
    },
  };
  assert.equal(validateFixture(refSpec, 'getFoo/default.json', { data: { name: null, bar: { n: 1 } } }).ok, true);
  assert.equal(validateFixture(refSpec, 'getFoo/default.json', { data: { name: 'x', bar: { n: 'no' } } }).ok, false);
  assert.equal(validateFixture(refSpec, 'getFoo/default.json', { data: { name: 3, bar: {} } }).ok, false);
});

test('a response that is a $ref to components.responses resolves (shared Problem responses)', () => {
  const refSpec = {
    openapi: '3.0.3',
    paths: {
      '/x': {
        post: {
          operationId: 'createX',
          responses: {
            '201': json({ type: 'object' }),
            '422': { $ref: '#/components/responses/Problem422' },
          },
        },
      },
    },
    components: {
      responses: {
        Problem422: {
          description: 'Invalid',
          content: { 'application/problem+json': { schema: { $ref: '#/components/schemas/Problem' } } },
        },
      },
      schemas: {
        Problem: { type: 'object', required: ['status'], properties: { status: { type: 'integer' } } },
      },
    },
  };
  assert.equal(validateFixture(refSpec, 'createX/422.json', { status: 422 }).ok, true);
  assert.equal(validateFixture(refSpec, 'createX/422.json', { status: 'no' }).ok, false);
});

// W5: the website's own endpoints (packages/contracts/openapi/website.yaml, bundled to dist/website.json).
const websiteSpec = () => loadSpec(fileURLToPath(new URL('../../../packages/contracts/dist/website.json', import.meta.url)));

test('website spec: a revalidate request needs 1–100 known tags', () => {
  const spec = websiteSpec();
  assert.equal(validateFixture(spec, 'revalidateTags/request.json', { tags: ['page:home', 'settings', 'all'] }).ok, true);
  assert.equal(validateFixture(spec, 'revalidateTags/request.json', { tags: [] }).ok, false);
  assert.equal(validateFixture(spec, 'revalidateTags/request.json', {}).ok, false);
  assert.equal(validateFixture(spec, 'revalidateTags/request.json', { tags: ['page:../x'] }).ok, false);
  assert.equal(validateFixture(spec, 'revalidateTags/request.json', { tags: ['unknown'] }).ok, false);
  assert.equal(validateFixture(spec, 'revalidateTags/request.json', { tags: Array.from({ length: 101 }, () => 'all') }).ok, false);
});

test('website spec: revalidate answers 200, 400 and 401; draft answers 400 and 401', () => {
  const spec = websiteSpec();
  assert.equal(validateFixture(spec, 'revalidateTags/200.json', { revalidated: ['all'], now: '2026-12-10T10:00:00Z' }).ok, true);
  for (const id of ['revalidateTags/400.json', 'revalidateTags/401.json', 'enableDraft/400.json', 'enableDraft/401.json']) {
    assert.equal(validateFixture(spec, id, { type: 'about:blank', title: 'x', status: 400, errors: {} }).ok, true, id);
  }
});

test('missingOperations only asks for a fixture where the operation has a 200 or 201 response', () => {
  const redirectOnly = {
    openapi: '3.0.3',
    paths: { '/go': { get: { operationId: 'go', responses: { '307': { description: 'redirect' } } } } },
  };
  assert.deepEqual(missingOperations(redirectOnly, []), []);
});

// C8: the caching contract on every content:read read except the preview.
test('api spec: reads declare ETag, Cache-Control, 304 and If-None-Match; lists declare 404', () => {
  const api = loadSpec(fileURLToPath(new URL('../../../packages/contracts/dist/openapi.json', import.meta.url)));
  const ops = new Map<string, any>();
  for (const item of Object.values<any>(api.paths)) {
    for (const op of Object.values<any>(item)) {
      if (op && typeof op === 'object' && op.operationId) ops.set(op.operationId, op);
    }
  }
  const cached = [...ops.values()].filter(
    (op) => JSON.stringify(op['x-abilities']) === '["content:read"]' && op.operationId !== 'getPreview',
  );
  assert.equal(cached.length, 13);
  for (const op of cached) {
    const headers = op.responses['200'].headers ?? {};
    assert.ok(headers.ETag, `${op.operationId} 200 declares ETag`);
    assert.ok(headers['Cache-Control'], `${op.operationId} 200 declares Cache-Control`);
    assert.ok(op.responses['304'], `${op.operationId} declares 304`);
    const notModified = api.components.responses[String(op.responses['304'].$ref).split('/').pop()!];
    assert.ok(notModified.headers?.ETag && notModified.headers['Cache-Control'], `${op.operationId} 304 declares ETag and Cache-Control`);
    assert.ok(
      (op.parameters ?? [])
        .map((p: any) => (p.$ref ? api.components.parameters[String(p.$ref).split('/').pop()!] : p))
        .some((p: any) => p.in === 'header' && p.name === 'If-None-Match'),
      `${op.operationId} takes If-None-Match`,
    );
  }
  for (const id of ['listServices', 'listCaseStudies', 'listInsights']) {
    assert.ok(ops.get(id).responses['404'], `${id} declares 404`);
  }
});
