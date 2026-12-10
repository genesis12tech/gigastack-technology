# W4 Case Studies, Insights and Contact Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build `/case-studies`, `/case-studies/[slug]`, `/insights`, `/insights/[slug]`, `/contact` and `/contact/thank-you` from the API. The enquiry form validates on the client, checks Turnstile and posts to the CMS through a Server Action.

**Architecture:** Every page is a statically prerendered Server Component that reads through `lib/api`. Only these are client components: the insights topic filter (`?topic=`, as the reference does it), the enquiry form's behaviour, and the thank-you personalisation. The Server Action verifies Turnstile on the web server, drops honeypot hits and posts to `POST /enquiries` with the enquiries token. It then maps the CMS answer to a small result union that the form turns into the reference's alerts. The thank-you copy goes into the contract first (`ContactPage.thankYou`).

**Tech Stack:** Next.js 16.5 App Router (Server Actions, `use cache`), React 19, react-hook-form, the generated `zEnquiryRequest` from `@gigastack/api-client`, `@marsidev/react-turnstile`, Vitest + Testing Library, Playwright + axe.

**Spec:** `docs/prd.md`, prompt "W4 — Case studies, insights, contact" and FR-W05, FR-W06, FR-W07. Also `reference/website/gigastack-technology-{case-studies,case-study-*,insights,insight-*,contact,thank-you}.html`, and `docs/contract-gaps.md` decisions 6 and 7.

## Decisions (made before writing; confirm at "go")

1. **Thank-you copy is contract content** (user decision, closes gap 6). A new `ContactPage.thankYou` holds it, and the page reads `GET /pages/contact`. The contract changes first, in Task 1.
2. **Case studies get no filter UI** (user decision): the reference wins. Only `/insights` gets URL-held filters (`?topic=`). `CaseStudyList.filters` stays unused until a design exists.
3. **Turnstile is verified by the web server, not the CMS** (this closes gap 7). The PRD's Server Action step says "verify Turnstile", so the token never reaches the CMS and `EnquiryRequest` gets no token field. Keys: `NEXT_PUBLIC_TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY`. `TURNSTILE_VERIFY_URL` defaults to `https://challenges.cloudflare.com/turnstile/v0/siteverify`, and e2e points it at a stub. In local dev, use Cloudflare's always-pass test keys: site `1x00000000000000000000AA`, secret `1x0000000000000000000000000000000AA`.
4. **Validation and alert copy comes verbatim from the reference form script** (`gigastack-technology-contact.html`, inline script). It is template chrome, like W3's "On this page". `Settings.components.messages` is not used by this form: its own description says "used unless a form has its own text", and this form has its own.
5. **One enquiry form, two places.** `EnquiryForm` already renders on the 27 sub-service enquiry sections (W3). W4 gives it behaviour, so those pages submit too, with `sourcePage` set to the page's path.
6. **Thank-you personalisation is a client component** (`ThankYouDetails`). It reads `sessionStorage["gigastack-technology-enquiry"]` and `?ref=` as the reference does. Add it to the `"use client"` list in `apps/web/CLAUDE.md`.
7. **Branch** `phase/W4-case-studies-insights-contact`, cut from `phase/W3-core-service-pages` (W3 is not merged yet).

## Global Constraints

- `reference/website` is the approved design. Port markup, classes, aria and copy faithfully, and ask before deviating. `reference/` is read-only.
- The contract comes first: spec and fixtures, then `pnpm api-client:gen`, then the apps, all in one PR (`docs/api-change-process.md`).
- Data only through `lib/api` (server-only). The browser never calls the CMS, and both tokens stay on the server (NFR-06).
- Every response is parsed with the generated Zod. apps/web does not depend on `zod` directly, so do not import `zod`.
- No new dependency. `react-hook-form`, `@hookform/resolvers` and `@marsidev/react-turnstile` are already installed.
- No hard-coded colours, sizes, radii or shadows (`test/no-hardcoded-colours.test.ts`).
- `"use client"` only for: the filters, the form, and the thank-you details.
- Every page is statically generated (NFR-02). Do not read `searchParams` in a page; URL state is read on the client.
- Cache tags: `case-studies`, `case-study:{slug}`, `insights`, `insight:{slug}`, `page:contact` (already in `lib/api/tags.ts`).
- Visual gate: `<main>` within 1% (`maxDiffPixelRatio: 0.01`) of the reference at 1440, 768 and 390, light and dark, axe clean, all internal links 200.
- Commits are conventional and cite FR-W05, FR-W06, FR-W07, FR-W01, FR-W12 or FR-A01 as relevant. End each with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

## Review Focus

1. **Double submit and retry.** A second click while sending, or "Try again" after a 500 or a network failure, must not create a second lead. Task 7 tests that clicking twice calls the action once and that a retry reuses the same `idempotencyKey`.
2. **Blank optional fields.** A phone left at `+91`, or an empty company, city or budget, must reach the CMS as `null` and never fail validation. Task 5 tests `normaliseEnquiry`.
3. **Turnstile verification failures.** A missing token, `success: false`, a verify endpoint that is down or returns non-JSON, or an unset `TURNSTILE_SECRET_KEY` must all give "verification-failed" without calling the CMS, and never a crash. Tested in Task 6.
4. **Garbage `?ref=` on thank-you.** Only a value matching `^LD-\d{4,}$` is shown. `?ref=<script>` or `?ref=hello` shows no reference line. Tested in Task 8.
5. **Garbage `?topic=` on insights.** An unknown topic falls back to "All", as the reference's `LABEL[m[1]]` check does. Tested in Task 4.

