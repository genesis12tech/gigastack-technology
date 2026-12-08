# F1 Contract and Fixtures Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Publish the OpenAPI 3.0.3 contract, fixtures extracted from `reference/website`, default design tokens, the contract tooling and the generated `createApiClient`, so web and CMS can build against one source of truth.

**Architecture:** The spec is split into `paths/*.yaml` and `components/schemas/*.yaml` and bundled by Redocly to `dist/openapi.{yaml,json}`. Fixtures live in `packages/contracts/fixtures/<operationId>/<key>.json`, and the folder and file name say which operation and status each one proves. A validator checks every fixture against its schema with Ajv. A mock-spec builder injects the fixtures as named `examples` into a copy of the bundle, and Prism serves that copy. Extraction is one module per content area under `scripts/lib/extract/`. Each area ships its schema, path, extractor and fixtures together, so validation fails first and then passes.

**Tech Stack:** OpenAPI 3.0.3, `@redocly/cli`, `@stoplight/prism-cli`, `@hey-api/openapi-ts` (client-next, typescript, sdk, zod), Node ≥ 22.18 with native `.ts` and `node:test`, jsdom (already present), Ajv 8 (new, ADR-0004).

**Spec:** `docs/prd.md`, section "API contract" and prompt "F1 — Contract and fixtures"; `docs/audit-website.md`; `docs/audit-cms.md`; root `CLAUDE.md`.

## Decisions to confirm before "go"

1. **ADR numbering.** `docs/adr/0001-monorepo-pnpm-turborepo.md` already exists, and `0002-api-first-openapi.md` is the API-first ADR. It is stale: it says OpenAPI 3.1, `openapi-typescript` and `typescript@^7`. The PRD says 3.0.3 and Hey API. **Plan:** rewrite ADR-0002 in place and do not create `0001-api-first.md`. Dependency decisions go in the new ADR-0004. Say so if you want the file literally named `0001-api-first.md`.
2. **Spec folder.** The skeleton uses `openapi/components/schemas/`, and the prompt says `schemas/`. **Plan:** keep `components/schemas/` because it is standard and already exists.
3. **New dependencies:** `ajv` and `ajv-formats`, dev-only at the repo root, for `contracts:validate` (ADR-0004). Nothing else is added. YAML is never parsed by our code, because Redocly emits the JSON bundle.
4. **`GET /health` and `GET /preview/{type}/{id}`.** FR-A1 and the PRD "Preview" rule are endpoints, so both go in the spec (`getHealth`, `getPreview`). The skeleton had a health path that was deleted in F0.
5. **Mock behaviour.** Prism returns the first example for any path parameter. Per-slug fixtures are selected with `Prefer: example=<slug>`. The `curl` gate therefore requests every fixture by key.

## Global Constraints

- `openapi: 3.0.3` exactly. Use `nullable: true`, not type arrays. No `$ref` siblings, no `const`.
- Base path `/api/v1`. Read endpoints need ability `content:read`, and `POST /enquiries` needs `enquiries:create`. Declare the `bearerAuth` scheme and per-operation `security`.
- Read errors are `application/problem+json` with `type`, `title`, `status`, `errors`.
- Media objects are `{ url, width, height, alt, srcset[] }`, and `alt` is always present.
- Field names and limits follow `docs/audit-cms.md`. Examples: SEO title 60, SEO description 160, header button label 24, announcement message 90, footer CTA heading 60, newsletter heading 80, form messages 200, "What you get" repeater 4–6.
- Fixture text is copied exactly from `reference/website`. This means no trimming of curly quotes (U+2019), no entity decoding differences, and no rewritten copy. `reference/` is never modified.
- Fixtures contain no `data:` URIs. Images are `/images/<hash>.<ext>`, using the same hash naming as `scripts/lib/website-audit.ts` `extractImages`.
- Cache tags per PRD are documented as `x-cache-tags` on each operation.
- No new dependency beyond ADR-0004. Conventional commits cite `FR-A*`, `NFR2` or `F1`.
- Branch `phase/F1-contract`. Stop at the gate with a summary and test output.

## Review Focus

1. **Curly quotes and entities.** `This page isn’t available` and `&amp;`/`&nbsp;` in headings must come through byte-for-byte. Tested in Task 3 (`extractSettings`) and Task 8 (a sweep over every fixture string).
2. **Data URIs leaking into fixtures.** Every reference page embeds base64 images. Tested in Task 1 (`validate` rejects them) and Task 8.
3. **Optional or blank fields.** "Highlighted phrase", announcement dates and the optional related case study are blank in some pages and must be `null`, not `""`. Tested in Tasks 4 and 5.
4. **Repeater boundaries.** "What you get" is 4–6, pain points are exactly 4, results points exactly 3, and the homepage insights exactly 3. Tested in Task 5 by a hand-made 3-item and 7-item payload that must be rejected.
5. **Unpublished and unknown slugs.** Draft legal pages and unknown slugs return a Problem 404. Tested in Task 6 (fixture validates as `Problem`) and Task 7 (Prism returns it for `Prefer: code=404`).

