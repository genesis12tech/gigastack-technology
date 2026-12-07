# Gigastack Technology: Product Requirements

Company: Gigastack Technology Pvt Ltd · Domain: gigastacktechnology.in · Tagline: "Innovate. Create. Elevate."

> Stub created in phase F0. Requirement content still to be written. IDs are stable once assigned;
> commits and PRs reference them.

## Architecture summary

API-first (headless). `apps/cms` (Laravel) owns content and serves `/api/v1/*`. `apps/web` (Next.js)
renders the public site and reads content only through `@gigastack/api-client`, which is generated
from `packages/contracts/openapi`. See ADR-0001 and ADR-0002.

## FR-W: Website (apps/web)

| ID     | Requirement | Phase |
| ------ | ----------- | ----- |
| FR-W1  | _TBD_       | W1    |

## FR-C: CMS (apps/cms admin)

| ID     | Requirement | Phase |
| ------ | ----------- | ----- |
| FR-C1  | _TBD_       | C1    |

## FR-A: API (apps/cms `/api/v1`)

| ID     | Requirement                                                   | Phase |
| ------ | ------------------------------------------------------------- | ----- |
| FR-A1  | `GET /api/v1/health` reports API status (contract: `getHealth`) | F0    |

## NFR: Non-functional

| ID    | Requirement                                                                           |
| ----- | ------------------------------------------------------------------------------------- |
| NFR1  | Migrations pass on MySQL 8.4 (local) and MariaDB (production); utf8mb4_unicode_ci.    |
| NFR2  | Every API response matches the OpenAPI contract, verified by contract tests in CI.   |
