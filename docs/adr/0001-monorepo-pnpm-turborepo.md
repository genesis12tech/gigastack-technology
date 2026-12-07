# ADR-0001: Monorepo with pnpm workspaces and Turborepo

- Status: Accepted
- Date: 2026-12-08
- Requirement IDs: NFR

## Context

The website (Next.js) and CMS/API (Laravel) ship together and share one API contract. Keeping them in
separate repositories makes contract changes span several PRs and drift.

## Decision

One repository with this layout:

- `apps/cms`: Laravel (CMS and `/api/v1`). PHP dependencies via Composer, inside the app.
- `apps/web`: Next.js site.
- `packages/contracts`: OpenAPI spec and fixtures.
- `packages/api-client`: TypeScript types and client generated from the spec.
- `packages/config`: shared tsconfig and Prettier presets.
- `reference/`: approved designs. `docs/`: PRD and ADRs.

JS tooling: pnpm workspaces (`pnpm@12.26.0`, pinned through `packageManager` and Corepack) and
Turborepo (`turbo@^2.11.14`, root devDependency) for task orchestration and caching. Laravel tasks are
exposed to Turbo through `apps/cms/package.json` scripts that call Composer and Artisan.

Rules: apps never import from each other; shared code lives in `packages/*`.

## Alternatives considered

- Nx: more features than needed and heavier configuration.
- npm workspaces without Turbo: no task graph or caching.
- Two repositories: contract changes could not land atomically.

## Consequences

- One PR can change the spec, client and both apps together.
- Contributors need Node 22+, Corepack (for pnpm), PHP 8.4 and Composer.
- The npm lockfile is replaced by `pnpm-lock.yaml`.