## File Structure

| Path | Responsibility |
| --- | --- |
| `packages/contracts/openapi/openapi.yaml` | Root: info, servers, security schemes, `paths` as `$ref`s |
| `packages/contracts/openapi/paths/*.yaml` | One file per resource, with operations, parameters and responses that point to the `*.200`/`*.404` examples |
| `packages/contracts/openapi/components/schemas/*.yaml` | One schema per file (names in the prompt, plus `*List`/`*Summary` helpers) |
| `packages/contracts/fixtures/<operationId>/<key>.json` | Response bodies. `<status>.json` means that status, and `<status>-<key>.json` is also allowed. `request.json` is a request body |
| `packages/contracts/field-map.json` | Maps each CMS screen field to a schema path or `"cms-only"`; drives the gap list |
| `packages/tokens/{package.json,tokens.json}` | Default design tokens |
| `scripts/lib/contracts/{spec,mock-spec}.ts` | Load the bundle, validate fixtures, build the mock spec |
| `scripts/lib/extract/{dom,tokens,settings,navigation,pages,legal,services,case-studies,insights,misc}.ts` | Parse `reference/website` per area |
| `scripts/{extract-fixtures,contracts-validate,contracts-mock-spec,contracts-smoke,contract-gaps}.ts` | CLIs |
| `packages/api-client/src/{client.ts,index.ts}` | `createApiClient` |
| `docs/adr/0002-api-first-openapi.md` (rewrite), `docs/adr/0004-contract-validation-deps.md`, `docs/api-change-process.md`, `docs/contract-gaps.md` | Docs |

---

### Task 1: Branch, ADRs, and the fixture validation harness

**Files:**
- Create: `docs/adr/0004-contract-validation-deps.md`, `scripts/lib/contracts/spec.ts`, `scripts/lib/contracts/spec.test.ts`, `scripts/contracts-validate.ts`
- Modify: `docs/adr/0002-api-first-openapi.md`, root `package.json` (add `ajv`, `ajv-formats` devDependencies; scripts `contracts:bundle`, `contracts:validate`), `packages/contracts/package.json` (`build` writes both `dist/openapi.yaml` and `dist/openapi.json`; add `bundle` alias)

**Interfaces:**
- Produces, in `spec.ts`:
  - `type Spec = Record<string, any>`
  - `loadSpec(path?: string): Spec`, defaulting to `packages/contracts/dist/openapi.json`
  - `fixtureTarget(rel: string): { operationId: string; status: string; kind: 'request' | 'response'; key: string }`. `rel` is relative to `fixtures/`: `getSettings/default.json` becomes status `200`, `createEnquiry/422.json` becomes `422`, `createEnquiry/request.json` becomes kind `request`, and `getSubService/201-x` is invalid.
  - `schemaFor(spec: Spec, t: ReturnType<typeof fixtureTarget>): object`. It finds the operation by `operationId` and returns the `application/json` or `application/problem+json` schema, with `$ref`s already resolved by the bundle. It throws `Unknown operationId` or `No <status> response`.
  - `validateFixture(spec: Spec, rel: string, data: unknown): { ok: boolean; errors: string[] }`. It uses Ajv with `strict:false`, `allErrors:true`, formats, and OpenAPI `nullable`. It adds an error for any string containing `data:image`.
  - `listFixtures(dir?: string): string[]` returns relative paths.
  - `missingOperations(spec: Spec, rels: string[]): string[]` returns operationIds with no 200/201 fixture.

- [ ] **Step 1:** `git switch -c phase/F1-contract`. Write ADR-0004 (format of `0000-template.md`) justifying `ajv` and `ajv-formats`: the PRD's validator `osteel/openapi-httpfoundation-testing` is PHP-only, so TS needs its own check. Rewrite ADR-0002 to say OpenAPI 3.0.3, Hey API, Redocly, Prism, the fixture layout and the `contracts:*` scripts. Keep its status and date, and add an "Amended 2026-12-08" line.
- [ ] **Step 2: Write the failing tests** in `spec.test.ts` using a 3-path inline spec object:
  - `fixtureTarget('createEnquiry/422.json')` → `{operationId:'createEnquiry', status:'422', kind:'response', key:'422'}`
  - `fixtureTarget('createEnquiry/request.json').kind === 'request'`
  - `validateFixture(spec,'getHealth/default.json',{status:'ok'}).ok === true`
  - `validateFixture(spec,'getHealth/default.json',{status:5}).ok === false`
  - A nullable string accepts `null`.
  - A string value `"data:image/png;base64,AAAA"` returns `ok:false` with an error naming the pointer.
  - `missingOperations` lists an operation that has only a 404 fixture.
