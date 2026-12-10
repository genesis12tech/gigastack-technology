# Gigastack Technology monorepo

Website (apps/web, Next.js) + CMS and API (apps/cms, Laravel), API-first.
Company: Gigastack Technology Pvt Ltd. Domain: gigastacktechnology.in. Tagline: "Innovate. Create. Elevate."
PRD: docs/prd.md. Requirement IDs (FR-W, FR-C, FR-A, NFR) are referenced in commits and PRs.

## Non-negotiables
- reference/website and reference/cms are the approved designs. Port them faithfully; never redesign,
  rename fields or rewrite copy. If code and reference disagree, the reference wins; ask before deviating.
- packages/contracts/openapi is the only contract between apps. Change the spec and fixtures first,
  regenerate packages/api-client, then change the apps, in one PR.
- Apps never import from each other.
- No new dependency without an ADR in docs/adr/.

## Tooling
- pnpm workspaces + Turborepo. Root commands: pnpm dev, pnpm build, pnpm test, pnpm lint, pnpm typecheck.
- pnpm contracts:lint, pnpm contracts:mock (Prism on :4010), pnpm api-client:gen, pnpm cms:data (CMS laravel-data
  classes from the contract; generated, never edited by hand).
- Local DB: MySQL 8.4 via docker compose up -d mysql.

## Databases
- Local MySQL 8.4, production MariaDB. utf8mb4 / utf8mb4_unicode_ci everywhere. Query JSON only through
  the query builder. No MySQL-only SQL. Migrations must pass on both in CI.

## Workflow
- One phase per branch phase/<id>-<name> (ids F0, F1, W1-W5, C1-C8, I1). Start in plan mode, list the
  files you will touch, wait for "go". Stop at each gate with a summary and test results.
- Conventional commits referencing requirement IDs.