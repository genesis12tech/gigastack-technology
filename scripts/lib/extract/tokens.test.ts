import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { parseTokens } from './tokens.ts';

const page = (name: string) =>
  readFileSync(new URL(`../../../reference/website/gigastack-technology-${name}.html`, import.meta.url), 'utf8');

const home = page('home');
const tokens = parseTokens(home);

test('light holds the :root colour tokens', () => {
  const keys = Object.keys(tokens.light);
  assert.ok(keys.includes('--color-primary'));
  assert.ok(keys.includes('--color-surface-page'));
});

test('dark resolves the --dark-* definitions', () => {
  const expected = home.match(/--dark-surface-page:\s*([^;}]+)/)?.[1].trim();
  assert.ok(expected);
  assert.equal(tokens.dark['--color-surface-page'], expected);
});

test('every dark key exists in light', () => {
  for (const key of Object.keys(tokens.dark)) assert.ok(key in tokens.light, key);
});

test('no value contains var(', () => {
  for (const group of [tokens.light, tokens.dark, tokens.scale]) {
    for (const [k, v] of Object.entries(group)) assert.ok(!v.includes('var('), `${k}: ${v}`);
  }
});

test('scale holds non-colour variables only', () => {
  assert.equal(tokens.scale['--space-4'], '16px');
  assert.equal(tokens.scale['--radius-lg'], '12px');
  assert.equal(tokens.scale['--container-max'], '1200px');
  for (const k of Object.keys(tokens.scale)) assert.ok(!k.startsWith('--dark-'), k);
});

test('token blocks are identical across pages', () => {
  assert.deepEqual(parseTokens(page('about')), parseTokens(page('contact')));
});