- [ ] **Step 3:** Run `node --test scripts/lib/contracts/spec.test.ts`. Expected: FAIL (module not found).
- [ ] **Step 4:** Implement `spec.ts`. Compile once per schema and cache the validators. `contracts-validate.ts` loads the spec, walks `listFixtures()`, prints one line per fixture, prints `missingOperations`, and exits 1 on any failure or missing operation. Wire the root scripts: `contracts:bundle` = `pnpm --filter @gigastack/contracts build`, `contracts:validate` = `pnpm contracts:bundle && node scripts/contracts-validate.ts`. Run `pnpm install` to update the lockfile.
- [ ] **Step 5:** Run the tests again. Expected: all PASS.
- [ ] **Step 6:** Commit `chore(F1): branch, ADR-0004 and fixture validation harness (NFR2)`.

---

### Task 2: Default design tokens

**Files:**
- Create: `packages/tokens/package.json` (`@gigastack/tokens`, private, `exports: {"./tokens.json":"./tokens.json"}`), `packages/tokens/tokens.json`, `scripts/lib/extract/tokens.ts`, `scripts/lib/extract/tokens.test.ts`
- Modify: `pnpm-workspace.yaml` only if the glob misses it (it does not)

**Interfaces:**
- Produces: `parseTokens(html: string): Tokens`, where
  ```ts
  type Tokens = { light: Record<string,string>; dark: Record<string,string>; scale: Record<string,string> }
  ```
  - `light` holds the `:root` colour tokens (`--color-*`), keyed with the leading `--`.
  - `dark` holds the same keys resolved from the `[data-theme="dark"]` block by looking up the `--dark-*` definitions in `:root`.
  - `scale` holds the non-colour variables (type, spacing, radius, shadows, container, gradients).
- `scripts/extract-fixtures.ts` (Task 3) writes `packages/tokens/tokens.json` using it.

- [ ] **Step 1: Write failing tests:** parse `reference/website/gigastack-technology-home.html` and assert:
  - `Object.keys(light)` contains `--color-primary` and `--color-surface-page`.
  - `dark['--color-surface-page'] === ` the value of `--dark-surface-page` read independently from the same HTML with a regex.
  - Every key in `dark` exists in `light`.
  - No value contains `var(`, so all values are resolved.
  - Parsing `about.html` and `contact.html` gives deep-equal output, so the token blocks are identical across pages.
- [ ] **Step 2:** Run `node --test scripts/lib/extract/tokens.test.ts`. Expected: FAIL.
- [ ] **Step 3:** Implement `parseTokens` with jsdom, reading the `<style>` text. Pick the `:root{...}` declaration block with `--color-` entries (there are two `:root` blocks) and the `[data-theme="dark"]{...}` block. Resolve `var(--x)` one level at a time until none are left.
- [ ] **Step 4:** Run the tests. Expected: PASS. Then write `tokens.json` through the Task 3 CLI. Until that exists, run a one-off `node -e` that calls `parseTokens` and writes the file.
- [ ] **Step 5:** Commit `feat(F1): default design tokens from website :root and dark blocks (FR-W04)`.

---

### Task 3: Shared schemas, health, redirects, sitemap, enquiries, and Settings with Navigation

This is the largest area, and it comes first because Settings carries the tokens.

**Files:**
- Create: schemas `Media, Seo, Problem, ContentBlock, Redirect, SitemapEntry, EnquiryRequest, EnquiryResponse, Health, Settings, Navigation` under `openapi/components/schemas/`; paths `health.yaml, settings.yaml, navigation.yaml, redirects.yaml, sitemap.yaml, enquiries.yaml`; `scripts/lib/extract/{dom,settings,navigation,misc}.ts` with tests; `scripts/extract-fixtures.ts`
- Modify: `openapi/openapi.yaml` (`paths:`, `components.securitySchemes.bearerAuth`, shared `responses` `Problem401/404/422/429`), root `package.json` (`contracts:extract`)

**Interfaces:**
- Produces in `dom.ts`:
  - `loadPage(file: string): Document`
  - `txt(el: Element | null): string`, which is `textContent` with only whitespace runs collapsed and no entity or quote changes
  - `media(img: Element): Media`, which returns `{url:'/images/<hash>.<ext>', width, height, alt, srcset: []}`. The width and height come from the PNG/JPEG header bytes.
