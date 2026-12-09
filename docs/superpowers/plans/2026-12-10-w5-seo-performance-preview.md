# W5 SEO, Performance, Preview and Revalidation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Every public route carries canonical, Open Graph, Twitter and JSON-LD metadata from the API, the site serves sitemap.xml and robots.txt, the CMS can revalidate by tag and preview drafts, every page carries security headers and a CSP, and Lighthouse budgets are met and enforced in CI.

**Architecture:** Metadata is built by pure functions in `lib/seo/*` from `Settings.seo` and each page's `Seo`, and called from each route's `generateMetadata`. Two website endpoints serve the CMS: `/api/revalidate` and `/api/draft`. They are written into the contract first. Draft content is used only for the one item named in an httpOnly cookie, and only while Next draft mode is on, so every page still prerenders. Security headers come from `next.config.ts`. The CSP is set per request in `proxy.ts`, which already holds Settings.

**Tech Stack:** Next.js 16.5 (App Router, `cacheComponents`, Turbopack), `next/og` `ImageResponse`, `schema-dts` (dev, PRD table), `@lhci/cli` (dev, PRD table), Vitest, Playwright. No new dependencies.

**Spec:** docs/prd.md (W5 prompt; FR-W12, FR-W13, FR-A05, NFR-01, NFR-06, NFR-07, NFR-09; API rules "Revalidation" and "Preview"), packages/contracts/openapi (Settings.seo, Settings.integrations, Seo, SitemapEntry, `getPreview`).

## Decisions (made before writing; confirm at "go")

1. **Base branch.** `phase/W5-seo-performance-preview` branches from `phase/W4-case-studies-insights-contact`. The W4 PR is open and not yet merged, so this branch is rebased onto `main` once it is.
2. **Site address and staging.** `SITE_URL` (default `https://gigastacktechnology.in`) feeds `metadataBase`, canonicals and the sitemap. The site is indexable only when `SITE_ENV=production` **and** `Settings.seo.indexing` is on. Anything else gets `noindex` meta and `Disallow: /`, which matches the CMS copy "Staging sites are always hidden." If `SITE_ENV` is unset the site counts as staging, so a misconfigured deploy cannot be indexed by accident.
3. **"After consent where marked".** Neither the contract nor reference/cms marks custom scripts by consent category. The marking therefore goes in the script HTML itself. A `<script data-consent="analytics">` or `data-consent="marketing"` tag in `Settings.integrations.scripts.head/body` waits until that category is granted, under the same gate rules as `allowedTags` in lib/consent.ts. Unmarked scripts run on every page. No contract or CMS change is needed. The CMS help text for this goes to the C7 phase.
4. **CSP without nonces.** A nonce forces every page to render dynamically, which loses the 47 prerendered pages and the Performance budget. So the CSP is static per request:
   - `script-src` needs `'unsafe-inline'` for Next's inline flight data, the next-themes script and the announcement installer.
   - Hosts are allowed for Turnstile, GA4/GTM and the Meta pixel, plus the `src` origins of the custom scripts in Settings.
   - `font-src 'self'`, because next/font self-hosts the fonts.
   - `img-src` allows `'self'`, `data:` and the CMS origin.

   The other headers (HSTS, nosniff, Referrer-Policy, Permissions-Policy, X-Frame-Options) go on every path via `next.config.ts`.
5. **Open Graph images are route handlers, not `opengraph-image.tsx` files.** Next's file convention always emits `og:image` and takes precedence over metadata. That would ignore both `Settings.seo.openGraph = false` and a page's own `seo.socialImage`. So `app/og/[template]/[[...key]]/route.tsx` renders the per-template card, and `generateMetadata` points to it only when no social image is set.
   - Templates: home, service, sub-service, case-study, insight.
   - Image order: the page's `seo.socialImage`, then the template card, then `Settings.seo.socialImage`. The settings image is used for routes without a template.
   - The card is new design, because reference/website has no OG image. It is 1200×630, with tokens only: the inverse surface, the brand gradient bar, the logo, the template eyebrow and the page's h1. **The product owner signs it off at the gate.**
   - Fonts: Sora 700 and Manrope 500 TTFs (OFL) are committed under `apps/web/assets/og/`. These are font files, not packages.
