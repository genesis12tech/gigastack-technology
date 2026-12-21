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
| FR-A1  | `GET /api/v1/health` reports API status (contract: `getHealth`) | F1 (contract), C8 (implementation) |
| FR-A01 | See FR-A01 in the API table below. Contract: `getSettings`, `getNavigation`, `getPage`, `getLegalPage`, `listServices`, `getService`, `getSubService`, `listCaseStudies`, `getCaseStudy`, `listInsights`, `getInsight`, `listRedirects`, `getSitemap`; also `getPreview`, which serves drafts to the signed preview link | F1 (contract), C8 (implementation) |
| FR-A02 | See FR-A02 below. Contract: `createEnquiry` | F1 (contract), C8 (implementation) |
| FR-A04 | See FR-A04 below. In F1: fixtures checked in CI by `contracts:validate` and `contracts:smoke` (NFR2) | F1 (contract), C8 (implementation) |

## NFR: Non-functional

| ID    | Requirement                                                                           |
| ----- | ------------------------------------------------------------------------------------- |
| NFR1  | Migrations pass on MySQL 8.4 (local) and MariaDB (production); utf8mb4_unicode_ci.    |
| NFR2  | Every API response matches the OpenAPI contract, verified by contract tests in CI.   |









Gigastack Technology — PRD and Monorepo Build Plan
Product summary
Gigastack Technology gets a public website at gigastacktechnology.in and a CMS that runs it, built as one API-first monorepo. A Next.js 16.5 app renders the 48 approved website pages; a Laravel 13 app gives the team a Blade + Livewire admin built from the 83 approved CMS screens and states and serves all content through a versioned REST API defined before either side is coded.
Approver: Stephanie (Administrator). Sources of truth: the Gigastack Technology Website preview (final UI S01–S14) and the Gigastack Technology CMS Demo (final UI S15–S36).
Problem
The agency needs a site that explains five service lines and 27 sub-services, proves delivery with case studies, and turns visitors into enquiries. The team must change copy, images, SEO, menus and even brand colours without a developer, and work every enquiry from one inbox.
Goals
1.	Ship all 48 website pages pixel-faithful to the approved design, in light and dark, at desktop, tablet and phone sizes.
2.	Let non-developers publish any content or design-setting change to the live site within 60 seconds, with drafts, confirmation and history.
3.	Capture every website enquiry as a numbered lead that Lead Managers can work and export.
4.	Keep one contract between website and CMS so either side can change without breaking the other.
5.	Run both apps on the existing Hostinger Cloud Startup plan.
Users and roles
User	Uses	Can do
Website visitor	Website	Browse services, case studies and insights; send an enquiry; choose theme and cookies
Administrator	CMS	Everything, including Users and Roles and Site settings; with "manage code", also custom scripts and CSS
Lead Manager	CMS	Leads only: view, update status and notes, export CSV
Content Editor	CMS	Pages, services, case studies, insights, media
Scope
In scope (v1)	Out of scope (v1)
48 website routes: home, about, services hub, 5 services, 27 sub-services, 3 case studies + list, 3 insights + list, contact, thank-you, privacy, terms, 404	The two preview-gallery index.html pages
CMS: sign-in, dashboards, pages, legal, services, sub-services, case studies, insights, media, SEO panel, publish flow, leads, CSV export, users and roles, site settings (12 tabs)	Multi-language content; the settings screen offers English variants only
REST API /api/v1 for content, settings, navigation, redirects, sitemap and enquiries	Newsletter sign-up, until an email provider is chosen
Revalidation webhook from CMS to website	Self-service password reset; the screens make it an Administrator task
Deployment to Hostinger Cloud Startup with backups	Public user accounts on the website
Success criteria at launch
•	Every website route matches its reference within 1% pixel difference at 1440, 768 and 390 px, light and dark.
•	Lighthouse mobile on home, one service, one sub-service and contact: Performance 90+, Accessibility 100, SEO 100.
•	A publish in the CMS shows on the live site in under 60 seconds.
•	100% of test enquiries appear in the inbox with an LD reference and trigger an email.
•	Contract tests pass on both apps against the same OpenAPI spec and fixtures.
Functional requirements
Every requirement below traces to an approved screen; IDs are used in prompts, tests and PRs.
Website (apps/web)
ID	Requirement
FR-W01	Render all 48 routes from the API: /, /about, /services, /services/[pillar], /services/[pillar]/[service], /case-studies, /case-studies/[slug], /insights, /insights/[slug], /contact, /contact/thank-you, /privacy-policy, /terms, 404
FR-W02	Header with Services mega menu (5 pillars, 27 sub-services), mobile drawer, footer, all built from the navigation and settings API
FR-W03	Light and dark themes with a toggle when Site settings allow it; follows the device otherwise
FR-W04	Apply published theme tokens, fonts, radius, spacing and component settings from the CMS as CSS variables
FR-W05	Case-study and insight lists with filters held in the URL, and the designed empty states
FR-W06	Insight and case-study bodies rendered from content blocks (heading, paragraph, quote, image, stat)
FR-W07	Enquiry form with the approved fields, rules, hints and errors; honeypot; spam check; posts to the CMS; redirects to thank-you
FR-W08	Cookie banner from settings; analytics and marketing tags load only after consent
FR-W09	Announcement bar, WhatsApp button, back-to-top and CTA band as configured
FR-W10	Maintenance mode returns 503 with the configured message; CMS users still see the site
FR-W11	Redirects from the CMS applied before routing, 301 or 302
FR-W12	Metadata, Open Graph, canonical, JSON-LD, sitemap.xml and robots.txt from published content and SEO settings
FR-W13	Revalidate cached pages by tag when the CMS calls /api/revalidate with the shared secret
FR-W14	Homepage "Why Gigastack" band between Services and How we work: eyebrow, heading, intro and 4 points, four columns on desktop, two on tablet, one on phones; shown, ordered and coloured by Settings.homepage.sections (W6, approved addition to reference/website home)
FR-W15	About page "The team behind your project" (4 disciplines, optional founder note with photo shown only when quote, name and photo are set) and "Who we work with" (4 audiences and a two-column fit check) between Commitments and the closing band; four columns on desktop, two on tablet, one on phones (W7, approved addition to reference/website about)
CMS (apps/cms)
ID	Requirement
FR-C01	Email and password sign-in with a generic error, rate limit and disabled-account block; no self-service reset
FR-C02	Role-based dashboard with one card per permitted area and counts; Access restricted page for forbidden areas
FR-C03	Pages list and editors for Homepage, About, Contact, with featured case studies (up to 2) and insights (3) on the homepage
FR-C04	Legal editor with effective date and numbered sections; stays Draft until approved text exists
FR-C05	Services list with 5 services and nested sub-services; service editor and sub-service editor with parent, 3 layouts and repeaters with min/max counts
FR-C06	Case-study editor; any result not "Verified by client" blocks publishing; optional sample tag
FR-C07	Article editor with reorderable heading, paragraph and quote blocks; automatic read time
FR-C08	Media library: JPG, PNG, WebP up to 5 MB, WebP conversions, required alt text, usage counts, remove with undo
FR-C09	SEO panel in every editor: title 60 and description 160 counters, slug, canonical, social image, search preview
FR-C10	Save draft, publish and unpublish with confirmation; saving, saved, validation and server-failure states; revision history
FR-C11	Changing a published slug creates a 301 redirect automatically
FR-C12	Lead inbox with status cards, filters, pagination and new-lead markers; lead detail with status and append-only notes
FR-C13	CSV export of exactly the filtered leads, UTF-8 safe for Excel
FR-C14	Users and roles: invite, edit, change role, disable; password re-confirmation for 15 minutes; no self-disable; activity log
FR-C15	Site settings in 12 tabs with live preview, draft, publish, version history, restore, export and import
FR-C16	Theme engine generates state and dark shades from brand colours; failing WCAG 2.2 contrast blocks publishing
FR-C17	Homepage editor "Why Gigastack (4 points)" card: eyebrow, heading, intro and a reorderable repeater of up to 4 points (Point, Line); publishing needs all 4; the section is in Site settings' homepage section list (W6)
FR-C18	About editor cards for Team (section head, discipline cards, optional founder note: quote, name, role, photo with alt text) and Who we work with (section head, audience cards, fit check: two headed lists) (W7)
API (contract in packages/contracts)
ID	Requirement
FR-A01	Read endpoints for settings, navigation, pages, legal, services, case studies, insights, redirects and sitemap, returning published data only
FR-A02	POST /enquiries creates a lead and returns its LD reference
FR-A03	Server-to-server bearer tokens with separate abilities for reading content and creating enquiries
FR-A04	Every response conforms to the OpenAPI spec; both apps test against it
FR-A05	On publish, unpublish or settings change, the CMS calls the website's revalidate endpoint with cache tags, with retries
Non-functional requirements
These are launch blockers, each with the check that proves it.
ID	Area	Requirement	Verified by
NFR-01	Performance	Website LCP under 2.5 s and CLS under 0.05 on mobile; Lighthouse Performance 90+	Lighthouse CI on every PR
NFR-02	Performance	All website pages statically generated; API p95 under 300 ms for cached reads	Build output; API timing test
NFR-03	Freshness	A publish reaches the live site in under 60 s	End-to-end timing test
NFR-04	Accessibility	WCAG 2.1 AA on website and CMS; 0 serious or critical axe issues; full keyboard use; touch targets 44 px	axe in Playwright and Pest browser tests
NFR-05	Security	CMS behind HTTPS on its own subdomain; CSRF, session regenerate, rate-limited sign-in; Policies on every route	Pest feature tests
NFR-06	Security	API tokens server-side only, never in browser code; enquiry endpoint throttled; HTML in content sanitised	Pest + bundle scan
NFR-07	Security	CSP, HSTS, X-Content-Type-Options, Referrer-Policy on both apps	Header test
NFR-08	Privacy	No analytics or marketing cookies before consent; lead data visible only to Administrators and Lead Managers	Playwright + Pest
NFR-09	SEO	Canonical, OG, JSON-LD and sitemap on every public route; Lighthouse SEO 100	Lighthouse CI
NFR-10	Reliability	Nightly database and uploads backup off the server; tested restore	Restore drill before launch
NFR-11	Reliability	Failed revalidation or email retries with backoff and shows on the CMS dashboard	Pest job tests
NFR-12	Compatibility	Same migrations run on MySQL 8.4 (local) and MariaDB (production)	CI matrix on both
NFR-13	Browsers	Last 2 versions of Chrome, Safari, Edge, Firefox; iOS Safari 16+; CMS desktop-first at 1440 px	Playwright projects
NFR-14	Maintainability	TypeScript strict; Larastan level 8; Pint, ESLint, Prettier clean; tests in CI	CI
Architecture
The system is headless: the CMS owns all data and exposes it only through /api/v1, and the website is a pure consumer that renders static pages and refreshes them when the CMS says so. The OpenAPI contract sits between them and is the only thing both depend on.
 