- Produces:
  - `extractSettings(): Settings`, for the settings fixture
  - `extractNavigation(): Navigation`
  - `extractMisc(): { redirects: Redirect[]; sitemap: SitemapEntry[]; enquiry: {request, created, invalid}; health }`
- Settings top-level keys (one per tab): `brand` (colours + dark-mode policy + logos + icons + name + tagline), `theme` (tokens, fonts, sizes by screen, radius, shadows, spacing), `header`, `footer`, `homepage`, `layout`, `components` (buttons, form fields, messages, popups), `contact` (company, channels, social), `seo` (search defaults, link previews, business, 404), `integrations` (analytics IDs, verification, custom scripts), `status` (maintenance), `cookies`, `region`. Include `announcement` inside `header`, and `cta`/`newsletter` inside `footer`.
- Limits as in Global Constraints. Every audit-cms row for `site-settings` must map to a schema field. Rows like Import and Preview size are `cms-only` in `field-map.json`.
- Settings fixture: `theme.tokens` equals `packages/tokens/tokens.json`. Contact data comes from the website footer, and the 404 text from `gigastack-technology-404.html`.
- Navigation: `{ header: {items: NavItem[]}, megaMenu: {pillars: [{label, tagline, href, children: [{label, href}]}]}, footer: {columns: [{heading, links}]}, legal: [{label, href}] }`. There are 5 pillars and 27 children.

- [ ] **Step 1: Write the failing tests:**
  - `dom.test.ts`: `txt` keeps `’`; `media` of the first home `<img>` has a `/images/…` url and positive width and height. The file named in the url exists in `apps/web/public/images/`.
  - `settings.test.ts`: `extractSettings().seo.notFound.heading === 'This page isn’t available'` and `theme.tokens` deep-equals `tokens.json`.
  - `navigation.test.ts`: `megaMenu.pillars.length === 5` and the sum of `children` is 27. Sub-service hrefs equal the link hrefs in the 404 page's nav, converted to `/services/<pillar>/<slug>`. Footer legal links are privacy and terms.
- [ ] **Step 2:** Run `node --test "scripts/lib/extract/*.test.ts"`. Expected: FAIL.
- [ ] **Step 3:** Write the schemas and paths, then run `pnpm contracts:lint`. Expected: no errors. Each operation needs `operationId` (`getHealth getSettings getNavigation listRedirects getSitemap createEnquiry`), `security`, `x-cache-tags`, and 200/401/404 or 201/422/429 responses. `EnquiryRequest` takes its fields, limits, hints, budget options, city datalist and honeypot `website` from `gigastack-technology-contact.html`. `EnquiryResponse` is `{reference: string, pattern ^LD-\d{4,}$}`.
- [ ] **Step 4:** Implement the extractors and `extract-fixtures.ts` (`runAll()` writes JSON with `JSON.stringify(x,null,2)+'\n'`, sorted keys off). Also write `tokens.json`. Fixtures written: `getHealth/default.json`, `getSettings/default.json`, `getNavigation/default.json`, `listRedirects/default.json`, `getSitemap/default.json`, and `createEnquiry/{request,201,422}.json`. The 422 and 429 shapes use the Problem schema with `errors` keyed by field and the messages shown on the contact page. `getSitemap` lists the 48 routes with `lastModified` dates. `listRedirects` is an empty array, or the redirects present in `reference/` if there are any.
- [ ] **Step 5:** Run `pnpm contracts:extract && pnpm contracts:validate`. Expected: all listed fixtures OK, and `missingOperations` lists only operations from later tasks. Run `node --test "scripts/lib/extract/*.test.ts"`. Expected: PASS.
- [ ] **Step 6:** Commit `feat(F1): settings, navigation, enquiry and shared schemas with fixtures (FR-A01, FR-A02)`.

---

### Task 4: Pages (home, about, contact) and LegalPage

**Files:**
- Create: schemas `Page, HomePage, AboutPage, ContactPage, LegalPage, Section*`; paths `pages.yaml, legal.yaml`; `scripts/lib/extract/{pages,legal}.ts` with tests

**Interfaces:**
- Consumes: `Seo`, `Media` and `ContentBlock` from Task 3, and `loadPage`/`txt`/`media` from `dom.ts`.
- Produces: `extractPage(key: 'home'|'about'|'contact'): Page` and `extractLegal(slug: 'privacy-policy'|'terms'): LegalPage`.
- `getPage` path parameter `key` has enum `home|about|contact`, and the response is a `oneOf` with `discriminator.propertyName: key`. Section lists and fields follow the page editors in `docs/audit-cms.md` (`page-editor-homepage`, About, Contact). The homepage fixture has `featuredCaseStudies` (≤2) and `insights` (exactly 3, `minItems:3, maxItems:3`).
- `LegalPage`: `{slug, title, effectiveDate (date, nullable), sections: [{number, heading, body}], seo}`. The `legal-editor-privacy` screen pins the field names.