6. **The website's endpoints go into the contract.** CLAUDE.md makes packages/contracts the only contract between the apps, and the CMS C-phases will call these endpoints. OpenAPI 3.0.3 has no `webhooks` section, so they go in `packages/contracts/openapi/website.yaml`, a second spec that `contracts:lint` and `contracts:validate` also cover. Fixtures go in `fixtures/website/`.
7. **Immediate expiry.** `revalidateTag(tag, { expire: 0 })`. With the `"max"` profile, the first visitor after a publish would still be served stale content, which breaks "live within 60 seconds". `all` is sent as the single tag `all`: every read and every proxy cache entry already carries it.
8. **Draft mode is verified by the CMS.** The website does not hold the CMS signing key. `/api/draft` sends `expires` and `signature` on to `GET /preview/{type}/{id}`, and a 200 from that call is the check. No preview banner is added, because the reference has none. `/api/draft/disable` ends the preview.
9. **Lighthouse.**
   - Pages: `/`, `/services/web-design`, `/services/web-design/landing-page-design` and `/contact`.
   - Mobile preset, 3 runs, median.
   - Runs against `next start` built with the Prism mock and `SITE_ENV=production`.
   - There is no web job in `.github/workflows/ci.yml` today, and NFR-01 asks for Lighthouse "on every PR". So this phase adds a `web` job that runs lint, typecheck, unit tests and Lighthouse. Playwright stays local because of its 10-minute runtime; changing that is a separate decision.

## Global Constraints

- `pnpm dev`, `build`, `test`, `lint` and `typecheck` stay green. The W1–W4 e2e suite (849 tests) still passes, because the new head tags, the proxy CSP and headers must not change pixels or axe results.
- All 47 pages stay prerendered (`check:prerender`). Nothing in a page may call `cookies()` or `headers()` outside `draftMode().isEnabled`.
- Budgets (PRD NFR-01, NFR-09, Launch): Lighthouse mobile Performance ≥ 0.90, Accessibility = 1, SEO = 1; LCP < 2500 ms; CLS < 0.05. These apply to each of the 4 pages.
- NFR-07: CSP, HSTS, X-Content-Type-Options and Referrer-Policy are present.
- NFR-06: `REVALIDATE_SECRET` and `CMS_API_READ_TOKEN` are read only in `server-only` modules, and the bundle grep stays empty.
- Copy and fields come from the contract. Do not rename fields or rewrite copy. JSON-LD values come from Settings and page content only.
- No new dependency (CLAUDE.md). `schema-dts` and `@lhci/cli` are already in the PRD table.
- Conventional commits ending with requirement IDs, plus the Co-Authored-By line.

## Review Focus

1. **A wrong, missing or empty secret, or a malformed body, on `/api/revalidate`** → 401 or 400 problem+json, and nothing is revalidated. An empty `REVALIDATE_SECRET` must never match an empty header (test in Task 6).
2. **An expired or forged preview link, or the cookie of a different item** → the published page (or 404), and no draft content leaks to that item or any other route (tests in Task 7).
3. **`</script>` or `<!--` inside JSON-LD text** (a CMS title, an FAQ answer) → escaped, so the page HTML is not broken (test in Task 4).
4. **The indexing switch off, or `SITE_ENV` not production** → every page is `noindex`, `robots.txt` is `Disallow: /` with no Sitemap line, and the sitemap is empty (tests in Tasks 2 and 5).
5. **A custom script with an unknown `data-consent` value, malformed HTML, or `consentGate` off** → an unknown value is treated as marketing, i.e. the strictest category. Malformed HTML injects nothing and does not break the page. With the gate off, marked scripts run immediately, as `allowedTags` does (tests in Task 9).

---

## File Structure

| Path (apps/web unless noted) | Responsibility |
|---|---|
| `packages/contracts/openapi/website.yaml`, `fixtures/website/*` | Contract for `POST /api/revalidate` and `GET /api/draft` (Task 1) |
| `lib/site.ts` | `SITE_URL`, `isProduction()`, `indexable(settings, seo?)` |
| `lib/metadata.ts` | `pageMetadata` gains path, canonical, OG and Twitter |
| `lib/seo/og.ts`, `app/og/[template]/[[...key]]/route.tsx`, `assets/og/*.ttf` | OG card URL and rendering |
| `lib/seo/json-ld.ts`, `components/seo/json-ld.tsx` | schema-dts builders and the escaped `<script type="application/ld+json">` |
| `app/sitemap.ts`, `app/robots.ts` | sitemap.xml and robots.txt |
| `lib/revalidate.ts`, `app/api/revalidate/route.ts` | Webhook validation and tag revalidation |
| `lib/api/preview.ts`, `lib/api/index.ts`, `app/api/draft/route.ts`, `app/api/draft/disable/route.ts` | Draft mode |
| `lib/security/headers.ts`, `lib/security/csp.ts`, `next.config.ts`, `proxy.ts`, `lib/proxy/state.ts` | Headers and CSP |
| `lib/custom-scripts.ts`, `app/layout.tsx` | Custom scripts with consent |
| `e2e/support/cms-stub.ts`, `playwright.prod.config.ts`, `e2e/prod/*` | e2e against `next start`: revalidate, preview, headers, SEO head on every sitemap route |
| `lighthouserc.cjs`, `scripts/lighthouse.ts`, `.github/workflows/ci.yml` (root) | Budgets, local run and table, CI job |
| `apps/web/CLAUDE.md` | New env vars and rules |

