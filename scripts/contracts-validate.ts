import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { listFixtures, loadSpec, missingOperations, validateFixture } from './lib/contracts/spec.ts';

const spec = loadSpec();
const dir = fileURLToPath(new URL('../packages/contracts/fixtures', import.meta.url));
const fixtures = listFixtures(dir);
let failed = false;

for (const rel of fixtures) {
  try {
    const data = JSON.parse(readFileSync(join(dir, rel), 'utf8'));
    const r = validateFixture(spec, rel, data);
    if (r.ok) console.log(`ok   ${rel}`);
    else {
      failed = true;
      console.log(`FAIL ${rel}`);
      for (const e of r.errors) console.log(`       ${e}`);
    }
  } catch (e) {
    failed = true;
    console.log(`FAIL ${rel}: ${(e as Error).message}`);
  }
}

const missing = missingOperations(spec, fixtures);
for (const id of missing) console.log(`MISSING fixture for operation ${id}`);
if (missing.length) failed = true;

console.log(`${fixtures.length} fixtures checked, ${missing.length} operations missing a fixture`);
process.exit(failed ? 1 : 0);