## File Structure

| Path | Responsibility |
| --- | --- |
| `packages/contracts/openapi/components/schemas/ContactThankYou.yaml` (new), `ContactPage.yaml` | Thank-you copy in the contract |
| `scripts/lib/extract/pages.ts`, `pages.test.ts`, `scripts/contract-gaps.ts` | Extract it from the reference; close gaps 6 and 7 |
| `components/blocks/block-renderer.tsx` | `BlockRenderer` for `ContentBlock[]` and `tocFromBlocks` |
| `components/sections/case-studies.tsx` | Case-studies hub and case-study article |
| `components/sections/insights.tsx`, `components/sections/insight-filter.tsx` (client), `lib/insight-filter.ts` | Insights hub, filter and article |
| `lib/enquiry/messages.ts`, `lib/enquiry/validate.ts` | Reference copy and client-safe validation |
| `lib/enquiry/turnstile.ts`, `lib/api/enquiries.ts`, `lib/api/client.ts` | Server-only verification and CMS post |
| `app/(site)/contact/actions.ts` | `sendEnquiry` Server Action |
| `components/sections/enquiry.tsx`, `components/sections/enquiry-form-client.tsx` (client) | The form's markup and its behaviour |
| `components/sections/contact.tsx`, `components/sections/thank-you-details.tsx` (client) | Contact and thank-you pages |
| `app/(site)/{case-studies,insights}/{page,[slug]/page}.tsx`, `app/(site)/contact/{page,thank-you/page}.tsx` | Routes |
| `e2e/support/cms-stub.ts`, `e2e/contact/*`, `e2e/empty/*`, `playwright.empty.config.ts`, `e2e/pages/*`, `scripts/check-prerender.ts` | Gate harness |

---

### Task 1: Contract: `ContactPage.thankYou`

**Files:**
- Create: `packages/contracts/openapi/components/schemas/ContactThankYou.yaml`
- Modify: `packages/contracts/openapi/components/schemas/ContactPage.yaml`, `scripts/lib/extract/pages.ts` (`contact()`), `scripts/lib/extract/pages.test.ts`, `scripts/contract-gaps.ts` (drop decision entries 6 and 7)
- Regenerate: `packages/contracts/fixtures/getPage/contact.json`, `packages/api-client/src/generated/*`, `docs/contract-gaps.md`

**Interfaces:**
- Produces: the type `ContactPage["thankYou"]`:
  `{ heading: string; thanks: string; thanksNamed: string; referenceTemplate: string; nextSteps: { heading: string; steps: { title: string; text: string | null }[] }; button: NavLink; link: NavLink; seo: Seo }`
  `thanksNamed` holds `{name}`, and `referenceTemplate` holds `{reference}`.

- [ ] **Step 1: Branch.** `git switch -c phase/W4-case-studies-insights-contact`

- [ ] **Step 2: Write the failing extractor test** in `scripts/lib/extract/pages.test.ts`:

```ts
test('contact carries the thank-you page copy, noindex', () => {
  const ty = contact.thankYou;
  assert.equal(ty.heading, 'Your enquiry was received');
  assert.equal(ty.thanks, 'Thanks. Your project details are saved with us.');
  assert.equal(ty.thanksNamed, 'Thanks, {name}. Your project details are saved with us.');
  assert.equal(ty.referenceTemplate, 'Reference: {reference}');
  assert.equal(ty.nextSteps.heading, 'What happens next');
  assert.deepEqual(ty.nextSteps.steps, [
    { title: 'A senior team member reads your enquiry', text: null },
    { title: 'We reply by email with next steps', text: 'Usually a few questions or a time for a short call.' },
    { title: 'We agree scope before any work starts', text: null },
  ]);
  assert.deepEqual(ty.button, { label: 'Explore our services', href: '/services' });
  assert.deepEqual(ty.link, { label: 'See case studies', href: '/case-studies' });
  assert.equal(ty.seo.metaTitle, 'Enquiry received');
  assert.equal(ty.seo.noindex, true);
  assert.deepEqual(validateFixture(spec, 'getPage/contact.json', contact).errors, []);
});
```

- [ ] **Step 3: Run it.** `pnpm test:scripts`. Expected: FAIL, because `thankYou` is undefined.

- [ ] **Step 4: Add the schema.** Create `ContactThankYou.yaml` (`additionalProperties: false`, all fields required, `x-cms: none`, `nextSteps.steps[].text` nullable, `button` and `link` as `NavLink`, `seo` as `Seo`). Add `thankYou` to `ContactPage.yaml` `required` and `properties`. In `contact()`, load `gigastack-technology-thank-you.html` and read: `main h1`, `#ty-thanks`, the `.steps li` items, `.ty-links .btn` and `.ty-links .link` (map their hrefs with `routeFor`), and `seoFromHead`. `thanksNamed` and `referenceTemplate` are built from the page's inline script: assert that the script contains `"Thanks, "+d.name+". Your project details are saved with us."` and `"Reference: "+d.ref`, and throw if not, so a reference edit cannot drift silently.

- [ ] **Step 5: Regenerate and verify.** Run `pnpm contracts:extract && pnpm contracts:validate && pnpm contracts:lint && pnpm api-client:gen && pnpm test:scripts`, then remove decisions 6 and 7 from `scripts/contract-gaps.ts` and run `pnpm contracts:gaps`. Expected: all green. The gap table shows "Decisions needed from the product owner | 5", and the "thank-you (no fixture)" block is gone.

- [ ] **Step 6: Commit.**

