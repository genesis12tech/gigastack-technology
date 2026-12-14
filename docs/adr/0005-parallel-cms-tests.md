# ADR-0005: Run the CMS test suite in parallel

- Status: Accepted
- Date: 2026-12-14
- Requirement IDs: NFR-04, NFR-12

## Context

The apps/cms Pest suite takes more than 20 minutes on one process, and every phase gate needs a full green run. It has Unit, Feature, Database, Contract and Browser suites: 637 tests at the end of C4 step 1, around 120 of them in Chromium with axe checks and screenshots in two themes. It slows every gate and pushes development towards running fewer tests.

Pest 4 can run tests in parallel (`php artisan test --parallel`) through `brianium/paratest`, which `pestphp/pest` already requires (`^7.20`). That makes it a dependency we already install, not a new one. This ADR records the decision because it changes how tests use the database.

## Decision

- Run the CMS suite with `php artisan test --parallel`, locally and in CI (the `test` scripts in apps/cms and the CI test step). There's no new package: paratest comes with `pestphp/pest` 4.
- Each worker gets its own database. Laravel's parallel testing creates `testing_test_<n>` from `DB_DATABASE`, migrates it and reuses it on later runs (`--recreate-databases` starts them again).
  - **Locally:** the `gigastack` MySQL user is granted all privileges on `testing%` databases (`docker/mysql/create-testing-database.sql`), so it can create them. An existing local volume needs the same grant once, run as root.
  - **CI:** it connects as root, so nothing changes there.
- The Database suite changes the schema itself (migrations down and up, outside a transaction). In parallel it does that in its own worker's database, so it can't disturb other tests.
- Tests must not depend on order or on shared state outside their database (files, caches). Pest browser tests run one server and browser per worker.

## Alternatives considered

- **Keep running serially:** about 13 minutes per full run, and the suite grows with every C phase.
- **SQLite in memory:** fast, but CLAUDE.md requires MySQL locally and MariaDB in production, with migrations proven on both. SQLite would hide engine differences.
- **Only trimming slow tests:** worth doing as well, and done in C4. `seedLiveSite()` (tests/Support/LiveSite.php) runs the seeders once per process, keeps the seeded rows in memory and writes them back for each later test. That took the two service feature files from 629 s to 124 s. On its own, though, it doesn't scale with the number of tests.

## Consequences

- Measured on the development machine (18 logical cores, MySQL 8.4 in Docker) on 2026-12-14, 637 tests, with `seedLiveSite()` in place:

  | Run | Duration | Result |
  | --- | --- | --- |
  | `php artisan test` (serial) | 1,276 s | 637 passed |
  | `php artisan test --parallel` | 177 s | 637 passed |

  The gain in CI will be smaller, since hosted runners have fewer cores.
- Measured in CI on the C4 pull request (#8, run 49332901882, GitHub-hosted `ubuntu-latest`, 4 workers) on 2026-12-14, 891 tests including the Browser suite:

  | Database | Test step | Result |
  | --- | --- | --- |
  | MySQL 8.4 | 116 s (2 min 1 s with start-up) | 891 passed |
  | MariaDB 12.3.4 | 120 s (2 min 6 s with start-up) | 891 passed |

  Installing Playwright's Chromium adds about 25 s per job. The whole cms job takes about 3.5 minutes.
- Each worker holds its own MySQL database; disk use grows with the worker count.
- A test that only passes alone or in a set order becomes a visible failure. That's useful, but it may need fixes.
- Locally a browser worker sometimes stops answering, which leaves the run waiting forever (seen twice during C4; the file passes alone). The cms CI job has a 45-minute limit so a hang can't hold a runner.
