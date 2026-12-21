/**
 * C7 (FR-C16): theme.ts gives the shared fixture's tokens and contrast rows for every brand set. The
 * PHP twin (GenerateTheme, ContrastCheck) is tested against the same fixture.
 * Run: pnpm --filter cms test:theme
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';
import fixture from '../../../../packages/tokens/theme-fixture.json' with { type: 'json' };
import tokens from '../../../../packages/tokens/tokens.json' with { type: 'json' };
import { contrastRows, generateTheme } from './theme.ts';

for (const c of fixture.cases) {
  test(`${c.name}: every derived token matches the fixture`, () => {
    const theme = generateTheme(c.input);
    for (const part of ['light', 'dark', 'scale'] as const) {
      for (const [token, value] of Object.entries(c.expected[part])) {
        assert.equal(theme[part][token], value, `${part} ${token}`);
      }
    }
  });

  test(`${c.name}: the contrast rows match the fixture`, () => {
    const rows = contrastRows(c.input, c.contrast as Parameters<typeof contrastRows>[1]);
    assert.equal(rows.length, c.expected.rows.length);
    rows.forEach((row, i) => {
      const want = c.expected.rows[i];
      assert.deepEqual([row.label, row.fg, row.bg, row.min, row.note, row.ok], [want.label, want.fg, want.bg, want.min, want.note, want.ok]);
      assert.ok(Math.abs(row.ratio - want.ratio) < 0.005, `${row.label}: ${row.ratio} vs ${want.ratio}`);
    });
  });
}

test('tokens that no brand colour drives are copied from tokens.json', () => {
  const theme = generateTheme(fixture.defaults);
  assert.equal(theme.light['--color-error-text'], tokens.light['--color-error-text']);
  assert.equal(theme.dark['--color-surface-page'], tokens.dark['--color-surface-page']);
  assert.equal(theme.scale['--radius-md'], tokens.scale['--radius-md']);
});

test('the ratio is WCAG: #FFFFFF on #FFFFFF is 1, #000000 on #FFFFFF is 21', () => {
  const ink = contrastRows({ ...fixture.defaults, text: '#000000', page: '#FFFFFF' }, { oHeader: '', oFooter: '', oLink: '', footerBg: 'dark', announce: false, announceStyle: 'gradient' })[0];
  assert.equal(ink.ratio, 21);
  const blank = contrastRows({ ...fixture.defaults, text: '#FFFFFF', page: '#FFFFFF' }, { oHeader: '', oFooter: '', oLink: '', footerBg: 'dark', announce: false, announceStyle: 'gradient' })[0];
  assert.equal(blank.ratio, 1);
  assert.equal(blank.ok, false);
});