---

### Task 1: Contract for the website's endpoints

**Files:** Create `packages/contracts/openapi/website.yaml`, `packages/contracts/fixtures/website/revalidate.request.json`, `revalidate.response.json` and `revalidate.problem.json`. Modify the root `package.json` scripts `contracts:lint` and `contracts:validate`, and the validate script's spec list (`scripts/` wherever `contracts:validate` resolves), so both specs are linted and their fixtures checked.

**Interfaces — Produces:**
- `POST /api/revalidate`:
  - Header: `x-revalidate-secret` (required).
  - Body: `{ tags: string[] }`, 1–100 items, each matching `^(all|settings|navigation|services|case-studies|insights|redirects|sitemap|(page|legal|service|sub-service|case-study|insight):[a-z0-9-]{1,80})$`.
  - `200 { revalidated: string[], now: string (date-time) }`.
  - `400` and `401` as `application/problem+json` (reuse `Problem.yaml` by `$ref`).
- `GET /api/draft?type&id&expires&signature`, with the same parameters as `getPreview`:
  - `307` to the item's path, setting the draft-mode cookie and `gs_preview`.
  - `401` problem+json when the CMS refuses the signature.
  - `400` for missing parameters.
- `GET /api/draft/disable` → `307` to `/`, clearing both cookies.

- [ ] **Step 1:** Write `website.yaml` (OpenAPI 3.0.3, `servers: [{ url: https://gigastacktechnology.in }]`) and the three fixtures, using tags from `getPage/home` and `getService/web-design`.
- [ ] **Step 2:** Run `pnpm contracts:lint && pnpm contracts:validate`. Expected: both specs are listed, and all fixtures, including the new ones, are valid. Then break one fixture (`tags: []`) and confirm validate fails, then restore it.
- [ ] **Step 3:** Commit `feat(W5): contract for the website's revalidate and draft endpoints (FR-W13, FR-A05)`.

### Task 2: Site address, indexing, canonical, Open Graph and Twitter

**Files:** Create `lib/site.ts` and `lib/site.test.ts`. Modify `lib/metadata.ts`, `app/layout.tsx` (replace the "Create Next App" metadata) and all 15 `generateMetadata` routes, and update `app/(site)/routes.test.ts` and `routes.w4.test.ts`.

**Interfaces — Produces:**
- `siteUrl(): URL`, from `SITE_URL` or else `https://gigastacktechnology.in`.
- `isProduction(): boolean`, i.e. `process.env.SITE_ENV === "production"`.
- `indexable(settings: Pick<Settings,"seo">, seo?: Pick<Seo,"noindex">): boolean`.
- `pageMetadata(seo: Seo, settings: Pick<Settings,"seo"|"brand">, page: { path: string; og?: OgCard | null; type?: "website" | "article"; publishedTime?: string }): Metadata`. The `Seo` type gains `canonicalUrl` and `socialImage` (from the contract's `Seo`). `OgCard` comes from Task 3; until then pass `null`.
- The root layout exports `generateMetadata()`, which returns:
  - `metadataBase: siteUrl()` and `title: { default: settings.seo.defaultTitle, template: "%s" }`.
  - `description: settings.seo.defaultDescription` and `applicationName: settings.brand.name`.
  - `verification: { google, other: { "msvalidate.01": bing } }`, each only when set.

- [ ] **Step 1: Write the failing tests.** In `lib/site.test.ts`:
  - `indexable` is true only when `SITE_ENV=production`, `indexing` is true and `noindex` is false. Test all 8 combinations.
  - `siteUrl()` defaults to `https://gigastacktechnology.in`.

  In `routes.test.ts` `pageMetadata`:
  - `alternates.canonical` is `seo.canonicalUrl` when set, else `page.path`.
  - `openGraph` is absent when `settings.seo.openGraph` is false.
  - Otherwise `openGraph` carries `{ type, url: path, title: <the pageTitle>, description, siteName: brand.name, images: [the first of seo.socialImage → og card → settings.seo.socialImage, as { url, width, height, alt }] }`.
  - `twitter.card === settings.seo.twitterCard`, with the same image.
  - `robots` is `{ index: false, follow: true }` whenever `indexable` is false.
  - The existing W3/W4 route tests now pass the route's own path (the hubs' fixed paths, and `href` for details).