```bash
git add packages/contracts packages/api-client/src/generated scripts docs/contract-gaps.md
git commit -m "feat(W4): ContactPage.thankYou in the contract; Turnstile verified by the website (FR-A01, FR-W07)"
```

---

### Task 2: `BlockRenderer`

**Files:**
- Create: `apps/web/components/blocks/block-renderer.tsx`
- Test: `apps/web/components/blocks/block-renderer.test.tsx`

**Interfaces:**
- Consumes: `ContentBlock` from `@gigastack/api-client`; `TocItem` from `components/sections/page-toc.tsx`; `CmsImage` from `components/sections/primitives.tsx`; `Stat` from `components/ui`.
- Produces: `BlockRenderer({ blocks }: { blocks: ContentBlock[] }): JSX.Element`, `headingId(index: number): string` (returns `art-${index}`, where `index` counts heading blocks from 1), and `tocFromBlocks(blocks: ContentBlock[]): TocItem[]` (level-2 headings only).

Markup per block follows the insight article body in `gigastack-technology-insight-enquiry-form-fixes.html`:
- `heading` level 2 → `<h2 id>`, level 3 → `<h3>`
- `paragraph` → `<p>`
- `quote` → `blockquote.pull-quote` with the quote icon and an optional `<cite>`

The reference has no body image or stat block. Use the case-study gallery figure (`CmsImage` + `figcaption`) for `image`, and `Stat` for `stat`.

- [ ] **Step 1: Write the failing tests.** Render the `getInsight/enquiry-form-fixes.json` blocks and check:
  - the `h2` texts equal the fixture's level-2 heading texts in order, with ids `art-1` … `art-5`;
  - `tocFromBlocks` returns `[{ id: "art-1", label: "1. Ask only what you need" }, …]` (5 items);
  - a `{ type: "quote", text: "Q", attribution: null }` block renders no `cite`;
  - an `image` block renders the media's `alt`;
  - a `stat` block renders its value and label;
  - an empty `blocks` array renders nothing (case studies today).

- [ ] **Step 2: Run it.** `pnpm --filter @gigastack/web test -- block-renderer`. Expected: FAIL (module not found).

- [ ] **Step 3: Implement** with a `switch` on `block.type` and a `never` check in the default case, so a new block type fails typecheck.

- [ ] **Step 4: Run it.** Same command. Expected: PASS.

- [ ] **Step 5: Commit.** `feat(W4): BlockRenderer for ContentBlock[] (FR-W06)`

---

### Task 3: Case-study list and detail

**Files:**
- Create: `apps/web/components/sections/case-studies.tsx`, `apps/web/app/(site)/case-studies/page.tsx`, `apps/web/app/(site)/case-studies/[slug]/page.tsx`
- Test: `apps/web/app/(site)/routes.w4.test.ts` (same mocking pattern as `routes.test.ts`), `apps/web/components/sections/sections.test.tsx`

**Interfaces:**
- Consumes: `listCaseStudies()` and `getCaseStudy(slug)` (null when missing) from `lib/api`; `CaseRow` from `cards.tsx` (`CaseStudySummary` satisfies `CaseStudyCard`); `PageIntro`/`HOME_CRUMB` from `legal.tsx`; `BlockRenderer`; `ctaBand`; `pageMetadata`.
- Produces: `CaseStudiesHubPage({ list }: { list: CaseStudyList })` and `CaseStudyArticle({ study }: { study: CaseStudy })`.

The hub (`gigastack-technology-case-studies.html`) has a breadcrumb, an intro, then `#case-list` with one `CaseRow` per item (`flipped` on odd rows, as the reference alternates) and each row's `sampleLabel` tag. With no items, it shows `#case-empty` with `hub.empty` (heading, text, buttons) instead of the list.

The detail page (`gigastack-technology-case-study-*.html`) shows:
- the breadcrumb, then `industry` as the eyebrow, the title, and the "Sample case study" tag when `sample` is true;
- a meta row: Industry, Services (`services[].name` joined with `" + "`), and Timeline (omitted when null);
- the featured image, context, challenge and solution;
- the results as `Stats`, the gallery, then `BlockRenderer`;
- "Services used" chips linking to each service's `href`, and the `next` card (omitted when null);
- the CTA band through `ctaBand(...)`.

- [ ] **Step 1: Write the failing route tests.**
  - `generateStaticParams()` equals the three fixture slugs.
  - An unknown slug rejects with `NOT_FOUND`, and its metadata is `{}`.
  - Metadata equals `pageMetadata(fixture.seo, settings)` for detail and `pageMetadata(list.hub.seo, settings)` for the hub.

- [ ] **Step 2: Write the failing component tests.**
  - `CaseStudiesHubPage` with the fixture shows 3 rows, each with "Sample case study".
  - With `items: []` it shows `hub.empty.heading` ("Case studies are on their way") and both empty buttons, and no `#case-list`.
  - `CaseStudyArticle` for `accounting-firm` shows the Services meta joined with `" + "` and the next card's title.
  - With `sample: false, sampleLabel: null` it shows no sample tag.
  - With `next: null` it shows no next card.

- [ ] **Step 3: Run them.** `pnpm --filter @gigastack/web test -- routes.w4 sections`. Expected: FAIL.

- [ ] **Step 4: Implement** the components and both routes, using `generateStaticParams` and `generateMetadata` as in `services/[pillar]/[service]/page.tsx`.

- [ ] **Step 5: Run.** The tests pass, and `pnpm --filter @gigastack/web typecheck` passes.

