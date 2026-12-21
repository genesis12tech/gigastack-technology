# Launch checklist

From the PRD (*QA, risks and open questions*). Launch when every box is ticked. Each line says how it is
proven and where the proof goes; tick it in the PR or release that proves it, with a link.

Staging must pass all of it first; then production is deployed from a tag (`docs/deploy-hostinger.md`,
section 3) and the production-only lines are done there.

| | Check | How it is proven | Owner | Evidence |
|---|---|---|---|---|
| ☐ | All 48 website routes match `reference/website` within 1 % at 3 sizes and 2 themes, served by the real CMS | `test:e2e:staging` against staging (deploy guide, section 6) | Dev | |
| ☐ | Lighthouse budgets met on the 4 budget pages | `pnpm --filter @gigastack/web lighthouse` in CI (NFR-01, NFR-09) | Dev | |
| ☐ | Contract suites green in both apps against the same spec and fixtures | CI: `contracts`, `web`, `cms` jobs on the release commit | Dev | |
| ☐ | Migrations and contract tests green on MySQL 8.4 and the production MariaDB version | CI matrix; production `SELECT VERSION();` equals the CI pin | Dev | |
| ☐ | Publish, unpublish, slug change and settings publish reach the live site in under 60 s | `test:e2e:integration` against staging (publish, slug, settings specs) | Dev | |
| ☐ | Unverified case-study results and failing contrast both block publishing | CMS Pest suites (C4, C7) in CI; once by hand on staging | Dev | |
| ☐ | Enquiry on the website → lead with LD reference + email; CSV opens correctly in Excel | `enquiry.spec.ts` on staging; by hand: the email arrived, the CSV opens in Excel | Dev + Lead Manager | |
| ☐ | Each CMS role reaches only its areas, in the UI and through the API | CMS Pest authorization and API suites in CI; once by hand per role on staging | Dev | |
| ☐ | No analytics cookies before consent; maintenance mode and redirects work | `settings.spec.ts` and `slug.spec.ts` on staging | Dev | |
| ☐ | Nightly backups run and a restore drill succeeded | `backup:list` shows a nightly backup on production; drill logged in the deploy guide, 5.3 | Ops | |
| ☐ | Demo users removed; real accounts invited; API tokens rotated for production | Real Lead Manager and Content Editor accepted invites; `users:remove-demo --force`; new tokens, old revoked (deploy guide, 7) | Administrator | |
| ☐ | Approved legal text published; real phone and WhatsApp numbers replace +91 98300 00000 | Privacy and Terms published with effective dates; Site settings → Contact | Business | |
| ☐ | Stephanie signs off on staging | Written approval | Stephanie | |

Also before the tag:

- ☐ `composer audit` has no advisory left for `laravel/framework`, `symfony/*` or `guzzlehttp/guzzle`
  (38 open on 2026-12-21, all in packages that were already locked; update them in their own PR).
- ☐ The staging-only e2e Administrator does not exist on production.
- ☐ Production uses real Turnstile keys and `SITE_ENV=production`; `robots.txt` allows crawling.
