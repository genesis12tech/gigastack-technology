import { test } from 'node:test';
import assert from 'node:assert/strict';
import { fileURLToPath } from 'node:url';
import { loadSpec, validateFixture } from '../contracts/spec.ts';
import { extractLegal, fixtureFor, notFound } from './legal.ts';

const DIST = fileURLToPath(new URL('../../../packages/contracts/dist/openapi.json', import.meta.url));
const terms = extractLegal('terms');
const privacy = extractLegal('privacy-policy');

test('terms sections are numbered contiguously from 1', () => {
  assert.ok(terms.sections.length > 0);
  assert.deepEqual(
    terms.sections.map((s) => s.number),
    terms.sections.map((_, i) => i + 1),
  );
  assert.equal(terms.sections[0].heading, 'About these terms');
  assert.equal(terms.title, 'Terms & Conditions');
});

test('privacy headings match the legal editor and website', () => {
  assert.deepEqual(
    privacy.sections.slice(0, 3).map((s) => s.heading),
    ['Who we are', 'What information we collect', 'How we use your information'],
  );
  assert.equal(privacy.slug, 'privacy-policy');
});

test('a null effective date passes; a placeholder string does not', () => {
  const spec = loadSpec(DIST);
  assert.equal(privacy.effectiveDate, null);
  assert.deepEqual(validateFixture(spec, 'getLegalPage/privacy-policy.json', privacy).errors, []);
  assert.deepEqual(validateFixture(spec, 'getLegalPage/terms.json', { ...terms, effectiveDate: '2026-12-01' }).errors, []);
  assert.equal(validateFixture(spec, 'getLegalPage/terms.json', { ...terms, effectiveDate: '[to be supplied]' }).ok, false);
});

test('draft legal pages answer 404 with a Problem', () => {
  const spec = loadSpec(DIST);
  const p = notFound();
  assert.equal(p.status, 404);
  assert.deepEqual(validateFixture(spec, 'getLegalPage/404.json', p).errors, []);
});

test('fixtureFor maps the two legal files and nothing else', () => {
  assert.equal(fixtureFor('gigastack-technology-privacy-policy.html'), 'getLegalPage/privacy-policy.json');
  assert.equal(fixtureFor('gigastack-technology-terms.html'), 'getLegalPage/terms.json');
  assert.equal(fixtureFor('gigastack-technology-home.html'), null);
});

test('legal pages show no CTA band (none on the reference pages)', () => {
  assert.equal(terms.showCtaBand, false);
  assert.equal(privacy.showCtaBand, false);
});