- [ ] **Step 1: Write failing tests:**
  - `extractPage('home').insights.length === 3`.
  - `extractPage('home').h1` equals the `<h1>` text of the home HTML, character for character.
  - `extractLegal('terms').sections` numbering is contiguous from 1.
  - A hand-built home page with 2 insights fails `validateFixture`.
  - A `null` effective date passes.
- [ ] **Step 2:** Run the tests. Expected: FAIL.
- [ ] **Step 3:** Write the schemas and paths, then lint. `getLegalPage` documents `404` as a Problem for drafts.
- [ ] **Step 4:** Implement the extractors and register them in `extract-fixtures.ts`. Fixtures: `getPage/{home,about,contact}.json` and `getLegalPage/{privacy-policy,terms}.json`. Add `getLegalPage/404.json`, a Problem with `status:404`, since the PRD says draft legal returns 404.
- [ ] **Step 5:** Run `pnpm contracts:extract && pnpm contracts:validate` and the tests. Expected: PASS.
- [ ] **Step 6:** Commit `feat(F1): page and legal schemas with fixtures (FR-A01)`.

---

### Task 5: Services and SubServices

**Files:**
- Create: schemas `Service, ServiceSummary, SubService, SubServiceSummary, SubServiceSection*, ServiceList`; paths `services.yaml`; `scripts/lib/extract/services.ts` with tests

**Interfaces:**
- Produces: `extractServices(): { list: ServiceList; services: Record<string, Service>; subServices: Record<string, SubService> }`. Service keys are pillar slugs, and sub-service keys are `<slug>`.
- `Service` fields follow `service-editor-*` for the 5 pillar pages: name, slug, hero headline, highlighted phrase (nullable), lead, `painPoints` (exactly 4), offer (`enum Launch|Optimize|Grow|Evolve`), timeline, includes, pricing, `resultsPoints` (exactly 3), handover, `relatedCaseStudy` (nullable slug), featured image with alt, `whatYouGet` (4–6 of `{title, line}`), `faqs` (0+ of `{question, answer}`), `seo`.
- `SubService`: the same family plus `layout` (`enum` of the 3 layouts named by the `sub-service-new` screen) and `sections` as `oneOf` with `discriminator.propertyName: type`, with one `Section*` schema per section type that appears in the 27 pages. Derive the layout and section types by grouping pages by their `<main>` section class sequence (see the "service" template group in `docs/audit-website.md`).
- `listServices` returns 5 services in menu order, each with `subServices` summaries (`name, slug, href`). Nullable fields use `nullable: true`.

- [ ] **Step 1: Write failing tests:**
  - `Object.keys(subServices).length === 27` and `Object.keys(services).length === 5`.
  - Every `SubService.layout` is in the enum.
  - Every `whatYouGet.length` is between 4 and 6.
  - Synthetic payloads with 3 and 7 `whatYouGet` items are both rejected by `validateFixture`.
  - `painPoints` with 3 items is rejected.
  - A blank "Highlighted phrase" becomes `null`.
- [ ] **Step 2:** Run the tests. Expected: FAIL.
- [ ] **Step 3:** Write the schemas and paths. `getService` takes `pillar`, and `getSubService` takes `pillar` and `slug`. Both have `404`. Lint.
- [ ] **Step 4:** Implement the extractor. Fixtures: `listServices/default.json`, `getService/<pillar>.json` (5), `getSubService/<slug>.json` (27), and `getService/404.json` and `getSubService/404.json` (Problem). Note that the website lists 32 service pages: 5 pillars and 27 sub-services.
- [ ] **Step 5:** Run extract, validate and tests. Expected: 5 + 27 + list fixtures OK.
- [ ] **Step 6:** Commit `feat(F1): service and sub-service schemas with fixtures (FR-A01)`.

---

### Task 6: Case studies and Insights

**Files:**
- Create: schemas `CaseStudy, CaseStudySummary, CaseStudyList, Insight, InsightSummary, InsightList`, plus `ContentBlock` variants if Task 3 left them as stubs; paths `case-studies.yaml, insights.yaml`; `scripts/lib/extract/{case-studies,insights}.ts` with tests

