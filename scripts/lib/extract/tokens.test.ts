import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { parseTokens, withComponentTokens } from './tokens.ts';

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

test('component tokens come from their reference rules, in tokens.json order (W2 shell)', () => {
  const cms = readFileSync(new URL('../../../reference/cms/gigastack-technology-site-settings.html', import.meta.url), 'utf8');
  const all = withComponentTokens(tokens, { website: home, cms });
  assert.equal(all.light['--color-whatsapp'], '#1FAF5A');
  assert.equal(all.light['--color-text-on-whatsapp'], '#FFFFFF');
  assert.deepEqual(
    Object.fromEntries(['--space-0-5', '--space-2-5', '--size-fab', '--size-bullet', '--offset-reveal', '--offset-offscreen'].map((k) => [k, all.scale[k]])),
    { '--space-0-5': '2px', '--space-2-5': '10px', '--size-fab': '52px', '--size-bullet': '6px', '--offset-reveal': '6px', '--offset-offscreen': '100px' },
  );
  const scaleKeys = Object.keys(all.scale);
  assert.deepEqual(scaleKeys.slice(scaleKeys.indexOf('--space-0-5'), scaleKeys.indexOf('--space-0-5') + 4), ['--space-0-5', '--space-1', '--space-2', '--space-2-5']);
  assert.equal(all.dark['--color-whatsapp'], undefined);
  assert.equal(Object.keys(all.scale).length, Object.keys(tokens.scale).length + 6);
});

test('a component token whose reference rule is gone fails the extract', () => {
  assert.throws(() => withComponentTokens(tokens, { website: home, cms: '<style>.pv-fab{width:52px}</style>' }), /--color-whatsapp: no background in \.pv-fab\.wa/);
});
