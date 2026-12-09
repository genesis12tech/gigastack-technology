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

Every response property is listed in `required`. A value that can be absent is `nullable: true` and sent
as `null`; keys are never omitted. Follow the same rule for new fields. (The only optional response key is
the RFC 9457 `Problem.detail`. Request bodies such as `EnquiryRequest` require only what the form requires.)

1. Check the field against `docs/audit-cms.md`. If a CMS screen edits it, copy its type, required flag,
   limit (`maxLength`, `maxItems`, `minimum`, `pattern`, options) into the schema. The audit is the source
   of limits; do not invent them.
2. If no CMS screen edits it, tag the property (or the whole schema) `x-cms: none`. Do not drop the field:
   the website still renders it.
3. Add the field to every affected fixture, then run the checks above.

## Serialising responses

- **An empty JSON object is `{}`, never `[]`.** This covers `Problem.errors` (`{}` when there are no field
  errors) and the token maps in Settings `theme.tokens`. Laravel serialises an empty PHP array as `[]`; the
  PHP OpenAPI validator accepts that for an object schema, but the generated Zod schema rejects it, so the
  website would fail on a response the CMS tests passed. Return `new stdClass()` or an `ArrayObject` (or
  cast with `(object)`) for empty maps, and make the Pest contract tests compare the response with the exact
  fixture JSON (`assertExactJson` on the decoded fixture), not only validate it against the schema.

## Validating responses in the website

The generated Zod schemas in `packages/api-client` are not strict (unknown keys are stripped, not
rejected), and the SDK returned by `createApiClient` does not validate responses: it returns the parsed JSON
typed as the response type. Web code that needs a checked value must call the schema itself, for example
`zSubService.parse(data)` (or `safeParse`) on the result before rendering it.

## Using the mock

`pnpm contracts:mock` serves every fixture through Prism on `http://localhost:4010` (no `/api/v1` prefix).
Send `Authorization: Bearer <anything>`; Prism checks the header is present, not the token.

- **Prism does not route on path parameters.** For any path with a parameter it returns the first example
  of that response, whatever the URL says: `GET /case-studies/logistics-saas` without a header returns the
  first case study. In mock mode every request for a parametrised path must send
  `Prefer: example=<key>`, where `<key>` is the fixture key of the last path parameter (the fixture file
  name without `.json`):

  ```sh
  curl -H 'Authorization: Bearer test' -H 'Prefer: example=cms' http://localhost:4010/services/web-development/cms
  curl -H 'Authorization: Bearer test' -H 'Prefer: example=logistics-saas' http://localhost:4010/case-studies/logistics-saas
  ```

  `getPreview` has a single fixture, `default`. Paths without parameters (`/settings`, `/navigation`, the
  lists) have one `default` example and need no header.
- **404s are only returned on request.** Send `Prefer: code=404, example=404`:

  ```sh
  curl -H 'Authorization: Bearer test' -H 'Prefer: code=404, example=404' http://localhost:4010/insights/does-not-exist
  ```

  Without that header an unknown slug returns `200` with the first example, not a 404. Code that handles
  "not found" must be tested with the header (or against the real CMS).
- Other error fixtures work the same way: `Prefer: code=422, example=422` on `POST /enquiries`.
- `pnpm contracts:smoke` sends exactly these headers for every fixture and prints each request as a
  `curl` line, so its output is a working list of mock calls.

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

Removing or renaming a field, tightening a type or making a nullable field non-nullable is breaking. Do not
change `/api/v1`. Add the new shape under `/api/v2` and keep `/v1` until the website has moved. Adding a
field to a response (required and, if it can be empty, nullable; see "Add a field") or adding a new
endpoint is not breaking. Adding a required field to a request body (such as `EnquiryRequest`, which has
`additionalProperties: false`) is breaking.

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
