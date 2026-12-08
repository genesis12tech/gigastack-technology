# API change process

The OpenAPI spec in `packages/contracts/openapi` is the only contract between `apps/web` and `apps/cms`
(ADR-0002). Apps never import from each other. This page is for engineers working on either app.
Requirement IDs: FR-A01 (reads), FR-A02 (enquiries), FR-A04 (contract conformance), NFR2.

## One PR, in this order

Any change to the API ships in a single PR, in this order:

1. Change the spec (`packages/contracts/openapi`) and the fixtures (`packages/contracts/fixtures`).
2. `pnpm contracts:lint`: the spec is valid and follows the Redocly rules.
3. `pnpm contracts:validate`: bundles the spec, then checks every fixture against its operation's schema
   and fails if an operation has no fixture.
4. `pnpm contracts:smoke`: serves the fixtures through Prism and checks each operation responds.
5. `pnpm api-client:gen`: regenerates `packages/api-client/src/generated` (git-ignored, never edit by hand).
   It needs the bundle, which `contracts:validate` or `pnpm contracts:bundle` produces first.
6. CMS: update the Laravel contract test so the real response matches the spec.
7. Web: change the website to use the new or changed types.

CI runs the same checks, so a PR that skips a step fails.

## Fixture naming

Fixtures live at `packages/contracts/fixtures/<operationId>/<key>.json`.

| File                     | Meaning                                                   |
| ------------------------ | --------------------------------------------------------- |
| `<slug>.json`            | A `200` response. The key is the path parameter (`home`). |
| `NNN.json`               | The response for status `NNN` (`422.json`).               |
| `NNN-key.json`           | A variant response for status `NNN`.                      |
| `request.json`           | The request body (for example `createEnquiry`).           |

An operation with no path parameter uses a single `200` fixture named after its key.

## Add an endpoint

1. Add a path file under `openapi/paths/` and reference it from `openapi/openapi.yaml`. Give it a unique
   `operationId`; the fixture folder is named after it.
2. Add response schemas under `openapi/components/schemas/`. Errors use `application/problem+json`.
3. Add fixtures for the `200` response and every documented error (see naming above).
4. Run the checks in the order above, then add the CMS contract test and the web call.

## Add a field

1. Check the field against `docs/audit-cms.md`. If a CMS screen edits it, copy its type, required flag,
   limit (`maxLength`, `maxItems`, `minimum`, `pattern`, options) into the schema. The audit is the source
   of limits; do not invent them.
2. If no CMS screen edits it, tag the property (or the whole schema) `x-cms: none`. Do not drop the field:
   the website still renders it.
3. Add the field to every affected fixture, then run the checks above.

## Regenerating fixtures

- Reference-derived content (everything the website renders today) is generated, not written. Run
  `pnpm contracts:extract`. It rebuilds `packages/contracts/fixtures` and `packages/tokens/tokens.json` from
  `reference/website` and cross-checks them against `reference/cms`. It is idempotent and CI checks that it
  leaves both unchanged. Never hand-edit those files; if the output is wrong, fix the extractor or the
  reference (the reference is read-only without an approved design change).
- CMS-owned data (content authors change after launch) is not extracted again. Once the CMS is the source,
  the contract test and the seeders use the fixtures as examples, and a data change is not an API change.
  A shape change still follows the one-PR order.

## Breaking changes

Removing or renaming a field, tightening a type or making an optional field required is breaking. Do not
change `/api/v1`. Add the new shape under `/api/v2` and keep `/v1` until the website has moved. Adding an
optional field or a new endpoint is not breaking.

## Commands

All run from the repo root.

| Command                    | What it does                                                          |
| -------------------------- | --------------------------------------------------------------------- |
| `pnpm contracts:lint`      | Lints the OpenAPI spec with Redocly.                                  |
| `pnpm contracts:bundle`    | Bundles the spec to `packages/contracts/dist`.                        |
| `pnpm contracts:validate`  | Bundles, then validates every fixture against the spec.               |
| `pnpm contracts:extract`   | Regenerates fixtures and tokens from `reference/website`.             |
| `pnpm contracts:mock`      | Starts the Prism mock on `:4010` serving the fixtures.                |
| `pnpm contracts:smoke`     | Checks each operation against the Prism mock.                         |
| `pnpm api-client:gen`      | Regenerates the typed SDK and Zod schemas in `packages/api-client`.   |
| `pnpm test:scripts`        | Runs the tests for the scripts above.                                 |
| `pnpm build` / `test` / `lint` / `typecheck` | Turborepo runs across all packages.               |
