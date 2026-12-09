import { test } from 'node:test';
import assert from 'node:assert/strict';
import { existsSync, mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { pathToFileURL } from 'node:url';
import { runAll, staleFixtures } from './extract-fixtures.ts';

const tmp = () => mkdtempSync(join(tmpdir(), 'extract-fixtures-'));

test('staleFixtures lists every file on disk that was not produced, whatever its extension', () => {
  const dir = tmp();
  try {
    for (const f of ['getPage/home.json', 'getPage/old-page.json', 'getService/notes.txt', '.gitkeep']) {
      mkdirSync(dirname(join(dir, f)), { recursive: true });
      writeFileSync(join(dir, f), '{}\n');
    }
    assert.deepEqual(staleFixtures(['getPage/home.json'], dir), ['getPage/old-page.json', 'getService/notes.txt']);
    assert.deepEqual(staleFixtures(['getPage/home.json', 'getPage/old-page.json', 'getService/notes.txt'], dir), []);
    assert.deepEqual(staleFixtures([], join(dir, 'missing')), []);
  } finally {
    rmSync(dir, { recursive: true, force: true });
  }
});

test('runAll fails with the list of committed fixtures it no longer produces', () => {
  const dir = tmp();
  try {
    mkdirSync(join(dir, 'fixtures', 'getPage'), { recursive: true });
    writeFileSync(join(dir, 'fixtures', 'getPage', 'old-page.json'), '{}\n');
    const fixtures = pathToFileURL(join(dir, 'fixtures') + '/');
    const tokens = pathToFileURL(join(dir, 'tokens.json'));
    assert.throws(() => runAll({ fixtures, tokens }), (e: Error) => {
      assert.match(e.message, /1 fixture file\(s\) are no longer produced/);
      assert.match(e.message, /fixtures\/getPage\/old-page\.json/);
      assert.doesNotMatch(e.message, /getPage\/home\.json/);
      return true;
    });
    // The produced fixtures are still written, so the error is the only thing left to fix.
    assert.ok(existsSync(join(dir, 'fixtures', 'getPage', 'home.json')));
    rmSync(join(dir, 'fixtures', 'getPage', 'old-page.json'));
    const again = runAll({ fixtures, tokens });
    assert.equal(again.written.length, 0);
  } finally {
    rmSync(dir, { recursive: true, force: true });
  }
});
