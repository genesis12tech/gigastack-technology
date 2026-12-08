import { test } from 'node:test';
import assert from 'node:assert/strict';
import { fixtureTarget, missingOperations, schemaFor, validateFixture } from './spec.ts';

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
  assert.throws(() => fixtureTarget('getSubService/201-x.json'));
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
