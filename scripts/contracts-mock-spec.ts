// Writes packages/contracts/dist/openapi.mock.json: the bundled spec with every fixture embedded
// as a named response example, for `prism mock` (Prefer: example=<key>).
import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { buildMockSpec } from './lib/contracts/mock-spec.ts';
import { loadSpec } from './lib/contracts/spec.ts';

const root = join(dirname(fileURLToPath(import.meta.url)), '..', 'packages', 'contracts');
const out = join(root, 'dist', 'openapi.mock.json');
const mock = buildMockSpec(loadSpec(join(root, 'dist', 'openapi.json')), join(root, 'fixtures'));
mkdirSync(dirname(out), { recursive: true });
writeFileSync(out, JSON.stringify(mock));
console.log(`wrote ${out}`);
