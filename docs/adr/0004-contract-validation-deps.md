# ADR-0004: ajv and ajv-formats for contract fixture validation

- Status: Accepted
- Date: 2026-12-08
- Requirement IDs: NFR2, FR-A

## Context

Every fixture in `packages/contracts/fixtures/` must conform to the OpenAPI schema for its operation, or
the contract is not trustworthy. The PRD names `osteel/openapi-httpfoundation-testing` for this, but it is
PHP-only: it covers the Pest contract tests in `apps/cms`, not the TypeScript side. The fixtures are
validated in the monorepo root, before either app consumes them, so a TypeScript validator is needed.

## Decision

Add `ajv@^8.20.0` and `ajv-formats@^3.0.1` as root devDependencies. `scripts/lib/contracts/spec.ts`
compiles the schemas of the Redocly JSON bundle (`packages/contracts/dist/openapi.json`) with Ajv
(`strict: false`, `allErrors: true`) and checks each fixture against its operation. Ajv 8 understands the
OpenAPI 3.0 `nullable` keyword natively. `ajv-formats` supplies `date-time`, `uri`, `email` and the other
formats the spec uses. They are dev-only tooling and are not shipped in either app.

## Alternatives considered

- Prism request/response validation: needs a running server and does not check fixtures in isolation.
- Hand-written checks: they drift from the spec.
- Validating only in PHP: leaves the web side's fixtures unchecked.

## Consequences

- `pnpm contracts:validate` fails CI when a fixture drifts from the spec or an operation has no fixture.
- Two small, widely used dev dependencies to keep updated.