- [ ] **Step 6: Commit.** `feat(W4): case-study list with empty state and case-study pages (FR-W01, FR-W05, FR-W06)`

---

### Task 4: Insights list with topic filter, and article

**Files:**
- Create: `apps/web/lib/insight-filter.ts`, `apps/web/components/sections/insight-filter.tsx` (`"use client"`), `apps/web/components/sections/insights.tsx`, `apps/web/app/(site)/insights/page.tsx`, `apps/web/app/(site)/insights/[slug]/page.tsx`
- Test: `apps/web/lib/insight-filter.test.ts`, `routes.w4.test.ts`, `sections.test.tsx`

**Interfaces:**
- Produces:
  - `type TopicChoice = InsightTopic | "all"`
  - `topicFromParam(param: string | null, topics: InsightTopic[]): TopicChoice`
  - `filterStatus(count: number, choice: TopicChoice): string`: `"{n} article{s} in {label}"`, where label is `"all topics"` for `all` and otherwise the topic's `x-enum-labels` label (`Web design`, `Development`, `Marketing`)
  - `INSIGHT_FILTER_COPY = { none: "No articles on this topic yet.", showAll: "Show all insights" }`
  - `InsightFilter({ items, topics, filterLabel, allTopicsLabel }: { items: InsightSummary[]; topics: InsightTopic[]; filterLabel: string; allTopicsLabel: string })`
  - `InsightsHubPage({ list }: { list: InsightList })`
  - `InsightArticle({ insight }: { insight: Insight })`

Filter behaviour follows the reference script:
- The chips are links (`?topic=x`, or the bare path for All), and `preventDefault` stops navigation.
- The selected chip gets `aria-current="true"` and `is-selected` styling.
- Cards outside the topic get `hidden`.
- `#filter-status` (`role="status"`, sr-only) shows `filterStatus(...)`.
- A topic with no cards shows the `none` line with a "Show all insights" link, which selects All and focuses the first chip.
- The URL is updated with `window.history.replaceState`.

Read the topic with `useSearchParams()`. The page wraps `InsightFilter` in `<Suspense>`, and the fallback is the same list with All selected, so the prerendered HTML shows every card. With no items, the page shows `#insight-empty` (`hub.empty`) and no chips section.

The article shows:
- the breadcrumb, then the topic label as the eyebrow, the title, and the meta line `shortDate(publishedOn) · {n} min read · {author}` (the author part is omitted when null);
- the featured image;
- `PageToc` and `PageTocMobile` from `tocFromBlocks`, beside `BlockRenderer`;
- the related-service card (omitted when null) and the CTA band.

- [ ] **Step 1: Write the failing unit tests.**
  - `topicFromParam("marketing", topics) === "marketing"`
  - `topicFromParam(null, topics) === "all"`
  - `topicFromParam("nope", topics) === "all"`
  - `topicFromParam("development", ["web-design"]) === "all"` (a topic with no published articles)
  - `filterStatus(1, "marketing") === "1 article in Marketing"`
  - `filterStatus(3, "all") === "3 articles in all topics"`

- [ ] **Step 2: Write the failing component and route tests.**
  - With `useSearchParams` mocked to `topic=marketing`, the cards that are not marketing are hidden, the Marketing chip has `aria-current`, and the status text is right.
  - Clicking "All" shows 3 cards and calls `history.replaceState` with the bare pathname.
  - An empty `items` renders `hub.empty.heading` ("No articles yet") and no chip group.
  - The insight routes are tested as in Task 3.
  - `InsightArticle` for `enquiry-form-fixes` renders 5 TOC links.
  - With `relatedService: null` there is no related card.

- [ ] **Step 3: Run them.** Expected: FAIL.

- [ ] **Step 4: Implement.**

- [ ] **Step 5: Run.** The tests pass and typecheck passes.

- [ ] **Step 6: Commit.** `feat(W4): insights list with URL-held topic filter and empty state, insight pages (FR-W01, FR-W05, FR-W06)`

---

### Task 5: Enquiry copy and validation (client-safe)

**Files:**
- Create: `apps/web/lib/enquiry/messages.ts`, `apps/web/lib/enquiry/validate.ts`
- Test: `apps/web/lib/enquiry/validate.test.ts`

**Interfaces:**
- Consumes: `zEnquiryRequest` and the type `EnquiryRequest` from `@gigastack/api-client`.
- Produces:
  - `type EnquiryFieldName = "name" | "email" | "company" | "phone" | "city" | "budget" | "service" | "message"`
  - `type EnquiryFormValues = Record<EnquiryFieldName, string>`
  - `type FieldMessage = { message: string; phrase: string }`
  - `type FieldErrors = Partial<Record<EnquiryFieldName, FieldMessage>>`
  - `normaliseEnquiry(values: EnquiryFormValues, sourcePage: string): EnquiryRequest`, which trims every value, collapses whitespace in phone, turns `+91` into `null`, turns a blank optional field into `null` and leaves `website` out
  - `validateEnquiry(values: EnquiryFormValues): FieldErrors`
  - `enquiryResolver: Resolver<EnquiryFormValues>` (react-hook-form), which puts `validateEnquiry` errors on `errors[field].message`
  - `summaryLead(count: number): string`
  - `ENQUIRY_COPY`

A field is invalid when `zEnquiryRequest.safeParse(normaliseEnquiry(values, "/"))` has an issue on its path, or, for email only, when the value fails the reference's `/^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i`. Each invalid field takes the reference message. These are exact, `[message, phrase]`:

