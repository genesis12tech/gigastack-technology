# ADR-0003: Accept the framework starters' own dependencies

- Status: Accepted
- Date: 2026-12-08
- Requirement IDs: none (F0 housekeeping)

## Context

CLAUDE.md allows no dependency outside the PRD package tables without an ADR. The F0 skeleton
was created with `laravel new` and `create-next-app`, and the website audit needs an HTML parser.
That brings in packages the PRD tables don't list.

## Decision

Accept these packages as part of the F0 skeleton. Each one is either part of the framework
starter's own tooling or needed by an F0 deliverable:

| Package | Workspace | Why |
| --- | --- | --- |
| laravel/tinker | apps/cms (runtime) | Laravel starter; REPL used by Laravel Boost |
| laravel/pail | apps/cms (dev) | Laravel starter; log tailing in `composer dev` |
| fakerphp/faker | apps/cms (dev) | Laravel starter; model factories for tests |
| mockery/mockery | apps/cms (dev) | Laravel starter; test doubles |
| nunomaduro/collision | apps/cms (dev) | Laravel starter; test error output |
| vite, laravel-vite-plugin | apps/cms (dev, npm) | Laravel starter; builds the admin CSS/JS with @tailwindcss/vite |
| concurrently, @laravel/multiplex (optional) | apps/cms (dev, npm) | Laravel starter; runs server, queue, logs and Vite together in `composer dev` |
| playwright | apps/cms (dev, npm) | Browser runtime for pestphp/pest-plugin-browser (PRD table) |
| eslint-config-next, @types/* | apps/web (dev) | Next.js starter; lint rules and types |
| jsdom | root (dev) | Parses reference/website in scripts/audit-website.ts. Already a PRD dev dependency of apps/web. |

## Alternatives considered

- Remove the starter packages. That breaks the frameworks' documented `dev` and test workflows
  for no gain.
- One ADR per package. That's noise for packages the framework chooses, not us.

## Consequences

Any package not in the PRD tables or in this ADR still needs its own ADR.
