# ADR-0002: API-first with an OpenAPI 3.1 contract

- Status: Accepted
- Date: 2026-12-08
- Requirement IDs: FR-A, NFR2

## Context

The site is headless: all content comes from the Laravel API. Both apps must agree on the payloads, and
frontend work should not wait for backend endpoints.

## Decision

`packages/contracts/openapi/openapi.yaml` (OpenAPI 3.1, split into `paths/` and `components/`) is the
single source of truth. The workflow for any API change, in one PR:

1. Edit the spec and add or update the matching JSON in `packages/contracts/fixtures/`.
2. `pnpm contracts:lint` with `@redocly/cli@^2.87.0`.
3. `pnpm api-client:gen` with `openapi-typescript@^7.13.0` and `typescript@^7.0.2`, which regenerates
   `packages/api-client/src/generated`.
4. Implement it in `apps/cms` under `/api/v1`, with a Pest contract test in `tests/Contract` that
   asserts the response equals the fixture.
5. Consume it in `apps/web` through `@gigastack/api-client` only.

`pnpm contracts:mock` runs `@stoplight/prism-cli@^5.16.0` on port 4010, so `apps/web` can be built
against the spec before the Laravel endpoint exists.

The API is versioned by URL prefix (`/api/v1`). Breaking changes need a new version.

## Alternatives considered

- Code-first (generating the spec from Laravel): the backend would own the contract, and the web app
  would wait for it.
- GraphQL: unnecessary for a content site and adds server complexity.

## Consequences

- Spec, fixtures, client and implementation can't drift silently: CI runs lint, client generation and
  contract tests.
- Generated files are never edited by hand.