```ts
name:    ["Enter your full name", "enter your full name"]
email:   empty → ["Enter your email address", "enter your email address"]; else ["Use a valid email, e.g. name@company.com", "use a valid email"]
phone:   ["Use digits only, with the country code, e.g. +91 98300 00000", "check the number"]
city:    ["Keep the city name under 60 characters", "shorten the city name"]
service: ["Choose a service, or “Not sure yet”", "choose a service"]
message: ["Tell us a little about your project", "tell us a little about your project"]
```

`summaryLead(n)` returns `"Check {n} highlighted field{s} before sending."`.

`ENQUIRY_COPY` holds these strings verbatim:
- `serverLead: "Some information needs another check."`
- `serverPhrase: "check this field"`
- `verificationFailed: ["The verification check did not pass. Please try again.", "A fresh check has been loaded below."]`
- `rateLimited: "Too many attempts. Please wait and try again."`
- `tryAgainLater: "Try again later"`
- `failed: ["Your enquiry could not be saved. Please try again.", "Your details are still here."]`
- `tryAgain: "Try again"`
- `network: ["We could not confirm the submission. Check your connection.", "If you try again, we won’t create a duplicate."]`
- `tryAgainSafely: "Try again safely"`
- `sending: "Sending enquiry…"`
- `separator: " — "`
- `storageKey: "gigastack-technology-enquiry"`

- [ ] **Step 1: Write the failing tests.** Start from `blank` (every field `""`) and `valid`, which is the values of `fixtures/createEnquiry/request.json`.
  - `validateEnquiry(blank)` returns exactly the keys `name, email, service, message`, with the messages above.
  - `email: "a@b"` gives the "Use a valid email…" message.
  - `phone: "+91"` gives no error, and `normaliseEnquiry` turns it into `phone: null`.
  - `phone: "12ab"` gives the phone message.
  - A city of 61 characters gives the city message.
  - `message: "too short"` (9 characters) gives the message error.
  - `normaliseEnquiry({...valid, company: "  ", budget: ""}, "/contact")` gives `company: null`, `budget: null` and `sourcePage: "/contact"`.
  - `summaryLead(1)` returns `"Check 1 highlighted field before sending."`, and `summaryLead(4)` returns `"Check 4 highlighted fields before sending."`.

- [ ] **Step 2: Run.** `pnpm --filter @gigastack/web test -- enquiry/validate`. Expected: FAIL.

- [ ] **Step 3: Implement.** Do not import `server-only` here; the client form imports these modules.

- [ ] **Step 4: Run.** Expected: PASS.

- [ ] **Step 5: Commit.** `feat(W4): enquiry validation from the generated EnquiryRequest schema with the reference messages (FR-W07)`

---

### Task 6: Server side: Turnstile, CMS post, `sendEnquiry`

**Files:**
- Create: `apps/web/lib/enquiry/turnstile.ts`, `apps/web/lib/api/enquiries.ts`, `apps/web/app/(site)/contact/actions.ts`
- Modify: `apps/web/lib/api/client.ts` (add `cmsEnquiryClient()`)
- Test: `apps/web/lib/enquiry/turnstile.test.ts`, `apps/web/lib/api/enquiries.test.ts`, `apps/web/app/(site)/contact/actions.test.ts`

**Interfaces:**
- Consumes: `normaliseEnquiry` and `EnquiryFormValues` (Task 5), and the SDK's `createEnquiry`.
- Produces:
  - `cmsEnquiryClient(): ApiClient`, which reads `CMS_API_URL` and `CMS_API_ENQUIRY_TOKEN` and throws if either is unset
  - `verifyTurnstile(token: string | null, remoteIp: string | null): Promise<boolean>`, which POSTs form data `secret`, `response` and `remoteip` to `TURNSTILE_VERIFY_URL`
  - `type PostEnquiryResult = { kind: "created"; reference: string } | { kind: "invalid"; errors: Record<string, string[]> } | { kind: "rate-limited" } | { kind: "failed" }`
  - `postEnquiry(body: EnquiryRequest, idempotencyKey: string): Promise<PostEnquiryResult>`, which sends the `Idempotency-Key` header and parses 201 with `zCreateEnquiryResponse` and 422 with `zProblem`
  - `type EnquirySubmission = { values: EnquiryFormValues; website: string; turnstileToken: string | null; idempotencyKey: string; sourcePage: string }`
  - `type EnquiryActionResult = { status: "invalid"; errors: Record<string, string[]> } | { status: "verification-failed" } | { status: "rate-limited" } | { status: "failed" }`
  - `sendEnquiry(input: EnquirySubmission): Promise<EnquiryActionResult>` (`"use server"`)

`sendEnquiry` order (PRD step 3):
1. `verifyTurnstile(token, first x-forwarded-for entry)`. If false, return `verification-failed`.
2. If `website.trim()` is non-empty, `redirect("/contact/thank-you")` without calling the CMS.
3. `postEnquiry(normaliseEnquiry(values, sourcePage), idempotencyKey)`.
4. If `created`, `redirect("/contact/thank-you?ref=" + encodeURIComponent(reference))`. Otherwise return the matching status.

`postEnquiry` maps 422 to `invalid`, 429 to `rate-limited`, and any other non-2xx, a thrown fetch, or a body that does not parse to `failed`. It never throws.