**Interfaces:**
- `ContentBlock` is `oneOf` with `discriminator.propertyName: type`: `heading{level 2|3,text}`, `paragraph{text}`, `quote{text,attribution?}`, `image{media: Media, caption?}`, `stat{value,label}`.
- `CaseStudy`: fields from `case-study-editor-accounting` (including `sample: boolean`, results each with `verified: boolean` and a `source`, and `blocks: ContentBlock[]`). `CaseStudyList`: `{ items: CaseStudySummary[], filters: { industries: string[], services: string[] } }`. Take the filter options from the `case-studies` page.
- `Insight`: from `article-editor` (topic enum from the website's `data-topic` values, `readTimeMinutes`, `relatedService`, `blocks`). `InsightList`: `{ items, topics: string[] }`.
- Produces: `extractCaseStudies(): {list, items: Record<string, CaseStudy>}` and `extractInsights(): {list, items: Record<string, Insight>}`.

- [ ] **Step 1: Write failing tests:**
  - 3 case studies and 3 insights are extracted.
  - Every `blocks[].type` is in the block enum.
  - Every image block's `media.url` file exists in `apps/web/public/images/`.
  - `readTimeMinutes` is a positive integer.
  - A case study with an unknown block `type` is rejected.
  - Each list's `items` slugs equal the detail fixture keys.
- [ ] **Step 2:** Run the tests. Expected: FAIL.
- [ ] **Step 3:** Write the schemas and paths (`listCaseStudies getCaseStudy listInsights getInsight`, each with `404` for the detail operations). Lint.
- [ ] **Step 4:** Implement the extractors and register them. Fixtures: `listCaseStudies/default.json`, `getCaseStudy/<slug>.json` (3), `listInsights/default.json`, `getInsight/<slug>.json` (3), and the two `404.json`.
- [ ] **Step 5:** Run extract, validate and tests. Expected: PASS, and `missingOperations` is empty except `getPreview`.
- [ ] **Step 6:** Commit `feat(F1): case study and insight schemas with fixtures (FR-A01)`.

---

### Task 7: Preview endpoint, mock server and curl smoke test

**Files:**
- Create: `openapi/paths/preview.yaml` (`getPreview`), `scripts/lib/contracts/mock-spec.ts`, `scripts/lib/contracts/mock-spec.test.ts`, `scripts/contracts-mock-spec.ts`, `scripts/contracts-smoke.ts`
- Modify: `packages/contracts/package.json` (`mock` builds the mock spec, then runs `prism mock dist/openapi.mock.json --port 4010`), root `package.json` (`contracts:smoke`), `.gitignore` check that `dist/` is ignored

**Interfaces:**
- Consumes: `loadSpec`, `fixtureTarget`, `listFixtures` from Task 1.
- Produces: `buildMockSpec(spec: Spec, fixturesDir: string): Spec`. For each fixture it adds `responses[status].content[mediaType].examples[key] = {value: <json>}` to the operation. It orders the `default` or first key first and removes any inline `example`. It returns a deep copy.
- `getPreview`: `GET /preview/{type}/{id}` with `type` enum `page|legal|service|sub-service|case-study|insight`, a ULID `id`, and `expires` and `signature` query parameters. It returns the same payload as the matching read endpoint through `oneOf`. Its fixture, `getPreview/default.json`, reuses the home page fixture. Use `Prefer: example=default` for it.

- [ ] **Step 1: Write the failing test:** with a 1-operation spec and two fixtures `a/default.json` and `a/x.json`, `buildMockSpec` yields examples with keys `['default','x']`, and it does not mutate the input.
- [ ] **Step 2:** Run `node --test scripts/lib/contracts/mock-spec.test.ts`. Expected: FAIL.
- [ ] **Step 3:** Implement `buildMockSpec`, plus `contracts-mock-spec.ts`, which writes `dist/openapi.mock.json`. Then implement `contracts-smoke.ts`. It spawns `prism mock` on port 4010, waits until the port answers, and for every fixture issues `fetch` with `Authorization: Bearer test` and `Prefer: example=<key>` (and `Prefer: code=<status>` for non-200). It asserts the body deep-equals the fixture file. It prints the equivalent `curl` line for each, prints a pass/fail table, kills Prism, and exits non-zero on any failure.
- [ ] **Step 4:** Run the unit test. Expected: PASS. Run `pnpm contracts:smoke`. Expected: one OK row per fixture, including the 404 Problem for `getLegalPage` and the 422 for `createEnquiry`.
- [ ] **Step 5:** Run `pnpm contracts:lint`. Expected: 0 errors, and no warnings about unused components.
- [ ] **Step 6:** Commit `feat(F1): preview endpoint and Prism mock serving fixtures (FR-A01, NFR2)`.

---

### Task 8: Fidelity sweep over all fixtures

**Files:**
- Create: `scripts/lib/extract/fidelity.test.ts`

**Interfaces:**
- Consumes: every fixture, plus `loadPage` and `txt`.

- [ ] **Step 1: Write the tests:**
  - No fixture contains `data:image`.
  - No fixture string contains a U+FFFD character or a literal `&amp;`, `&nbsp;`, `&#`.
  - For each of `home, about, contact, privacy-policy, terms, 404` and each 27 sub-service page, every `<h1>`/`<h2>` text of the HTML appears verbatim as a string value in the matching fixture. Take the page-to-fixture pairs from the extractors' own `fixtureFor(page)` mapping.
  - The sum of fixture counts equals 5 services + 27 sub-services + 3 case studies + 3 insights + 3 pages + 2 legal.
- [ ] **Step 2:** Run `node --test scripts/lib/extract/fidelity.test.ts`. Expected: it fails where an extractor lost or altered text.
- [ ] **Step 3:** Fix the extractors, never the tests or the reference. If copy cannot be represented in the schema, add the field (Task 3–6 schemas) and re-extract.
- [ ] **Step 4:** Run `pnpm test:scripts && pnpm contracts:validate`. Expected: PASS.
- [ ] **Step 5:** Commit `test(F1): fixture fidelity sweep against reference/website (NFR2)`.

---

### Task 9: Generated client and `createApiClient`

**Files:**
- Create: `packages/api-client/src/client.ts`, `packages/api-client/src/client.test.ts`
- Modify: `packages/api-client/openapi-ts.config.ts`, `packages/api-client/src/index.ts`, `packages/api-client/package.json` (`test` script, `node --test`)

**Interfaces:**
- Consumes: the generated SDK functions and `client` from `./generated`.
- Produces:
  ```ts
  export function createApiClient(baseUrl: string, token: string): {
    client: Client                 // the hey-api client-next instance
    sdk: typeof import('./generated/sdk.gen')
  }
  ```
  The returned client has `baseUrl` set to `baseUrl` with no trailing slash, and it sends `Authorization: Bearer <token>` and `Accept: application/json, application/problem+json`. No module-level state is shared between two clients.

- [ ] **Step 1: Write the failing tests** in `client.test.ts`, with an injected `fetch` stub:
  - `createApiClient('http://x/api/v1/', 't')` requests `http://x/api/v1/settings` with header `Authorization: Bearer t`.
  - Two clients with different tokens do not leak headers.
  - Generated zod schemas parse every `getSubService/*.json` and `getService/*.json` fixture. This is the Zod round trip the web app depends on in W1.
- [ ] **Step 2:** Run `pnpm --filter @gigastack/api-client test`. Expected: FAIL.
- [ ] **Step 3:** Set the plugins in `openapi-ts.config.ts`: `@hey-api/client-next`, `@hey-api/typescript`, `@hey-api/sdk`, `zod`, with input `../contracts/dist/openapi.json`. The config keeps the `@hey-api/client-next` runtime config file that `createApiClient` calls into. Run `pnpm contracts:bundle && pnpm api-client:gen`. Implement `client.ts` with `createClient(createConfig({...}))` from the generated `client` module. Export `createApiClient`, the generated types and zod from `index.ts`. If the generated import paths differ from these names, use the generated ones.
- [ ] **Step 4:** Run `pnpm --filter @gigastack/api-client test && pnpm --filter @gigastack/api-client typecheck && pnpm --filter @gigastack/api-client lint`. Expected: PASS. Confirm `src/generated` is git-ignored or committed according to the existing `.gitignore`, and keep that behaviour.
- [ ] **Step 5:** Commit `feat(F1): api-client generation and createApiClient (FR-A04)`.

---

### Task 10: Process docs and CI wiring

**Files:**
- Create: `docs/api-change-process.md`
- Modify: `.github/workflows/ci.yml` (after the existing `pnpm contracts:lint` step add `pnpm contracts:validate` and `pnpm contracts:smoke`), `docs/prd.md` (FR-A rows for the F1 endpoints, matching IDs already used in the plan), `turbo.json` only if a new task needs outputs

**Interfaces:** none.

- [ ] **Step 1:** Write `docs/api-change-process.md`: the one-PR order (spec + fixtures, `contracts:lint`, `contracts:validate`, `api-client:gen`, CMS contract test, web change), the naming rule for fixtures, how to add an endpoint or a field, the rule that breaking changes go to `/api/v2`, and the commands. Every command named must exist in root `package.json`.
- [ ] **Step 2:** Add the CI steps. Run `pnpm contracts:lint && pnpm contracts:validate && pnpm contracts:smoke` locally. Expected: PASS.
- [ ] **Step 3:** Run `pnpm build && pnpm test && pnpm lint && pnpm typecheck`. Expected: PASS, with no regression to F0.
- [ ] **Step 4:** Commit `docs(F1): API change process and CI contract checks (FR-A04, NFR2)`.

---

### Task 11: Gap list

**Files:**
- Create: `packages/contracts/field-map.json`, `scripts/lib/contract-gaps.ts`, `scripts/lib/contract-gaps.test.ts`, `scripts/contract-gaps.ts`, `docs/contract-gaps.md`
- Modify: root `package.json` (`contracts:gaps`)

**Interfaces:**
- Produces:
  - `screenFields(auditMd: string): {screen: string; section: string; field: string}[]`, which parses the field tables of `docs/audit-cms.md`.
  - `fieldMap: Record<screenNoun, Record<'Section / Field', string>>`, where each value is a schema pointer such as `Settings#/properties/header/properties/button/properties/label`, or the literal `"cms-only"`.
  - `findGaps(rows, map, spec): { unmapped: Row[]; danglingPointers: string[]; limitMismatches: {pointer: string; screen: number; spec: number | null}[] }`. Limit mismatches compare the audit's Limit and Min–Max columns with `maxLength`/`minItems`/`maxItems`/`minimum`/`maximum`.
  - `uncoveredText(html: string, fixtureJson: unknown): string[]`, which returns visible `<main>` text nodes (≥ 3 characters, not inside `script`, `style`, `svg`) that are absent from every string of the fixture.
- `contract-gaps.ts` writes `docs/contract-gaps.md` with three sections: CMS screen fields not covered, limit mismatches, and website text not covered per page. Screens that are not content (sign-in, leads, users, media-library, export-csv, dashboards) are `cms-only` with a one-line reason each.

- [ ] **Step 1: Write failing tests:**
  - `screenFields` on a 3-row sample table returns 3 rows.
  - `findGaps` flags a row with no map entry, a pointer that does not resolve in the spec, and a `Limit 60` against `maxLength: 80`.
  - `uncoveredText('<main><p>Hello world</p></main>', {a:'Hello'})` returns `['Hello world']`, and `{a:'Hello world'}` returns `[]`.
- [ ] **Step 2:** Run `node --test scripts/lib/contract-gaps.test.ts`. Expected: FAIL.
- [ ] **Step 3:** Implement the functions and CLI, then fill `field-map.json` for the content screens: `site-settings`, page editors, legal editor, service and sub-service editors, case-study and article editors, the SEO panel, and the enquiry fields shown in `lead-detail`. Run `pnpm contracts:gaps`.
- [ ] **Step 4:** Resolve every gap the report shows that is a contract defect by changing the spec or fixtures (back through the owning task's schema). Gaps that are by design, such as the CMS-only fields (password, role, import file), stay listed with a reason. Re-run until the remaining list is only intentional. Do not edit `reference/`.
- [ ] **Step 5:** Run `node --test scripts/lib/contract-gaps.test.ts && pnpm test:scripts`. Expected: PASS.
- [ ] **Step 6:** Commit `docs(F1): contract gap list against CMS screens and website pages (FR-A04)`.

---

### Task 12: Gate run

**Files:** none changed unless a check fails.

- [ ] **Step 1:** Run `pnpm contracts:lint`. Expected: 0 errors and 0 warnings.
- [ ] **Step 2:** Run `pnpm contracts:validate`. Expected: every fixture OK and no missing operations.
- [ ] **Step 3:** Run `pnpm contracts:smoke`. Expected: one OK row per fixture. As a manual spot check, run `pnpm contracts:mock` and in another shell `curl -s -H "Authorization: Bearer x" localhost:4010/settings` and `curl -s -H "Prefer: example=web-design" localhost:4010/services/web-design/web-design`. Expected: fixture JSON.
- [ ] **Step 4:** Run `pnpm build && pnpm test && pnpm lint && pnpm typecheck`. Expected: PASS.
- [ ] **Step 5:** Report to the user: the lint, validate and smoke output, the fixture counts per operation, and the full `docs/contract-gaps.md`. Then stop. Do not open or merge a PR without a go-ahead.

---

## Self-review

- **Spec coverage:** item 1 → Tasks 3–7; item 2 → Tasks 3–6 and 8; item 3 → Task 2; item 4 → Tasks 1 and 7 (`contracts:lint` already exists); item 5 → Task 9; item 6 → Tasks 1 and 10; gate → Tasks 7, 11 and 12.
- **Types:** `fixtureTarget`, `validateFixture`, `buildMockSpec`, `createApiClient` and the `extract*` names are the same wherever they are used.
- **Known risk:** the exact section lists of Page, Service and SubService depend on the reference HTML. Tasks 4 and 5 derive them from the audit and the editors, and the fidelity sweep (Task 8) and gap list (Task 11) are what prove nothing was dropped.
