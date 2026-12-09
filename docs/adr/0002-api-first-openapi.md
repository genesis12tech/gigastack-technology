# ADR-0002: API-first with an OpenAPI 3.0.3 contract

- Status: Accepted
- Date: 2026-12-08
- Amended 2026-12-08: OpenAPI 3.0.3, Hey API client, fixture layout and `contracts:*` scripts.
- Requirement IDs: FR-A, NFR2

## Context

The site is headless: all content comes from the Laravel API. Both apps must agree on the payloads, and
frontend work should not wait for backend endpoints.

## Decision

`packages/contracts/openapi/openapi.yaml` (OpenAPI 3.0.3, split into `paths/` and `components/`) is the
single source of truth. The workflow for any API change, in one PR:

1. Edit the spec and add or update the matching JSON in `packages/contracts/fixtures/<operationId>/`.
   Every `<key>.json` whose key is not a status code is a 200 response: `default.json` for an operation
   without a path parameter, otherwise the path parameter's value (`getPage/home.json`,
   `getSubService/cms.json`). `<status>.json` is the response for that status (for example `201.json`,
   `404.json`, `422.json`), `<status>-<key>.json` a variant of it, and `request.json` the request body.
2. `pnpm contracts:lint` with `@redocly/cli@^2.87.0`.
3. `pnpm contracts:validate` bundles the spec with Redocly to `dist/openapi.yaml` and `dist/openapi.json`
   (`pnpm contracts:bundle`), then checks every fixture against its schema with Ajv (ADR-0004) and fails
   if an operation has no 200/201 fixture.
4. `pnpm api-client:gen` regenerates `packages/api-client/src/generated` with Hey API
   (`@hey-api/openapi-ts`).
5. Implement it in `apps/cms` under `/api/v1`, with a Pest contract test in `tests/Contract` that
   asserts the response equals the fixture.
6. Consume it in `apps/web` through `@gigastack/api-client` only.

`pnpm contracts:mock` runs `@stoplight/prism-cli@^5.16.0` on port 4010, so `apps/web` can be built
against the spec before the Laravel endpoint exists.

The API is versioned by URL prefix (`/api/v1`). Breaking changes need a new version.

## Alternatives considered

- Code-first (generating the spec from Laravel): the backend would own the contract, and the web app
  would wait for it.
- GraphQL: unnecessary for a content site and adds server complexity.

## Consequences

- Spec, fixtures, client and implementation can't drift silently: CI runs lint, fixture validation,
  client generation and contract tests.
- Generated files are never edited by hand.