- [ ] **Step 2:** Run `pnpm --filter @gigastack/web test -- site routes`. Expected: FAIL.
- [ ] **Step 3:** Implement. Each route passes its path: the fixed path for home, about, contact, thank-you, legal and the hubs, and `item.href` for services, sub-services, case studies and insights. Insights pass `type: "article"` and `publishedTime` from the contract's publish date.
- [ ] **Step 4:** Run the tests, then `typecheck`. Expected: PASS.
- [ ] **Step 5:** Commit `feat(W5): metadataBase, canonical, Open Graph and Twitter from settings, staging always noindex (FR-W12, NFR-09)`.

### Task 3: Open Graph cards per template

**Files:** Create `lib/seo/og.ts`, `lib/seo/og.test.ts`, `app/og/[template]/[[...key]]/route.tsx`, `assets/og/Sora-Bold.ttf` and `assets/og/Manrope-Medium.ttf` (from the Google Fonts OFL release). Modify the 5 template routes to pass `og`.

**Interfaces — Produces:**
- `type OgTemplate = "home" | "service" | "sub-service" | "case-study" | "insight"`.
- `type OgCard = { url: string; width: 1200; height: 630; alt: string }`.
- `ogCard(template: OgTemplate, key: string[], alt: string): OgCard`. The url is `/og/<template>/<...key>`: `[]` for home, `[pillar]`, `[pillar, slug]`, `[slug]`.

- [ ] **Step 1: Failing tests.**
  - `ogCard("sub-service", ["web-design","landing-page-design"], "…").url === "/og/sub-service/web-design/landing-page-design"`.
  - Route handler test: `GET` for `insight/enquiry-form-fixes` returns 200 `image/png`. An unknown slug returns 404. An unknown template returns 404.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement the route.
  - Read the item through `lib/api`, so the reads are cached and tagged, and render with `ImageResponse` from `next/og`.
  - Card content: the h1 text (`headline` / `title` from the contract), the eyebrow (`brand.name` · template label), the logo from `Settings.brand`, and colours from `Settings.theme.tokens`, falling back to `packages/tokens`.
  - `export const dynamic` is not used. Add `generateStaticParams` from the list reads so the cards prerender.
- [ ] **Step 4:** Run the tests. Open `/og/home` and one card per template in the browser and save PNGs to the scratchpad for the gate sign-off (Decision 5).
- [ ] **Step 5:** Commit `feat(W5): Open Graph cards per template, page social image first (FR-W12)`.

### Task 4: JSON-LD

**Files:** Create `lib/seo/json-ld.ts`, `lib/seo/json-ld.test.ts` and `components/seo/json-ld.tsx`. Modify `app/(site)/layout.tsx` (business node) and the pillar, sub-service, insight, case-study and other breadcrumbed routes.

**Interfaces — Produces** (all return `schema-dts` types):
- `businessNode(settings: Settings, site: URL): WithContext<Organization | ProfessionalService | LocalBusiness>`. Its `@type` is `settings.seo.business.type` and its `@id` is `${site}#organization`. It also carries:
  - `name` = `brand.name` and `legalName`.
  - `url` and `logo`.
  - `email` and `telephone` from `contact.channels`.
  - `address` from `contact.company`, only when present.
  - `sameAs` = the filled-in `contact.social` URLs.