API-first architecture · 2 apps, 1 contract
Visitors only ever reach the website. The website's server fetches published content with a read token, posts enquiries with a second token, and caches every page until the CMS calls its revalidate endpoint. The CMS team signs in to the admin on its own subdomain; both the admin and the API run in one Laravel app on one MariaDB database.
Monorepo folder structure
One Git repository, gigastack-technology, with two deployable apps and shared packages. pnpm workspaces and Turborepo run the JavaScript side; the Laravel app keeps Composer and is wired into Turborepo through its own package.json scripts, so pnpm turbo test runs everything.
gigastack-technology/
├─ apps/
│  ├─ web/                         Next.js 16.5 website  → gigastacktechnology.in
│  │  ├─ app/(site)/...           48 routes
│  │  ├─ app/api/revalidate/      webhook called by the CMS
│  │  ├─ components/{layout,ui,sections,blocks}/
│  │  ├─ lib/api/                 thin wrapper over @gigastack/api-client, cache tags
│  │  ├─ lib/theme/               settings tokens → CSS variables
│  │  ├─ tests/{e2e,visual,unit}/
│  │  ├─ CLAUDE.md
│  │  └─ package.json
│  └─ cms/                         Laravel 13 CMS + API  → cms.gigastacktechnology.in
│     ├─ app/Domain/{Content,Media,Leads,Identity,Settings,Publishing}/
│     │     {Actions,Data,Enums,Models,Policies,Events,Jobs}/
│     ├─ app/Http/Controllers/Api/V1/   read endpoints + enquiries
│     ├─ app/Livewire/            admin screens
│     ├─ resources/views/components/   Blade component library
│     ├─ resources/css/tokens.css
│     ├─ routes/{web,api,console}.php
│     ├─ database/{migrations,seeders,factories}/
│     ├─ tests/{Feature,Unit,Browser,Contract}/
│     ├─ CLAUDE.md                (Laravel Boost adds its block here)
│     ├─ composer.json
│     └─ package.json             scripts: dev, build, test, lint → artisan/composer/vite
├─ packages/
│  ├─ contracts/                   THE source of truth between the apps
│  │  ├─ openapi/openapi.yaml     OpenAPI 3.0.3, split into paths/ and schemas/
│  │  ├─ fixtures/*.json          real content extracted from the website HTML
│  │  └─ package.json             lint, bundle, mock (Prism)
│  ├─ api-client/                  generated TS types, SDK and Zod schemas (Hey API)
│  ├─ tokens/                      default design tokens JSON shared by web, CMS defaults and theme engine
│  └─ config/                      tsconfig, eslint, prettier presets
├─ reference/
│  ├─ website/                     48 approved website HTML pages (read-only spec)
│  └─ cms/                         83 approved CMS screens and states + index (read-only spec)
├─ docs/                          PRD, ADRs, audits, deploy guides
├─ .github/workflows/             ci.yml, deploy-web.yml, deploy-cms.yml
├─ .mcp.json                      laravel-boost + next-devtools MCP servers
├─ CLAUDE.md                      root rules for Claude Code
├─ turbo.json  pnpm-workspace.yaml  package.json
└─ docker-compose.yml             MySQL 8.4 for local dev (+ MariaDB service for parity checks)
Workspace rules
1.	Apps never import from each other. They meet only through packages/contracts.
2.	Contract first: any API change starts as a PR to openapi.yaml and fixtures; api-client is regenerated in the same PR, and both apps' contract tests must pass before merge.
3.	reference/ is read-only. A visual change needs a new approved HTML file, not a code-only tweak.
4.	packages/tokens holds the default theme; the CMS uses it as Site settings defaults and the website uses it as the fallback when settings are unavailable.
5.	Turborepo pipelines: contracts#build runs before api-client#build, which runs before web#build; cms#test depends on contracts#build.
6.	Each app deploys independently from the same commit through path-filtered GitHub Actions.
API contract
The API is written first, as OpenAPI 3.0.3 in packages/contracts, and both apps are built against it: the website against a Prism mock serving the fixtures, the CMS against contract tests. Version 3.0.3 is used because the PHP response validator and the TypeScript generator both support it fully.
Endpoints (base https://cms.gigastacktechnology.in/api/v1)
Method and path	Returns	Cache tags	Token ability
GET /settings	Published site settings: theme tokens, fonts, header, footer, contact, SEO defaults, integrations IDs, status, cookie, region	settings	content:read
GET /navigation	Menu tree with mega-menu columns, footer columns, legal links that are published	navigation	content:read
GET /pages/{key}	home, about, contact page content + SEO	page:{key}	content:read
GET /legal/{slug}	Legal page with effective date and sections (404 while Draft)	legal:{slug}	content:read
GET /services	5 services with sub-service summaries, in menu order	services	content:read
GET /services/{pillar}	Service page content + SEO	service:{pillar}	content:read
GET /services/{pillar}/{slug}	Sub-service page with layout and sections	sub-service:{slug}	content:read
GET /case-studies, GET /case-studies/{slug}	List with filters data; detail with blocks and verified results	case-studies, case-study:{slug}	content:read
GET /insights, GET /insights/{slug}	List with topics; article blocks, read time, related service	insights, insight:{slug}	content:read
GET /redirects	Old path, new path, 301 or 302	redirects	content:read
GET /sitemap	Published URLs with last-modified dates	sitemap	content:read
POST /enquiries	201 with { reference: "LD-0149" }; 422 with field errors	none	enquiries:create
Rules
•	Auth: Laravel Sanctum personal access tokens held only by the Next.js server. Two tokens, one per ability. Browser code never calls the API.
•	Published only: read endpoints serve the published payload; drafts return 404.
•	Media objects: { url, width, height, alt, srcset[] }, always with alt text.
•	Errors: application/problem+json with type, title, status, errors.
•	Caching: the website caches every read with its tags and no time limit. The CMS sends ETag and Cache-Control: private, max-age=0.
•	Revalidation: on publish, unpublish or settings change, the CMS posts { tags: [...] } to https://gigastacktechnology.in/api/revalidate with header x-revalidate-secret. It runs right after the response, with a queued retry if it fails.
•	Preview: GET /preview/{type}/{id} with a signed, 10-minute URL returns the draft for the CMS Preview button; the website renders it in Next.js draft mode.
•	Versioning: breaking changes go to /api/v2; /v1 stays until the website has moved.
Generated and checked artefacts
Artefact	Tool	Used by
TS types, SDK, Zod schemas	@hey-api/openapi-ts with the Next.js client and Zod plugins	apps/web
Mock API serving fixtures	@stoplight/prism-cli	apps/web until the CMS API is live
Spec lint and bundle	@redocly/cli	CI
Response validation in tests	osteel/openapi-httpfoundation-testing	apps/cms Pest contract tests
Seed data	fixtures/*.json	CMS seeders, website tests
Environments and databases
Develop on MySQL 8.4, run production on Hostinger's MariaDB, and let CI prove every migration and query on both. Hostinger's Web and Cloud plans use MariaDB on port 3306; check the exact version once with SELECT VERSION(); in phpMyAdmin and pin CI to it.
Environments
Environment	Website	CMS and API	Database	Purpose
Local	localhost:3000	localhost:8000	MySQL 8.4 (Docker or DBngin)	Daily development
CI	Next.js build + Playwright	Pest	MySQL 8.4 and MariaDB (pinned) as a matrix	Every PR
Staging	staging.gigastacktechnology.in (noindex)	cms-staging.gigastacktechnology.in	MariaDB on Hostinger	Approval before release
Production	gigastacktechnology.in	cms.gigastacktechnology.in	MariaDB on Hostinger Cloud Startup	Live
MySQL-to-MariaDB rules (enforced in CLAUDE.md)
1.	Connection driver: DB_CONNECTION=mysql locally, mariadb in staging and production. Laravel picks the right SQL grammar for each.
2.	Character set utf8mb4 and collation utf8mb4_unicode_ci, set explicitly in config/database.php for both. MySQL 8's default utf8mb4_0900_ai_ci does not exist in MariaDB, so dumps made with it will not import.
3.	JSON columns are fine on both, but query them only through the query builder (where('draft->status', ...)), never raw ->> SQL, and never index a JSON expression.
4.	No raw MySQL-only syntax such as INSERT ... AS alias ON DUPLICATE KEY; use Eloquent upsert().
5.	ULID keys as CHAR(26); timestamps stored in UTC, shown in Asia/Kolkata.
6.	Every migration must run up and down on both databases in CI before merge.
Deployment to Hostinger Cloud Startup
App	How it runs	How it deploys
apps/web	Managed Node.js web app, Next.js output: "standalone"	GitHub Action builds the workspace with pnpm and Turborepo, then pushes the standalone build to a deploy/web branch that Hostinger auto-deploys. This avoids relying on Hostinger to understand pnpm workspaces
apps/cms	PHP 8.4 site on the cms subdomain, document root apps/cms/public	GitHub Action runs composer install --no-dev and vite build, pushes to deploy/cms, then over SSH runs migrate --force, optimize, storage:link, queue:restart
Scheduler and queue	hPanel cron every minute: php artisan schedule:run	The scheduler runs queue:work --stop-when-empty, nightly backup:run, and media cleanup
Secrets live in GitHub environment secrets and in each app's .env on Hostinger, never in the repo: CMS_API_URL, the two API tokens, REVALIDATE_SECRET, Turnstile keys, SMTP, DB_*, APP_KEY.
Packages and Claude Code plugins
Keep each app's dependency list short and install nothing outside these tables without a decision record in docs/adr/.
Monorepo tooling (root and packages)
Package	Purpose
pnpm (workspaces) turbo	Workspace install and task pipeline with caching
@redocly/cli	Lint and bundle the OpenAPI spec
@stoplight/prism-cli	Mock API that serves the fixtures while the CMS is being built
@hey-api/openapi-ts @hey-api/client-next zod	Generate typed SDK and Zod schemas into packages/api-client
typescript eslint prettier prettier-plugin-tailwindcss	Shared config in packages/config
Website: apps/web (npm)
Package	Purpose	Type
next@16.5 react@19 react-dom@19	Framework, App Router, Turbopack	runtime
@gigastack/api-client (workspace)	Typed, validated calls to the CMS API	runtime
tailwindcss@4 @tailwindcss/postcss	Utilities over CSS-variable tokens	runtime
next-themes	Light/dark with data-theme, no flash	runtime
radix-ui	NavigationMenu, Dialog, Accordion, Tabs	runtime
clsx tailwind-merge class-variance-authority	Component variants	runtime
lucide-react	Icons (the designs use Lucide geometry)	runtime
react-hook-form @hookform/resolvers	Enquiry form, validated with the generated Zod schema	runtime
@marsidev/react-turnstile	Cloudflare Turnstile spam check	runtime
@next/third-parties	GA4 or GTM after consent	runtime
server-only	Keeps tokens and API calls server-side	runtime
schema-dts	Typed JSON-LD	dev
@playwright/test @axe-core/playwright	E2E, visual diff against reference/website, accessibility	dev
vitest @testing-library/react jsdom	Unit tests	dev
@lhci/cli	Lighthouse budgets in CI	dev
CMS: apps/cms (Composer and npm)
Package	Purpose	Type
laravel/framework:^13	PHP 8.3 minimum; use 8.4	runtime
livewire/livewire:^4	Admin screens, wire:sort for reordering	runtime
laravel/sanctum	API tokens with abilities	runtime
spatie/laravel-permission	Roles and the manage code permission	runtime
spatie/laravel-activitylog	Audit trail for access, publishing, leads, settings	runtime
spatie/laravel-data	Typed draft/published payloads and API output	runtime
spatie/laravel-medialibrary	Uploads, WebP conversions, responsive sizes	runtime
spatie/simple-excel	Streamed, Excel-safe CSV export	runtime
spatie/laravel-backup	Nightly database and uploads backup	runtime
stevebauman/purify	Sanitise allowed inline HTML	runtime
laravel/boost	MCP server, Laravel guidelines and skills for Claude Code	dev
pestphp/pest:^4 pestphp/pest-plugin-laravel pestphp/pest-plugin-browser	Feature and Playwright browser tests	dev
osteel/openapi-httpfoundation-testing	Validate every API response against openapi.yaml	dev
larastan/larastan laravel/pint	Static analysis level 8, code style	dev
tailwindcss@4 @tailwindcss/vite culori (npm)	Admin styles; colour shades and contrast maths for the theme engine	dev
Claude Code plugins, MCP servers and skills
Install plugins from the official marketplace with /plugin install <name>@claude-plugins-official; run /plugin first to confirm the current list.
Install	For	Why
typescript-lsp (+ npm i -g typescript-language-server typescript)	web, packages	Type errors and navigation on every edit
php-lsp (+ npm i -g intelephense)	cms	PHP diagnostics and navigation
Laravel Boost: composer require laravel/boost --dev in apps/cms, then php artisan boost:install	cms	Routes, models, schema, logs, Tinker and version-matched Laravel, Livewire, Pest docs
next-devtools-mcp	web	Live route, build and runtime errors from the Next.js dev server
Next.js agent skills: npx skills add vercel/next.js --skill next-performance	web	Slow-route and bundle analysis
context7	both	Current docs for Spatie, Radix, Hey API, Prism
frontend-design	both	Production-quality porting of the approved HTML
playwright	both	Claude can open pages and compare them with reference/
code-review	both	Parallel review of each phase's diff
security-guidance	both	XSS, injection, mass assignment, secret leaks
commit-commands and github	both	Commits and PRs per phase
skill-creator	both	After the foundations, turn the patterns into two project skills: gigastack-web and gigastack-cms
Register both MCP servers once at the repo root in .mcp.json, so they work from any folder:
{
  "mcpServers": {
    "laravel-boost": { "command": "php", "args": ["apps/cms/artisan", "boost:mcp"] },
    "next-devtools": { "command": "npx", "args": ["-y", "next-devtools-mcp@latest"] }
  }
}
Sources: Laravel Boost docs, Hey API openapi-ts, osteel/openapi-httpfoundation-testing, Next.js 16.5, Claude Code plugins, Hostinger databases.

Plan of action
Build the shared foundation and the API contract first, then run the website and CMS lanes in parallel, and join them in one integration and launch phase. Each box is one Claude Code session on its own branch, ending at the gate written beside it.
 
Implementation roadmap · 2 shared phases, 2 parallel lanes, 1 launch phase
Because the website builds against the Prism mock, it never waits for the CMS. Only I1 needs both lanes finished. The CMS lane is longer (8 phases against 5), so start it the day F1 merges and use the gap in the website lane for W5 polish and accessibility fixes.
Your part at each gate: read Claude's summary, run /code-review, compare the result with the matching reference screens, then merge. API changes found in a lane go back through F1's change process, never straight into one app.
CLAUDE.md files
Claude Code reads the root file in every session and the app file whenever it works inside that app. Save all three before Prompt F0.
Root: CLAUDE.md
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
- pnpm contracts:lint, pnpm contracts:mock (Prism on :4010), pnpm api-client:gen.
- Local DB: MySQL 8.4 via docker compose up -d mysql.

## Databases
- Local MySQL 8.4, production MariaDB. utf8mb4 / utf8mb4_unicode_ci everywhere. Query JSON only through
  the query builder. No MySQL-only SQL. Migrations must pass on both in CI.

## Workflow
- One phase per branch phase/<id>-<name> (ids F0, F1, W1-W5, C1-C8, I1). Start in plan mode, list the
  files you will touch, wait for "go". Stop at each gate with a summary and test results.
- Conventional commits referencing requirement IDs.
Website: apps/web/CLAUDE.md
# apps/web (Next.js 16.5)

- App Router, React 19, TypeScript strict, Turbopack, output standalone.
- Data: only through lib/api (wrapping @gigastack/api-client). Server Components fetch with cache tags
  from docs/prd.md; never call the API from the browser. Responses are parsed with the generated Zod.
- Until FR-A endpoints are live, CMS_API_URL points to the Prism mock.
- Styling: Tailwind v4 over CSS variables. Defaults from packages/tokens, overridden at runtime by
  /settings tokens injected in the root layout. Never hard-code colours, sizes, radii or shadows.
- Fonts via next/font (Sora, Manrope by default; settings may switch fonts from the allowed list).
- Theme: next-themes, attribute data-theme, storageKey gigastack-technology-theme.
- Interactive primitives: radix-ui only. Icons: lucide-react.
- "use client" only for theme toggle, menus, drawer, cookie banner, filters, form.
- Keep every aria attribute, label, skip link and focus style from reference/website.
- Tests: Vitest units, Playwright e2e + visual diff (<1%) at 1440/768/390, light and dark, axe clean.
CMS: apps/cms/CLAUDE.md
# apps/cms (Laravel 13 + Livewire 4)

- PHP 8.4. Admin = Blade components + Livewire 4 + Alpine, ported from reference/cms. Tailwind v4 with
  tokens copied verbatim into resources/css/tokens.css. Light and dark.
- DDD: app/Domain/<Area>/{Actions,Data,Enums,Models,Policies,Events,Jobs}. Areas: Content, Media, Leads,
  Identity, Settings, Publishing. Controllers and Livewire classes are thin: authorise, validate, call one
  Action.
- ULID keys (HasUlids). PHP enums for statuses and roles. spatie/laravel-data for payloads.
- Publishable models: `draft` and `published` JSON columns + status, published_at, published_by. Only
  Publishing Actions write `published`; each publish appends content_revisions and triggers revalidation.
- API (routes/api.php, /api/v1): Sanctum abilities content:read and enquiries:create; published data only;
  output must validate against packages/contracts/openapi (tests/Contract).
- Roles: Administrator (all; `manage code` for scripts/CSS), Lead Manager (leads), Content Editor
  (pages, services, case studies, insights, media). Enforce with Policies + middleware.
- Rules from the screens: unverified case-study results block publish; legal stays Draft until approved
  text + effective date; media alt text required, JPG/PNG/WebP <= 5 MB -> WebP; SEO 60/160; published slug
  change -> 301; leads LD-0001+, statuses New/In Progress/Qualified/Closed, append-only notes; CSV = current
  filters, UTF-8 BOM; role/access changes need password.confirm (900 s); no self-disable; failing WCAG
  contrast cannot be published; generic sign-in errors; no self-service reset.
- Queue/cache/session: database. No Redis.
- DB: DB_CONNECTION=mysql locally, mariadb in staging/production; utf8mb4_unicode_ci.
- Tests: Pest 4 (feature, browser, contract), Larastan level 8, Pint.
Claude Code prompts
Run one prompt per session in plan mode (Shift+Tab twice), from the repo root. F0 and F1 come first; after F1 the website lane (W) and the CMS lane (C) can run in parallel sessions on separate branches; I1 joins them. At each gate: read the summary, run /code-review, merge.
F0 — Monorepo foundation
Read CLAUDE.md and docs/prd.md. reference/website (49 HTML) and reference/cms (84 HTML incl. index) exist.

1. Create the workspace: package.json (private), pnpm-workspace.yaml (apps/*, packages/*), turbo.json
   with build/test/lint/typecheck/dev pipelines and the dependency order from the PRD, .nvmrc (Node 22),
   .editorconfig, .gitignore, docker-compose.yml with mysql:8.4 (utf8mb4_unicode_ci) and a mariadb
   service pinned to <PROD_MARIADB_VERSION>.
2. packages/config: shared tsconfig, eslint flat config, prettier with prettier-plugin-tailwindcss.
3. apps/web: create-next-app (TypeScript, App Router, Tailwind, ESLint, no src dir), pin next 16.5.x.
4. apps/cms: laravel new (no starter kit, Pest), PHP 8.4, DB_CONNECTION=mysql, collation
   utf8mb4_unicode_ci, QUEUE/CACHE/SESSION=database, APP_TIMEZONE=UTC, display tz Asia/Kolkata.
   Add apps/cms/package.json with scripts dev/build/test/lint that call artisan, composer and vite.
5. Install exactly the packages in the PRD tables for each app. In apps/cms run
   php artisan boost:install (Claude Code, guidelines, skills). Write root .mcp.json from the PRD.
6. Copy the three CLAUDE.md files from the PRD into place.
7. Audits: scripts/audit-website.ts -> docs/audit-website.md (per page: sections, h1-h3, links, scripts,
   data-* attributes, base64 images, template group) and scripts/audit-cms.php -> docs/audit-cms.md
   (per screen: role, every field with type/required/limits/options/repeater min-max, buttons, states,
   messages). Extract base64 images from reference/website into apps/web/public/images (dedupe by hash).
8. .github/workflows/ci.yml: install, lint, typecheck, test for both apps; MySQL and MariaDB matrix for cms.

Gate: pnpm build and pnpm test pass on an empty skeleton; show both audit summaries. No features yet.
F1 — Contract and fixtures
Read CLAUDE.md, docs/prd.md (API contract section), docs/audit-website.md, docs/audit-cms.md.

1. packages/contracts/openapi/openapi.yaml (OpenAPI 3.0.3), split into paths/ and schemas/, covering every
   endpoint in the PRD. Schemas: Settings (all 12 settings tabs that affect the website), Navigation,
   Page(home|about|contact), LegalPage, Service, SubService (layout enum + section union), CaseStudy,
   Insight, ContentBlock (heading, paragraph, quote, image, stat), Media, Seo, Redirect, SitemapEntry,
   EnquiryRequest/Response, Problem. Field names follow the CMS screens; limits follow them too.
2. scripts/extract-fixtures.ts: parse reference/website pages and write fixtures/*.json for every
   endpoint response, copying text exactly. Settings fixture = current design tokens and contact data.
3. packages/tokens: default tokens JSON taken from the website :root and dark blocks.
4. Scripts: contracts:lint (redocly), contracts:bundle, contracts:mock (prism mock on :4010 serving
   examples from fixtures), contracts:validate (every fixture validates against its schema).
5. packages/api-client: openapi-ts.config.ts with @hey-api/client-next, typescript, sdk and zod plugins;
   pnpm api-client:gen; export a createApiClient(baseUrl, token).
6. Write docs/adr/0001-api-first.md and docs/api-change-process.md.

Gate: lint clean; all fixtures validate; curl against the mock returns fixtures for every path;
show a gap list of any screen field or page content the spec does not cover.
W1 — Website foundations
Work in apps/web. Read apps/web/CLAUDE.md.
1. app/styles/tokens.css from packages/tokens (light + [data-theme="dark"]); map in Tailwind v4 @theme
   (colours, type scale with mobile sizes, spacing, radius, shadows, container 1200, gradients).
2. lib/theme: turn Settings.theme into a CSS variables string injected in the root layout <style>;
   fall back to packages/tokens if the API fails.
3. Fonts via next/font (Sora 600/700/800, Manrope 400-700) and a map for the other allowed fonts.
4. next-themes provider honouring Settings dark-mode policy (follow device | device + toggle | light only).
5. components/ui from reference classes: Button, Tag, Chip, Card, Eyebrow, Section, Container, Field,
   Input, Select, Textarea, Alert, Breadcrumbs, Badge, Stat. cva variants, exact hover/focus/disabled.
6. lib/api: server-only client from @gigastack/api-client with CMS_API_URL + token, cache tags per PRD.
7. Dev-only /styleguide in both themes.
Gate: /styleguide matches reference at 1440 and 390, light and dark; no hard-coded colours.
W2 — Website shell
Work in apps/web.
1. app/(site)/layout.tsx: skip link, header, main#main, footer, cookie banner, announcement bar,
   WhatsApp and back-to-top buttons, all driven by GET /settings and GET /navigation.
2. Header: layouts from settings, sticky option, Services mega menu with Radix NavigationMenu (5 pillars,
   27 sub-services in menu order), header button. Mobile drawer with Radix Dialog (side or full screen).
3. Footer: columns, brand block, Talk to us column, legal links, {year} copyright, CTA band rule
   (hidden on /contact).
4. Cookie banner per settings; consent cookie gs_consent 180 days; GA4/GTM/Meta only after consent.
5. proxy.ts: maintenance mode (503 + message, bypass for signed CMS preview cookie) and redirects from
   GET /redirects (cached by tag).
6. app/not-found.tsx with the 404 heading/text from settings.
Gate: keyboard pass of menu, drawer, banner; axe clean; header/footer diff <1% at 3 sizes, 2 themes.
W3 — Core and service pages
Work in apps/web. Build from the API only, one section component per section type:
/, /about, /services, /services/[pillar] (5), /services/[pillar]/[service] (27, three layouts),
/privacy-policy, /terms. generateStaticParams + generateMetadata on every route; notFound() for
unknown slugs; breadcrumbs; FAQ with Radix Accordion.
Gate: build prerenders 37 pages against the mock; visual diff <1% vs reference/website at 1440/768/390,
light and dark; axe clean; all internal links 200.
W4 — Case studies, insights, contact
Work in apps/web.
1. /case-studies, /case-studies/[slug], /insights, /insights/[slug]: URL-held filters, designed empty
   states, one BlockRenderer for ContentBlock[], related items, "Sample case study" tag when flagged.
2. /contact: form with react-hook-form + the generated EnquiryRequest Zod schema; exact fields, hints,
   errors, city datalist, budget options; honeypot `website`; Turnstile.
3. Server Action: verify Turnstile, drop if honeypot filled, POST /enquiries with the enquiries token,
   map 422 errors to fields, show the form alert on failure and focus it, redirect to
   /contact/thank-you?ref=LD-xxxx on success (thank-you is noindex).
Gate: Playwright covers empty submit, invalid email, success, 422, 500, honeypot; diff <1% incl. states.
W5 — SEO, performance, preview, revalidation
Work in apps/web.
1. metadataBase, canonical, OG/Twitter, opengraph-image per template; title pattern and defaults from
   settings; JSON-LD (Organization/ProfessionalService/LocalBusiness per settings, Service, Article,
   BreadcrumbList, FAQPage); app/sitemap.ts from GET /sitemap; robots.ts honouring the indexing switch.
2. app/api/revalidate/route.ts: POST, x-revalidate-secret, body { tags[] }, revalidateTag each; 'all'
   revalidates every tag.
3. Draft mode route for CMS preview using the signed preview URL.
4. Security headers + CSP (Turnstile, GA/GTM, fonts); custom head/body scripts from settings only after
   consent where marked.
5. Lighthouse CI budgets (PRD NFR-01, NFR-09); next build --analyze; trim client JS.
Gate: Lighthouse table meets budgets on 4 pages; revalidate route tested.
C1 — CMS domain model
Work in apps/cms. Read apps/cms/CLAUDE.md, docs/audit-cms.md, packages/contracts.
1. Enums: Role, ContentStatus, LeadStatus, SubServiceLayout, InsightTopic, BlockType, OfferTier.
2. Migrations + models (ULID): Page, LegalPage, Service, SubService, CaseStudy, Insight, Redirect, Lead,
   LeadNote, ContentRevision (append-only), SiteSettingsVersion, MediaAsset, MediaUsage; users gets
   disabled_at and last_sign_in_at. utf8mb4_unicode_ci. JSON only via the query builder.
3. spatie/laravel-data classes for every draft/published payload, mirroring the OpenAPI schemas field for
   field, with the screens' limits as rules. Trait HasDraftAndPublished.
4. Seeders import packages/contracts/fixtures so the CMS starts with the live content (case studies
   flagged sample, legal pages Draft) + roles + 3 users with one-time printed passwords.
5. Pest: each fixture round-trips Data -> DB -> Data unchanged; migrations up/down on MySQL and MariaDB.
Gate: migrate:fresh --seed on both databases; counts per model; tests green.
C2 — Auth, roles, admin shell
Work in apps/cms. Port reference/cms sign-in (+signing, error), dashboard, dashboard-content-editor,
access-restricted.
1. Livewire sign-in: generic error, Caps Lock hint, RateLimiter 5/min per email+IP, session regenerate,
   disabled users rejected with the same message. No register or reset routes.
2. Admin layout (sidebar, top bar, per-user light/dark); tokens.css from the CMS HTML; Tailwind @theme.
3. Blade component library: button, input, select, textarea, toggle, checkbox, field (label/hint/error/
   counter), card, table + pagination, status pill, alert, toast with Undo, confirm modal, empty state,
   skeleton, tabs, repeater shell.
4. spatie/laravel-permission roles + `manage code`; Policies for every area; forbidden -> S35 screen.
5. password.confirm, password_timeout 900, on role/access routes.
6. Role-based dashboards with live counts.
Gate: role/route matrix tests; browser screenshots match reference at 1440 in both themes.
C3 — Editor framework, Pages, Legal
Work in apps/cms.
1. Editor shell: status pill, Save draft, Preview (signed URL to the website draft mode), Publish/
   Unpublish; states saving, saved, validation error (summary + focus first error), server failure
   (keep input, Retry).
2. Repeater with min/max, add/remove, wire:sort, "+ N more" collapse. SEO panel with 60/160 counters,
   over-limit state, slug, canonical, social image + alt, search preview using the title pattern.
3. Publishing\Actions: Publish/Unpublish validate the full Data class, copy draft -> published, write
   ContentRevision, log activity, call RevalidateFrontend after response (queued retry on failure).
   Published slug change -> Redirect 301.
4. Pages list (search, status filter, empty); Homepage (featured case studies <=2, insights =3), About,
   Contact editors. Legal editor: effective date + numbered sections; publish blocked without both.
Gate: Pest for publish rules, revisions, redirects; browser tests reproduce every editor state file.
C4 — Services, case studies, insights
Work in apps/cms. Reuse the C3 framework only.
1. Services list: 5 services with 27 nested sub-services. Service editor with every field and repeater
   count from the 5 service screens; sub-service list under Basics.
2. Sub-service editor: parent, layout (3), hero, What's included 3-9 with icon picker, outcomes 4,
   approach 4, offer, deliverables letter tiles, FAQs. All 27 reference screens must render from seed data.
3. Case studies: list, editor, sample tag, results with "Verified by client"; any unverified result blocks
   publish with the reference validation message.
4. Insights: list (topic, status); article editor with reorderable Heading/Paragraph/Quote blocks;
   read time = ceil(words / 200); related service.
5. New-item flows: name fills slug and SEO preview; Publish disabled until required fields complete.
Gate: 32 service screens match reference; Pest for verification rule and read time.
C5 — Media library
Work in apps/cms.
1. MediaAsset with spatie/laravel-medialibrary: JPG/PNG/WebP <= 5 MB (mime by content), queued WebP
   conversions at 480/960/1600/2400, original kept.
2. Alt text required before use; media_usages updated on save/publish; "used in N pages"; removal
   blocked while used by published content.
3. Library grid, type filter, search, pagination, upload progress, remove with Undo (soft delete,
   purge after 30 s). Add-media dialog used by every image field.
4. API Media object { url, width, height, alt, srcset[] } validated by the contract.
Gate: Pest for limits, alt rule, usage counts, undo window.
C6 — Leads and users
Work in apps/cms.
1. Leads: references LD-0001+ from an atomic sequence table; notification mail to Administrators and
   Lead Managers (queued; failure shows the email-notice state); inbox status cards, filters (status,
   period, service) in the URL, pagination, new-lead dots; detail with status and append-only notes.
2. CSV export of exactly the current filters with spatie/simple-excel, UTF-8 BOM,
   gigastack-leads-YYYY-MM-DD.csv; preparing, error, no-rows states.
3. Users: list with status filter; invite with signed set-password link (48 h); edit name/email/role/
   enabled behind password.confirm; no self-disable or self-demote; disabling deletes sessions;
   activity panel.
Gate: Pest for sequence under concurrency, export = filters, access rules; screens match reference.
C7 — Site settings
Work in apps/cms. Port the site-settings screen: 12 tabs, live preview at desktop/tablet/mobile.
1. SiteSettings Data with one nested Data per tab, defaults from packages/tokens and fixtures; stored in
   SiteSettingsVersion (one draft, one published, rest archived). Reset to default per tab.
2. Theme engine twins: resources/js/theme.ts (culori) and app/Domain/Settings/Actions/GenerateTheme.php
   produce the same OKLCH shades and WCAG 2.2 ratios from one shared fixture; publish blocks on any fail.
3. Menu builder (<=7 top items, <=12 links per dropdown, mega toggle, wire:sort); footer columns (<=4);
   legal links only when the page is Published; announcement bar with schedule.
4. Uploads via the media library (logos, favicon + generated ICO, bookmark icon, social image, hero
   image/video) with the on-screen limits.
5. Integrations scripts and Advanced CSS require `manage code`; every change logged.
6. Publish with confirm -> revalidate tags settings, navigation, all. History: restore into draft;
   export/import JSON (no files, no scripts); Clear cache -> revalidate 'all'.
Gate: Pest for contrast blocking, restore, import validation, permissions; screen matches reference.
C8 — API implementation
Work in apps/cms. Implement routes/api.php /api/v1 exactly as packages/contracts/openapi.
1. Sanctum tokens with abilities content:read and enquiries:create; artisan command to mint them.
2. Read endpoints serve published payloads through API Resources; 404 problem+json for drafts; ETag.
3. POST /enquiries: validate EnquiryRequest, throttle 10/min per forwarded IP, create Lead, return 201.
4. GET /preview/{type}/{id}: signed 10-minute URL, returns the draft.
5. tests/Contract: for every path and status code, call the endpoint and validate the response with
   osteel/openapi-httpfoundation-testing; compare bodies with fixtures after seeding.
Gate: contract suite 100% of paths green on MySQL and MariaDB.
I1 — Integration, staging and launch
From the repo root.
1. Point apps/web at the real CMS (CMS_API_URL, tokens) in a staging .env; run the full web visual and
   e2e suites against it; fix contract drift only through F1's change process.
2. End-to-end tests: publish in CMS -> page updates on web < 60 s; slug change -> 301; enquiry on web ->
   lead in inbox with LD reference + email; maintenance mode; consent gating.
3. deploy-web.yml and deploy-cms.yml (path-filtered): build, push to deploy/web and deploy/cms branches,
   SSH steps for migrations and caches; staging on push to main, production on tag v*.
4. docs/deploy-hostinger.md: Node app + PHP site setup, subdomains, SSL, hPanel cron, PHP limits
   (upload 8M, memory 512M), env vars, backups and a restore drill.
5. Launch checklist from the PRD; remove demo users; invite real accounts.
Gate: staging passes every check; production deploy from tag; restore drill done.
QA, risks and open questions
Launch when every box is ticked; the risks are ranked by how likely they are to delay launch.
Launch checklist
•	☐ All 48 website routes match reference/website within 1% at 3 sizes and 2 themes, served by the real CMS
•	☐ Lighthouse budgets met on the 4 budget pages
•	☐ Contract suites green in both apps against the same spec and fixtures
•	☐ Migrations and contract tests green on MySQL 8.4 and the production MariaDB version
•	☐ Publish, unpublish, slug change and settings publish reach the live site in under 60 s
•	☐ Unverified case-study results and failing contrast both block publishing
•	☐ Enquiry on the website → lead with LD reference + email; CSV opens correctly in Excel
•	☐ Each CMS role reaches only its areas, in the UI and through the API
•	☐ No analytics cookies before consent; maintenance mode and redirects work
•	☐ Nightly backups run and a restore drill succeeded
•	☐ Demo users removed; real accounts invited; API tokens rotated for production
•	☐ Approved legal text published; real phone and WhatsApp numbers replace +91 98300 00000
•	☐ Stephanie signs off on staging
Risks
Risk	Effect	Mitigation
Site settings (12 tabs, theme engine, preview) is the largest single build	C7 delays launch	Launch with Theme, Branding, Header, Footer, Contact, SEO, Site status; Integrations, Advanced and History follow in v1.1
Contract drift between apps	Website breaks after a CMS change	Spec-first PRs, generated client, contract tests on both sides, Prism mock in web CI
MySQL locally vs MariaDB in production	A query or migration fails only in production	Explicit collation, builder-only JSON queries, CI matrix with the pinned MariaDB version, staging on MariaDB
Hostinger builds of a pnpm monorepo	Failed or slow web deploys	Build in GitHub Actions; Hostinger only runs the prebuilt standalone output
Database queue polled once a minute	Revalidation slower than 60 s	Revalidate right after the publish response; the queue is only the retry path
Website's design now depends on CMS settings	A bad settings publish breaks the live look	Contrast gate, preview before publish, one-click restore, token fallback in the website
Open questions
Question	Owner	Default if unanswered
Production MariaDB version	Terry	Pin CI to what SELECT VERSION(); returns
Spam check provider	Business	Cloudflare Turnstile
Email provider for newsletter	Business	Newsletter off in v1
SMTP for lead notifications	Terry	Hostinger email on the domain
Approved legal text	Gigastack Technology Pvt Ltd	Legal pages stay Draft