- [ ] **Step 1: Write the failing tests** (mock `fetch`, the SDK and `next/navigation`'s `redirect`, which throws `NEXT_REDIRECT`). `verifyTurnstile`:
  - returns false for a null token, without fetching;
  - returns false for `{ success: false }`, a 500, non-JSON, a rejected fetch, and an unset `TURNSTILE_SECRET_KEY`;
  - returns true only for `{ success: true }`.

- [ ] **Step 2: Write the failing tests for `postEnquiry` and `sendEnquiry`.**
  - `postEnquiry` maps 201 `{ reference: "LD-0149" }` to `created`, the `422.json` fixture to `invalid` with its `errors`, and the `429.json` fixture to `rate-limited`.
  - It maps a 500, a 401 and a thrown fetch to `failed`, and passes `Idempotency-Key`.
  - `sendEnquiry` returns `verification-failed` and never calls `postEnquiry` when verification fails.
  - It redirects to `/contact/thank-you`, with `postEnquiry` not called, when `website: "x"`.
  - It redirects to `/contact/thank-you?ref=LD-0149` on `created`.
  - It returns `{ status: "failed" }` on `failed`.

- [ ] **Step 3: Run.** `pnpm --filter @gigastack/web test -- turnstile enquiries actions`. Expected: FAIL.

- [ ] **Step 4: Implement.** `turnstile.ts` and `enquiries.ts` import `"server-only"`.

- [ ] **Step 5: Run.** Expected: PASS. Then run `pnpm --filter @gigastack/web lint`, and grep to confirm `CMS_API_ENQUIRY_TOKEN` and `TURNSTILE_SECRET_KEY` appear only in server-only files.

- [ ] **Step 6: Commit.** `feat(W4): sendEnquiry Server Action with Turnstile check, honeypot drop and CMS post (FR-W07, NFR-06)`

---

### Task 7: Enquiry form behaviour

**Files:**
- Create: `apps/web/components/sections/enquiry-form-client.tsx` (`"use client"`)
- Modify: `apps/web/components/sections/enquiry.tsx` (`EnquiryForm` keeps its signature and markup and renders the client component with serialisable props)
- Test: `apps/web/components/sections/enquiry-form.test.tsx`

**Interfaces:**
- Consumes: `ENQUIRY_FIELDS`, `HONEYPOT_FIELD` and `EnquiryField` (`lib/enquiry-form.ts`, server-only, so pass them as props); everything from Task 5; `sendEnquiry` and `EnquiryActionResult` (Task 6); `Field`, `Alert` and `Button` from `components/ui`; `Turnstile` from `@marsidev/react-turnstile`.
- Produces: `EnquiryFormClient({ copy, fields, honeypot, service, sourcePage, siteKey }: { copy: ContactPage["form"]; fields: EnquiryField[]; honeypot: string; service: string; sourcePage: string; siteKey: string })`. `EnquiryForm` passes `siteKey = process.env.NEXT_PUBLIC_TURNSTILE_SITE_KEY ?? ""`.

Behaviour, all from the reference script:
- **Submit.** `useForm({ resolver: enquiryResolver, mode: "onSubmit", reValidateMode: "onChange" })`. Revalidation runs on input, change and blur, only after the first submit.
- **Invalid fields** get `Field error={message}` (`aria-invalid`, `#f-<name>-err`). The form alert `#form-alert` (`tabIndex={-1}`) shows `<strong>summaryLead(n)</strong>` and a list of `<a href="#f-<name>">{label} — {phrase}</a>`. The alert takes focus. A click on a summary link focuses that control and scrolls it to the centre.
- **Spam check.** `#captcha` keeps the reference box and mounts `<Turnstile siteKey>` inside it. The `spamCheckLabel` text stays visible until the widget renders.
- **Sending.** Before calling the action, write `sessionStorage[storageKey] = { name: firstName, service: selectedServiceLabel }`, wrapped in a try block. Lock the form while sending: `aria-busy`, inputs `readOnly` except the honeypot, selects `disabled`, and the button disabled with the spinner and `ENQUIRY_COPY.sending`. The `keepOpenText` status line is shown. A submit while busy is ignored.
- **`idempotencyKey`** is `crypto.randomUUID()` once per mount, and every retry reuses it.
- **Results:**
  - `invalid`: mark the fields whose keys are in `fields` with `[serverMessage, serverPhrase]`, and show the summary with lead `serverLead`. Unknown keys are ignored.
  - `verification-failed`: show the error alert `verificationFailed` and reset the widget.
  - `rate-limited`: show `rateLimited`, and the button shows `tryAgainLater`, disabled for 60 000 ms.
  - `failed`: show `failed` with a secondary small "Try again" button that resubmits.
  - The action rejecting (network): show an info alert, `role="status"`, with `network` and "Try again safely".
  - Every alert takes focus.

- [ ] **Step 1: Write the failing tests** (mock `@/app/(site)/contact/actions` and `@marsidev/react-turnstile`, whose fake calls `onSuccess("tok")`):
  - **Empty submit:** `#form-alert` has focus and contains "Check 4 highlighted fields before sending." and four links. `#f-email` has `aria-invalid="true"`, and the action is not called.
  - **Invalid email** `a@b`: `#f-email-err` reads "Use a valid email, e.g. name@company.com".
  - **Revalidation:** after the failed submit, typing a valid name clears `#f-name-err`.
  - **Double submit:** valid values and two quick clicks give exactly one `sendEnquiry` call, with `turnstileToken: "tok"`, `sourcePage` and a UUID key.
  - **422:** `{ status: "invalid", errors: { email: ["Some information needs another check."], sourcePage: ["x"] } }` shows the lead "Some information needs another check." and one summary link, "Email address — check this field".
  - **500 and retry:** `{ status: "failed" }` shows "Your enquiry could not be saved. Please try again.". Clicking "Try again" calls the action again with the same `idempotencyKey`.
  - **429:** `{ status: "rate-limited" }` leaves the button disabled with "Try again later". After `vi.advanceTimersByTime(60_000)` it reads `copy.submitLabel`.
  - **Network:** a rejected action shows `role="status"` and "We could not confirm the submission. Check your connection.".

- [ ] **Step 2: Run.** `pnpm --filter @gigastack/web test -- enquiry-form`. Expected: FAIL.

- [ ] **Step 3: Implement.**

- [ ] **Step 4: Run.** The tests pass. The existing `sections.test.tsx` (W3 form markup) still passes.

- [ ] **Step 5: Commit.** `feat(W4): enquiry form validation, alerts, locking and retries from the reference (FR-W07)`

---

### Task 8: `/contact` and `/contact/thank-you`

**Files:**
- Create: `apps/web/components/sections/contact.tsx`, `apps/web/components/sections/thank-you-details.tsx` (`"use client"`), `apps/web/app/(site)/contact/page.tsx`, `apps/web/app/(site)/contact/thank-you/page.tsx`
- Modify: `apps/web/CLAUDE.md` (add the thank-you details to the `"use client"` list; add the env names `CMS_API_ENQUIRY_TOKEN`, `NEXT_PUBLIC_TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` and `TURNSTILE_VERIFY_URL`)
- Test: `routes.w4.test.ts`, `apps/web/components/sections/thank-you-details.test.tsx`

**Interfaces:**
- Consumes: `getPage("contact")` (narrow on `key === "contact"`), `EnquiryForm` (`sourcePage="/contact"`, `service=""`), and `ContactPage["thankYou"]` (Task 1).
- Produces:
  - `ContactPageView({ page, settings }: { page: ContactPage; settings: Settings })`, for the reference `.contact-grid`: the intro stack, steps and channels beside the form. Reuse the step and channel markup that `EnquirySection` already has; extract it into shared components in `enquiry.tsx` rather than copying it.
  - `ThankYou({ copy }: { copy: ContactPage["thankYou"] })`
  - `ThankYouDetails({ thanks, thanksNamed, referenceTemplate }: …)`
  - `REFERENCE_PATTERN = /^LD-\d{4,}$/`

The contact page has no CTA band (`showCtaBand` false in the fixture; the W2 rule hides it on /contact). The thank-you metadata comes from `pageMetadata(thankYou.seo, settings)`, which gives `robots: { index: false, follow: true }`.

`ThankYouDetails` behaves like the reference's inline script:
- It reads sessionStorage, and `?ref=` from `window.location.search`.
- With a name, `#ty-thanks` reads `thanksNamed` with the name filled in.
- With a valid ref, `#ty-ref` reads the filled `referenceTemplate`, plus `" · " + service` when there is a service.
- Before mount it renders the static `thanks` line and a hidden `#ty-ref`.

- [ ] **Step 1: Write the failing tests.**
  - `/contact` renders and its metadata equals `pageMetadata(contact.seo, settings)`.
  - The `/contact/thank-you` metadata has `robots.index === false`.
  - `ThankYouDetails` with `?ref=LD-0149` and storage `{ name: "Alex", service: "Web Design" }` shows "Thanks, Alex. Your project details are saved with us." and "Reference: LD-0149 · Web Design".
  - With `?ref=<script>` and no storage, `#ty-ref` stays hidden and the static thanks line shows.
  - With `?ref=hello`, `#ty-ref` stays hidden.

- [ ] **Step 2: Run.** Expected: FAIL.

- [ ] **Step 3: Implement.**

- [ ] **Step 4: Run.** The unit suite passes. `pnpm --filter @gigastack/web typecheck` and `lint` are clean.

- [ ] **Step 5: Commit.** `feat(W4): contact and noindex thank-you pages (FR-W01, FR-W07, FR-W12)`

---

### Task 9: e2e harness and contact flows (gate)

**Files:**
- Create: `apps/web/e2e/support/cms-stub.ts`, `apps/web/e2e/contact/turnstile-fake.ts`, `apps/web/e2e/contact/enquiry.spec.ts`
- Modify: `apps/web/playwright.config.ts` (the dev server points at the stub; new project `contact` matching `contact[\\/].+\.spec\.ts`)

**Interfaces:**
- Produces:
  - `node e2e/support/cms-stub.ts <port> <mockUrl> [--empty]`. It forwards everything to Prism (as `e2e/maintenance/cms-stub.ts` does) except:
    - `POST /enquiries`: the outcome is chosen by `body.company`. `"status-422"` gives 422 `{ type, title: "Some information needs another check.", status: 422, errors: { email: ["Some information needs another check."] } }`. `"status-500"` gives 500. `"status-429"` gives the `429.json` fixture. Anything else gives 201 `{ reference: "LD-0149" }`. Every body is recorded.
    - `GET /__enquiries` returns the recorded bodies.
    - `POST /turnstile/siteverify` returns `{ success: response === "e2e-pass" }`.
    - With `--empty`, `GET /case-studies` and `GET /insights` return their fixture with `items: []` and with `filters` and `topics` emptied.
  - `fakeTurnstile(context: BrowserContext, token = "e2e-pass"): Promise<void>`. It routes `https://challenges.cloudflare.com/turnstile/**` to a script that defines `window.turnstile` (`render`, `reset`, `remove`, `getResponse`, `isExpired`, `execute`) and calls the `onload` callback named in the script URL. `render` calls `options.callback(token)` and renders nothing visible.
- Dev server env: `CMS_API_URL=http://localhost:4012`, `CMS_API_READ_TOKEN=mock`, `CMS_API_ENQUIRY_TOKEN=mock`, `CMS_API_MOCK=1`, `NEXT_PUBLIC_TURNSTILE_SITE_KEY=e2e-site`, `TURNSTILE_SECRET_KEY=e2e`, `TURNSTILE_VERIFY_URL=http://localhost:4012/turnstile/siteverify`. The stub is added to `webServer` before the dev server.

- [ ] **Step 1: Write the failing specs** in `enquiry.spec.ts`. Each fills the valid values from `request.json`, with a unique message marker per test.
  - **Empty submit:** focus is on `#form-alert`, and the alert holds 4 links.
  - **Invalid email:** `#f-email-err` is visible with the reference message.
  - **Success:** the URL becomes `/contact/thank-you?ref=LD-0149`, `#ty-ref` contains "LD-0149", and the recorded body has `sourcePage: "/contact"`.
  - **422** (`company: "status-422"`): the alert has focus and contains "Some information needs another check.", and `#f-email` is `aria-invalid`.
  - **500:** "Your enquiry could not be saved" is shown, and the typed values are still in the fields.
  - **Honeypot:** fill `[name=website]` with `{ force: true }` and submit. The URL becomes `/contact/thank-you` with no `ref`, and `/__enquiries` has no body with this test's marker.
  - **Turnstile failure** (`fakeTurnstile(ctx, "e2e-fail")`): "The verification check did not pass" is shown, and nothing is recorded.
  - **Sub-service form:** submitting the form on `/services/web-design/landing-page-design`, or the first fixture sub-service that has an enquiry section, records `sourcePage` equal to that path.
  - **axe:** the contact page is axe-clean in the empty-submit error state.

- [ ] **Step 2: Run.** `pnpm --filter @gigastack/web exec playwright test --project=contact`. Expected: FAIL before the stub and config changes, PASS after.

- [ ] **Step 3: Implement** the stub, the fake and the config.

- [ ] **Step 4: Run** `--project=contact --project=shell --project=pages`. Expected: all pass. The shell and pages projects still pass through the stub.

- [ ] **Step 5: Commit.** `test(W4): contact e2e for empty, invalid, success, 422, 500, honeypot and Turnstile (FR-W07)`

---

### Task 10: Visual, a11y, links and prerender gate for the W4 pages

**Files:**
- Modify: `apps/web/e2e/pages/targets.ts` (add the W4 targets), `apps/web/e2e/pages/reference.spec.ts` and `visual.spec.ts` (mask `#captcha` on both sides, plus the state shots), `apps/web/scripts/check-prerender.ts` (47 pages), `apps/web/package.json` (`test:e2e` appends `&& playwright test -c playwright.empty.config.ts`)
- Create: `apps/web/e2e/pages/states.ts`, `apps/web/playwright.empty.config.ts` (stub `--empty` on :4013, `next dev` on :3002), `apps/web/e2e/empty/reference.spec.ts`, `apps/web/e2e/empty/visual.spec.ts`

**Interfaces:**
- Produces:
  - `TARGETS` additions: `/case-studies`, the three `/case-studies/{slug}` and three `/insights/{slug}` pages from the fixtures, `/insights`, `/contact`, and `/contact/thank-you` (reference `thank-you`). `a11y.spec.ts` and `links.spec.ts` pick these up unchanged.
  - `STATES: { name: string; route: string; reference: string; act(page: Page, side: "app" | "reference"): Promise<void> }[]`:
    - `contact-empty`: submit with nothing filled
    - `contact-422`: app with `company: "status-422"`, reference with `?simulate=server` and the same company typed
    - `contact-500`: app with `status-500`, reference with `?simulate=storage`
    - `contact-429`: app with `status-429`, reference with `?simulate=rate-limit`
    - `insights-marketing`: `/insights?topic=marketing`
    - empty run only: `case-studies-empty` and `insights-empty`, against the reference's `?empty=1`

  Both sides type identical values and wait for `#form-alert` to be visible before the shot.

- [ ] **Step 1: Add the targets and states** (the baselines are generated by the `reference` project).

- [ ] **Step 2: Run** `pnpm --filter @gigastack/web exec playwright test --project=reference --project=pages`. Expected: before the pages are ported faithfully, there are diff failures on the new targets. Fix markup until every new target and state is within 1% at 1440, 768 and 390, light and dark, axe-clean, with links 200. Report any residual difference that the contract cannot express as a gate flag, the way W3 did. Do not hide it in the baseline without saying so.

- [ ] **Step 3: Run** `pnpm --filter @gigastack/web exec playwright test -c playwright.empty.config.ts`. Expected: both empty states are within 1%.

- [ ] **Step 4: Prerender check.** `CMS_API_URL=http://localhost:4010 CMS_API_READ_TOKEN=mock CMS_API_MOCK=1 pnpm --filter @gigastack/web build && pnpm --filter @gigastack/web check:prerender`. Expected: `All 47 pages are prerendered.` That is the 37 W3 pages plus the 10 W4 pages; the 48th route is the 404.

- [ ] **Step 5: Full gate.** `pnpm lint && pnpm typecheck && pnpm test && pnpm --filter @gigastack/web test:e2e`. Expected: all green.

- [ ] **Step 6: Commit.** `test(W4): visual, axe, link and prerender gate for case studies, insights and contact incl. form and empty states (FR-W01, FR-W05, FR-W07)`

- [ ] **Step 7: Stop at the gate.** Summarise for the user: test output, the Playwright tally per project, any gate flags, and the closed contract gaps 6 and 7.
