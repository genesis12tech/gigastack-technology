import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { listFixtures, loadSpec, missingOperations, validateFixture } from './lib/contracts/spec.ts';

/** Each bundled spec with its fixtures: the CMS API, and the website's own endpoints (W5). */
const SETS = [
  { name: 'openapi', spec: '../packages/contracts/dist/openapi.json', fixtures: '../packages/contracts/fixtures' },
  { name: 'website', spec: '../packages/contracts/dist/website.json', fixtures: '../packages/contracts/fixtures-website' },
];

let failed = false;

for (const set of SETS) {
  const spec = loadSpec(fileURLToPath(new URL(set.spec, import.meta.url)));
  const dir = fileURLToPath(new URL(set.fixtures, import.meta.url));
  const fixtures = listFixtures(dir);
  console.log(`== ${set.name}`);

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

  let missing: string[] = [];
  try {
    missing = missingOperations(spec, fixtures);
  } catch (e) {
    failed = true;
    console.log(`FAIL ${(e as Error).message}`);
  }
  for (const id of missing) console.log(`MISSING fixture for operation ${id}`);
  if (missing.length) failed = true;

  console.log(`${set.name}: ${fixtures.length} fixtures checked, ${missing.length} operations missing a fixture`);
}
process.exit(failed ? 1 : 0);