- `serviceNode(item: Service | SubService, site: URL)`. Its `provider` is `{ "@id": …#organization }`, plus `name`, `description` (seo description fallback to lead) and `url`.
- `articleNode(insight: Insight, site: URL)`, with `headline`, `datePublished`, `author` (from the contract's author line), `publisher` `@id` and `image`.
- `breadcrumbNode(trail: { name: string; path: string }[], site: URL)`, built from the contract's `breadcrumb` fields.
- `faqNode(faqs: FaqItem[]): FAQPage | null`, which is null for an empty list.
- `<JsonLd data={...} />` renders `<script type="application/ld+json">` with `JSON.stringify(data).replace(/</g, "\\u003c")`.

Per route: business (every page); Service + BreadcrumbList + FAQPage (pillar, when it has faqs); Service + BreadcrumbList (sub-service); Article + BreadcrumbList (insight); BreadcrumbList (case study, hubs, legal).

- [ ] **Step 1: Failing tests.**
  - Each builder's output for the `getService/web-design` and `getInsight/enquiry-form-fixes` fixtures: types, `@id` links and absolute URLs.
  - `business.type = "LocalBusiness"` gives `@type: "LocalBusiness"`.
  - `faqNode([])` is null.
  - **Review Focus 3:** a title containing `</script><!--` renders inside the script with no literal `</script` and no `<!--`.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run. Expected: PASS, and the W3/W4 visual gate is unaffected (JSON-LD is not visible).
- [ ] **Step 5:** Commit `feat(W5): JSON-LD for the business, services, articles, breadcrumbs and FAQs (FR-W12, NFR-09)`.

### Task 5: sitemap.xml and robots.txt

**Files:** Create `app/sitemap.ts`, `app/robots.ts` and `app/seo-files.test.ts`.

**Interfaces:** Both consume `getSitemap()` and `getSettings()` (lib/api) and `siteUrl()` and `isProduction()` (Task 2).

- [ ] **Step 1: Failing tests.**
  - The sitemap lists every `indexable` entry of `getSitemap/default.json` as `{ url: new URL(path, siteUrl()).href, lastModified }`. The thank-you page and the 404 are absent.
  - With `seo.sitemap` false, or the site not indexable (**Review Focus 4**), the sitemap returns `[]`.
  - robots, indexable: `{ rules: [{ userAgent: "*", allow: "/", disallow: ["/api/", "/og/"] }], sitemap: "<site>/sitemap.xml" }`. The sitemap line is omitted when `seo.sitemap` is off.
  - robots, not indexable: `{ rules: [{ userAgent: "*", disallow: "/" }] }`.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run. Expected: PASS. Then run `pnpm --filter @gigastack/web build` and check both files prerender.
- [ ] **Step 5:** Commit `feat(W5): sitemap.xml from GET /sitemap and robots.txt honouring the indexing switch (FR-W12)`.

### Task 6: `/api/revalidate`

**Files:** Create `lib/revalidate.ts`, `lib/revalidate.test.ts` and `app/api/revalidate/route.ts`.

**Interfaces:**
- Consumes `forgetTags(tags)` (lib/proxy/tag-cache.ts) and `ALL` (lib/api/tags.ts).
- Produces:
  - `checkSecret(header: string | null, secret: string | undefined): boolean`. It is constant-time and false when either side is empty.
  - `parseTags(body: unknown): { ok: true; tags: string[] } | { ok: false; detail: string }`, using the Task 1 pattern and limits.
  - `POST(request: Request): Promise<Response>`.

- [ ] **Step 1: Failing tests** (mock `next/cache`):
  - Secret cases (**Review Focus 1**): a wrong secret, a missing header, and an unset `REVALIDATE_SECRET` with an empty header each give 401 problem+json. In each case `revalidateTag` is not called.
  - Body cases: invalid JSON, `{}`, `tags: []`, 101 tags, and `"page:../x"` each give 400 problem+json, with nothing revalidated.
  - `{ tags: ["page:home","settings"] }` gives 200 and the Task 1 response shape. `revalidateTag` is called with `("page:home", { expire: 0 })` and `("settings", { expire: 0 })`, and `forgetTags` with both.
  - `{ tags: ["all","page:home"] }` revalidates `all` once and nothing else, because `all` covers every tag.
  - Duplicate tags are revalidated once.
  - The response validates against `fixtures/website/revalidate.response.json`'s schema.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement. `lib/revalidate.ts` imports `"server-only"`.
- [ ] **Step 4:** Run. Expected: PASS. Grep the client bundle to confirm `REVALIDATE_SECRET` does not appear.
- [ ] **Step 5:** Commit `feat(W5): /api/revalidate by tag with the shared secret; all clears every tag (FR-W13, FR-A05)`.

### Task 7: Draft mode for CMS preview

**Files:** Create `lib/api/preview.ts`, `lib/api/preview.test.ts`, `app/api/draft/route.ts` and `app/api/draft/disable/route.ts`. Modify `lib/api/index.ts` (the getters for page, legal, service, sub-service, case study and insight) and `e2e/support/cms-stub.ts` (add `GET /preview/{type}/{id}`: valid when `signature === "e2e-valid"` and `expires` is in the future; otherwise 403; the body is the type's fixture with the heading prefixed "DRAFT ").

**Interfaces — Produces:**
- `type PreviewType = "page" | "legal" | "service" | "sub-service" | "case-study" | "insight"`.
- `type PreviewCookie = { type: PreviewType; key: string; id: string; expires: number; signature: string }`. It is stored as JSON in the httpOnly, `SameSite=Lax`, `Secure` (in production) cookie `gs_preview`, with Max-Age set to `expires - now`.
- `fetchPreview(type, id, expires, signature): Promise<{ key: string; path: string; data: unknown } | null>`:
  - Uncached: `cache: "no-store"`, outside `"use cache"`.
  - It parses with the schema chosen by `type` (contract gap W "Preview response union").
  - `key`: the page `key`, legal `slug`, service `slug`, sub-service `slug`, case-study `slug` or insight `slug`.
  - `path`: the item's `href`, or `/`, `/about`, `/contact` or `/<legal slug>`.
- `draftFor<T>(type: PreviewType, key: string): Promise<T | null>`. It returns null unless `(await draftMode()).isEnabled`. Only then does it read `cookies()`, and it returns null unless the cookie's `type` and `key` match. Otherwise it re-fetches the preview, which gives null once the link has expired.
- Each affected getter becomes `export async function getX(k) { return (await draftFor("x", k)) ?? cachedGetX(k); }`. The current `"use cache"` body is renamed `cachedGetX` and not exported.

- [ ] **Step 1: Failing tests.**
  - `/api/draft` without the parameters → 400.
  - The CMS answers 403 → 401, with no draft cookie and no `gs_preview` cookie (**Review Focus 2**).
  - A 200 → `draftMode().enable()`, the `gs_preview` cookie set, and a 307 to the item's path.
  - `draftFor` returns null when draft mode is off, without touching `cookies()`.
  - `draftFor` returns null for a cookie with a different key.
  - `draftFor` returns null when the preview call answers 403 (an expired link).
  - `/api/draft/disable` clears both cookies and redirects to `/`.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement. `preview.ts` imports `"server-only"`.
- [ ] **Step 4:** Run the units, then `build` and `check:prerender`. Expected: `All 47 pages are prerendered.`
- [ ] **Step 5:** Commit `feat(W5): draft mode from the CMS's signed preview URL, scoped to the previewed item (FR-W13, FR-C10)`.

### Task 8: Security headers and CSP

**Files:** Create `lib/security/headers.ts`, `lib/security/csp.ts` and `lib/security/security.test.ts`. Modify `next.config.ts` (`headers()`), `proxy.ts` (set the CSP on every response it returns: next, redirect, rewrite and maintenance) and `lib/proxy/state.ts` (add `scriptOrigins: string[]` from the custom scripts' `src` attributes, cached under the settings tags).

**Interfaces — Produces:**
- `securityHeaders(production: boolean): { key: string; value: string }[]`, which returns:
  - `Strict-Transport-Security: max-age=63072000; includeSubDomains`, in production only.
  - `X-Content-Type-Options: nosniff`.
  - `Referrer-Policy: strict-origin-when-cross-origin`.
  - `X-Frame-Options: DENY`.
  - `Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=()`.
- `contentSecurityPolicy(opts: { dev: boolean; cmsOrigin: string | null; scriptOrigins: string[] }): string`, with these directives:
  - `default-src 'self'`
  - `script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com https://www.googletagmanager.com https://connect.facebook.net` plus `scriptOrigins`, plus `'unsafe-eval'` in dev only
  - `style-src 'self' 'unsafe-inline'`
  - `img-src 'self' data: blob: https://www.google-analytics.com https://www.googletagmanager.com https://www.facebook.com` plus `cmsOrigin`
  - `font-src 'self'`
  - `connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com https://www.facebook.com https://challenges.cloudflare.com` plus `scriptOrigins`
  - `frame-src https://challenges.cloudflare.com https://www.googletagmanager.com`
  - `frame-ancestors 'none'`
  - `base-uri 'self'`
  - `form-action 'self'`
  - `object-src 'none'`
  - `upgrade-insecure-requests` in production only
- `scriptOrigins(html: string | null): string[]`: the unique `https:` origins of the `<script src>` attributes. Non-https and relative URLs are dropped.

- [ ] **Step 1: Failing tests.**
  - The exact header list for production and for dev.
  - The CSP contains each directive above.
  - `scriptOrigins('<script src="https://a.example/x.js"></script><script src="http://b.example/y.js"></script><script src="/z.js"></script>')` equals `["https://a.example"]`.
  - The proxy test (`lib/proxy/proxy.test.ts`) checks that the maintenance 503, a redirect and a pass-through each carry `Content-Security-Policy`.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run the units, then the whole existing e2e suite (`pnpm --filter @gigastack/web test:e2e`). Expected: all 849 still pass. The CSP must not block Turnstile, fonts, images or the theme script. Fix the policy, not the tests.
- [ ] **Step 5:** Commit `feat(W5): security headers on every path and a per-request CSP from settings (NFR-07)`.

### Task 9: Custom head and body scripts, gated by consent where marked

**Files:** Create `lib/custom-scripts.ts` and `lib/custom-scripts.test.ts`. Modify `app/layout.tsx` (one inline installer in `<head>` and one at the end of `<body>`), and reuse `CONSENT_COOKIE`, `CONSENT_EVENT`, `parseConsent` and the gate rule from `lib/consent.ts`.

**Interfaces — Produces:**
- `scriptsInstaller(html: string | null, place: "head" | "body", gate: { consentGate: boolean; noticeEnabled: boolean }): string | null`. It returns the inline JS source, or null when `html` is empty. The JS:
  1. Parses `html` with `document.createRange().createContextualFragment()`, so the scripts execute.
  2. Inserts unmarked nodes immediately, at the installer's position.
  3. Holds `[data-consent]` script nodes until the category is granted. Granted means: in the current `gs_consent` cookie, on `CONSENT_EVENT`, or immediately when the gate is off. Each node is inserted once.
  4. Treats an unknown `data-consent` value as `marketing`.
  5. Catches any parse error and inserts nothing.
- `html` is embedded with `JSON.stringify(...).replace(/</g, "\\u003c")`.

- [ ] **Step 1: Failing tests** (jsdom; evaluate the installer source):
  - An unmarked script runs at load.
  - `data-consent="analytics"` does not run until `gs_consent=analytics:1|marketing:0` is set and `CONSENT_EVENT` fires, then runs once (fire the event twice to check).
  - **Review Focus 5:** `data-consent="unknown"` waits for marketing. With the gate off, marked scripts run at once. Unbalanced HTML `"<script>"` throws nothing.
  - `null` html gives a null installer.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run. Expected: PASS. Then run the e2e shell project. Expected: still passes (both fixtures are null).
- [ ] **Step 5:** Commit `feat(W5): custom head and body scripts from settings, held for consent where data-consent marks them (FR-W08, FR-W12)`.

### Task 10: Production e2e: revalidate, preview, headers, SEO head (gate)

**Files:** Create `playwright.prod.config.ts`. Its webServers are Prism, the stub, and `next start` on a build made with `CMS_API_URL` pointing at the stub, `SITE_ENV=production`, `REVALIDATE_SECRET=e2e-secret` and `SITE_URL=http://localhost:<port>`. Create `e2e/prod/revalidate.spec.ts`, `preview.spec.ts`, `headers.spec.ts` and `seo.spec.ts`. Modify `e2e/support/cms-stub.ts`: add `POST /__override { op: "getPage", key: "about", path: "hero.headline", value }`, which changes the fixture answer for that read until `DELETE /__override`. Add `test:e2e:prod` to `package.json`, and append it to `test:e2e`.

- [ ] **Step 1: Write the specs.**
  - **revalidate:**
    - Load `/about` and read the h1.
    - Override the headline, then reload: the h1 is unchanged (cached).
    - POST `/api/revalidate` with a wrong secret → 401. Reload: still unchanged.
    - POST `{ tags: ["page:about"] }` with the secret → 200. Reload: the new headline shows.
    - Repeat with `{ tags: ["all"] }` for a settings field shown in the footer.
  - **preview:**
    - Open `/api/draft?type=insight&id=<ULID>&expires=<now+600>&signature=e2e-valid` → land on `/insights/enquiry-form-fixes` showing "DRAFT …".
    - In the same browser, `/insights/mobile-performance` shows published content.
    - A new browser context sees the published page.
    - A `signature=bad` link → 401, and the next visit to the article shows published content.
    - `/api/draft/disable` → published again.
  - **headers:** `/`, `/contact`, `/api/revalidate` (GET → 405) and `/sitemap.xml` carry the Task 8 headers. Pages also carry the CSP. Opening `/contact` logs no CSP violations (`page.on("console")`).
  - **seo:** for every indexable path in `getSitemap/default.json`, the head has:
    - one `link[rel=canonical]`;
    - `og:title`, `og:url` and `og:image`, where the image fetch returns 200 `image/png` or the CMS image;
    - `twitter:card`;
    - at least one parseable `application/ld+json` with the business `@id`;
    - no `noindex`.

    `/contact/thank-you` has `noindex`. `/sitemap.xml` lists 46 URLs, and `/robots.txt` has the Sitemap line.
- [ ] **Step 2:** Run `pnpm --filter @gigastack/web test:e2e:prod`. Expected: all pass. Fix the code, not the specs.
- [ ] **Step 3:** Commit `test(W5): production e2e for revalidate, draft preview, security headers and SEO head on every route (FR-W12, FR-W13, NFR-07, NFR-09)`.

### Task 11: Lighthouse budgets, bundle analysis, client JS trim (gate)

**Files:** Create `apps/web/lighthouserc.cjs` and `apps/web/scripts/lighthouse.ts`. Modify `apps/web/package.json` (scripts `lighthouse` and `analyze: next build --analyze`), the root `.github/workflows/ci.yml` (new `web` job), the client components chosen by the analysis, and `apps/web/CLAUDE.md`.

**`lighthouserc.cjs` settings:**
- `collect`:
  - urls: the 4 pages from Decision 9 on `http://localhost:3100`;
  - `numberOfRuns: 3`;
  - `settings: { preset: undefined }`, so the default mobile emulation and throttling apply;
  - `chromePath` from `CHROME_PATH`, or Playwright's Chromium.
- `assert.assertions`:
  - `categories:performance` ≥ 0.9
  - `categories:accessibility` = 1
  - `categories:seo` = 1
  - `largest-contentful-paint` maxNumericValue 2500
  - `cumulative-layout-shift` maxNumericValue 0.05

  All are `error`, aggregated by `median-run`.
- `upload: { target: "filesystem", outputDir: ".lighthouseci" }`.

**`scripts/lighthouse.ts`:**
1. Start Prism, then build with the mock and `SITE_ENV=production` (`SITE_URL=http://localhost:3100`).
2. Run `next start -p 3100`, then `lhci collect` and `lhci assert`.
3. Print a Markdown table: one row per page with Performance, Accessibility, SEO, LCP, CLS and pass/fail, from `.lighthouseci/manifest.json`.
4. Stop the servers, and exit non-zero on any failed assertion.

- [ ] **Step 1: Baseline.**
  - Run `pnpm --filter @gigastack/web analyze` and record the first-load JS of the 4 pages.
  - Run `pnpm --filter @gigastack/web lighthouse` and save the table.
  - Expected: the table prints. It may fail the budgets at this point.
- [ ] **Step 2: Trim client JS** using the analysis. Candidates, in order:
  1. Load `@next/third-parties` and the pixel with `next/dynamic`, only once a tag is allowed.
  2. Import Radix primitives per component, not from the `radix-ui` root.
  3. Keep `react-hook-form` and Turnstile on `/contact` only.
  4. Import lucide icons in client components individually.

  Keep each change only if the analyzer shows it shrank something. Do not change any visual output. The W1–W4 visual suite must still pass.
- [ ] **Step 3: Run** `pnpm --filter @gigastack/web lighthouse`. Expected: all four rows pass. If one fails, fix the cause (image sizes, `priority` on the LCP image, font `display`, layout shift) and re-run. Do not change the budgets.
- [ ] **Step 4: CI.** Add a `web` job (ubuntu, Node and pnpm as in the existing jobs) that runs:
  1. `pnpm install --frozen-lockfile`
  2. `pnpm api-client:gen`
  3. `pnpm --filter @gigastack/web lint`, then `typecheck`, then `test`
  4. `pnpm --filter @gigastack/web lighthouse`

  Then upload `.lighthouseci` as an artifact, and write the table to `$GITHUB_STEP_SUMMARY`. Check it with `pnpm dlx @action-validator/cli .github/workflows/ci.yml` if available; otherwise review it.
- [ ] **Step 5: Docs.** In `apps/web/CLAUDE.md`:
  - Document `SITE_URL`, `SITE_ENV` and `REVALIDATE_SECRET`.
  - Draft mode scoping.
  - The `data-consent` script marking.
  - The rule that `cookies()` and `headers()` are allowed only behind `draftMode().isEnabled`.
- [ ] **Step 6: Full gate.**
  1. `pnpm lint && pnpm typecheck && pnpm test && pnpm --filter @gigastack/web test:e2e`
  2. `pnpm --filter @gigastack/web build && pnpm --filter @gigastack/web check:prerender`, with the mock env as in W4.
  3. `pnpm --filter @gigastack/web lighthouse`

  Expected: everything green, and "All 47 pages are prerendered."
- [ ] **Step 7:** Commit `perf(W5): Lighthouse CI budgets on 4 pages, bundle analysis and client JS trim (NFR-01, NFR-09)`.
- [ ] **Step 8: Stop at the gate.** Summarise for the user:
  - the Lighthouse table;
  - first-load JS before and after;
  - the test tallies per project, including `prod`;
  - the OG card PNGs for sign-off (Decision 5);
  - any open contract gaps (T6 titles).
