# C7 Site Settings Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Port the Site Settings screen (12 tabs, live preview at desktop, tablet and mobile) with a draft, a contrast-gated publish, history, restore, export and import (FR-C15). Add the theme engine twins in PHP and TypeScript (FR-C16).

**Architecture:**
- **One CMS-side `SiteSettingsData`.** It has one nested Data per reference tab and mirrors the reference `draft` shape and its `data-k` keys. It is stored in `site_settings_versions.data`. Each row has a status: one draft, one published, the rest archived.
- **Publish builds the public payloads.** `BuildPublicSettings` turns the draft into the contract's `Settings` and `Navigation` payloads, including the generated theme tokens. They are validated by contract-generated Data and stored on the published row (`public` column) for C8 to serve.
- **Thin Livewire screen.** `SiteSettingsEditor` handles the form state. Alpine plus `resources/js/theme.ts` (culori) draw the live preview and contrast table instantly. `GenerateTheme.php` is the server's authority on publish. Both read one shared fixture, so they cannot drift.

**Tech Stack:** Laravel 13, Livewire 4 (`wire:sort`), Alpine, Pest 4 (feature + browser), `node --test` for theme.ts, culori ^4 (already in apps/cms devDependencies and the PRD dependency table), spatie/laravel-data, spatie/laravel-activitylog, spatie/laravel-permission, the C5 media library.

**Spec:** `docs/prd.md` "C7 — Site settings" (FR-C15, FR-C16; FR-A05 for revalidation). Approved design: `reference/cms/gigastack-technology-site-settings.html`, including the script's `SS_DATA.defaults`, `contrastRows()`, `validate()` and the preview builder.

## Global Constraints
- **Spec, verbatim:** "SiteSettings Data with one nested Data per tab, defaults from packages/tokens and fixtures; stored in SiteSettingsVersion (one draft, one published, rest archived). Reset to default per tab."
- **Spec:** "Theme engine twins: resources/js/theme.ts (culori) and app/Domain/Settings/Actions/GenerateTheme.php produce the same OKLCH shades and WCAG 2.2 ratios from one shared fixture; publish blocks on any fail."
- **Spec:** "Menu builder (<=7 top items, <=12 links per dropdown, mega toggle, wire:sort); footer columns (<=4); legal links only when the page is Published; announcement bar with schedule."
- **Spec:** "Integrations scripts and Advanced CSS require `manage code`; every change logged."
- **Spec:** "Publish with confirm -> revalidate tags settings, navigation, all. History: restore into draft; export/import JSON (no files, no scripts); Clear cache -> revalidate 'all'."
- **Port the reference faithfully.** Labels, hints, limits, error text, classes and states come from the reference. New copy is listed below and goes in the PR.
- **Access:** Administrators only (`Area::Administration`, `SiteSettingsPolicy`). The `integr` and `adv` tabs also need `manage code` (`SiteSettingsPolicy::manageCode`). Every Livewire action authorises on the server, not just in the view.
- **Data rules:** no MySQL-only SQL; it must run on MySQL 8.4 and MariaDB. Query JSON only through the query builder. Only Actions write domain state.
- **Dependencies and contract:** no new PHP dependency; culori is already listed. No contract schema change. The generator only gains the `Settings` and `Navigation` roots, emitted into their own namespace.

## User decisions (2026-12-15)
1. **Shades: keep default offsets.**
   - Each derived shade (hover, subtle, soft, strong, border, and the dark-theme variants) keeps its OKLCH L/C/H offset from the default brand colour.
   - So the default colours reproduce `packages/tokens/tokens.json` exactly (within ±1 per sRGB channel from rounding), and a new brand colour moves the whole family.
2. **Redirects: on publish.** The SEO tab's redirect rows belong to the draft. Publishing replaces the live redirect list with them.
3. **Hero video: upload or link.**
   - The media library takes MP4 up to 8 MB and 20 s. The duration is read from the file's `mvhd` box; there is no new dependency and no conversion.
   - Or the editor pastes a link (https, ending `.mp4`).
4. **One phase, one PR** on `phase/C7-site-settings`, stacked on C6 (#10).

## Rulings in this plan (review them)
- **Defaults:**
  - Colour defaults come from tokens.json: primary, accent and secondary from `--color-primary`, `--color-accent` and `--color-secondary`; page, surface, text and muted from the matching light tokens.
  - Copy defaults come from the getSettings and getNavigation fixtures.
  - The reference's `SS_DATA.defaults` fills only keys that neither source has (for example `brand.density`, `comp.tooltip`, `home.space`).
  - A test checks that every value shared by tokens/fixtures and `SS_DATA.defaults` agrees, so a mismatch fails loudly instead of being chosen silently.
- **Existing rows:**
  - Today's `site_settings_versions` rows hold the getSettings fixture (contract shape). The migration marks the newest row `published` and the rest `archived`.
  - `SiteSettingsData::readStored()` reads either shape. Contract-shaped data is mapped by `LegacySettings::toDraft()` (the inverse of `BuildPublicSettings`).
  - The seeder now writes the defaults in draft shape plus their `public` payload.
- **Contrast:**
  - The rows are the reference's `contrastRows()`, verbatim:
    - body text on the page, 4.5;
    - secondary text on cards, 4.5;
    - button label on Primary (auto white/dark), 4.5;
    - links on cards, 4.5;
    - accent words in large headings, 3;
    - header override menu text, 4.5, when set;
    - footer text, 4.5;
    - announcement text on Primary, 4.5, when the style is `brand`.
  - The ratio is WCAG 2.x relative luminance, unchanged in 2.2. It is computed on the sRGB hex.
  - Ratios are rounded to 2 decimals for display. Pass/fail uses the unrounded value.
- **Draft and history:**
  - **Draft per site, not per user.** One draft row is shared by all Administrators. Saving uses optimistic locking on `updated_at`. A stale save gets "Someone else changed these settings. Reload to see their changes." (new copy) and nothing is written.
  - **Archived = previously published.** Restore copies an archived or the published version's `data` into the draft (creating it if needed), logs "Restored version N into the draft", and never publishes.
  - **Activity:** the "Draft activity" card lists the latest 20 activity-log entries with log name `settings`. Every save logs the changed keys (dot paths) and old/new values. Values under `integr.head`, `integr.body` and `adv.css` are logged as "changed" without their content.
- **Export and import:**
  - Export writes `gigastack-settings-YYYY-MM-DD.json`: `{ "format": "gigastack-settings", "version": 1, "settings": <draft-or-published data> }`. The export has the published data unless the user ticks the reference option to include the draft.
  - The export leaves out every media reference (`brand.logo*`, `brand.favicon`, `brand.touch`, `seo.ogImage`, `home.heroImage/heroVideo/heroPoster`) and `integr.head`/`integr.body`.
  - Import refuses files over 1 MB, invalid JSON, a wrong `format`, or a `version` other than 1. It also refuses any of the excluded keys, so files and scripts can't be smuggled in.
  - Otherwise import validates through `SiteSettingsData` with the same rules as Save draft, keeps the draft's current media and scripts, and replaces the rest of the draft.
  - Import errors list each problem as "{Tab} · {Field}: {message}".
- **Custom CSS check:**
  - "Checked for syntax errors before publishing" means a tokeniser that rejects unbalanced `{}`, `()` and `[]`, unterminated strings and comments, `</style`, `@import` and `expression(`.
  - Any of these blocks publish with "Custom CSS: {problem} on line {n}." (new copy). There is no CSS parser dependency.
- **Uploads:**
  - **SVG** is accepted only for the main/alternate/footer logo and the favicon slots. It is stored as-is, not converted to WebP, after `SvgSanitiser` rejects it if it has:
    - a `<script>`, a `<foreignObject>` or `on*=` attributes;
    - `javascript:` or any external `href`/`xlink:href` (anything but `#…` and `data:image/…`);
    - a DOCTYPE or entities.

    The error is "This SVG contains scripts or external links. Export a plain SVG and try again." (new copy).
  - **ICO:** "ICO created" is a PNG-in-ICO file at 48×48 written by `GenerateFavicon` (GD resize, no dependency). It is stored beside the favicon in the media disk as `favicon.ico`. An SVG favicon has no ICO when GD can't rasterise it, which gives the hint "Upload a PNG to also create favicon.ico." (new copy).
  - **Per-slot limits** are the on-screen ones:
    - logos: PNG or SVG; the reference's "56 px tall" is guidance, not a check;
    - favicon: square PNG/SVG, at least 48×48;
    - bookmark icon: PNG, exactly 180×180;
    - social image: JPG/PNG/WebP, at least 1200×630, up to 5 MB, converted to WebP by the existing pipeline;
    - hero image: JPG/WebP, at least 1600 px wide, up to 5 MB;
    - hero video: MP4, under 8 MB and 20 s.

    Each rejection uses the reference hint as its message.
- **Legal links:**
  - The footer's legal links list the `LegalPage` rows. A row whose page isn't Published shows the reference's "Page not created yet" and is left out of the public Navigation payload.
  - The check runs at publish, so a legal page published later shows on the next settings publish. Legal publish already revalidates `all`.
- **Announcement schedule:**
  - "Show from" and "Hide after" are dates (contract `startsOn`/`endsOn`), read in Asia/Kolkata.
  - Save draft refuses an end before the start with "Hide after must be on or after Show from." (new copy). The website applies the window; the CMS doesn't hide it.
- **Revalidation:**
  - Publish calls `RevalidateFrontend::afterResponse(['settings', 'navigation', 'all'])`.
  - Clear cache calls `RevalidateFrontend::afterResponse(['all'])` and logs "Cache cleared".
  - Both reuse the existing retry job.
- **Sub-service CTA label:** `SubServiceEditor` reads `footer.cta.buttonLabel` from the latest row's data. It now reads the published row's `public.settings`.

## New copy (not in reference/cms)
- Stale save: "Someone else changed these settings. Reload to see their changes."
- Announcement dates: "Hide after must be on or after Show from."
- Custom CSS: "Custom CSS: {problem} on line {n}." The problems:
  - "unclosed {"
  - "unexpected }"
  - "unclosed string"
  - "unclosed comment"
  - "</style> isn’t allowed"
  - "@import isn’t allowed"
  - "expression() isn’t allowed"
- SVG: "This SVG contains scripts or external links. Export a plain SVG and try again."
- ICO hint: "Upload a PNG to also create favicon.ico."
- Video link: "Paste an https link to an .mp4 file."
- Video length: "This video is {n} seconds. Use one under 20 seconds."
- Import errors:
  - "This isn’t a Gigastack settings file."
  - "This file was made by a newer version of the CMS."
  - "Settings files can’t include uploaded files or custom scripts. Remove “{key}” and try again."
  - "{Tab} · {Field}: {message}"
- Activity:
  - "Draft saved by {name} · {n} changes"
  - "Published version {n} by {name}"
  - "Restored version {n} into the draft by {name}"
  - "Imported settings into the draft by {name}"
  - "Tab “{label}” reset to defaults by {name}"
  - "Cache cleared by {name}"

## Review Focus
1. **Code tabs by API.** A user without `manage code` sends a crafted Livewire update to `form.integr.head` or `form.adv.css`, or to a restore, import or reset of those tabs. The server must refuse the write, not just hide the tab. (Task 7 test: "a non-code Administrator can't change scripts or CSS through any action".)
2. **Concurrent drafts.** Two Administrators save at once. There must stay exactly one draft row and no lost update. (Task 1 tests: "a second draft is never created" with a unique status guard, and "a stale save is refused".)
3. **Versions from older shapes.** A restored version or an imported file lacks a key added later. Missing keys must fall back to defaults instead of failing. (Task 1 test: "readStored fills missing keys from defaults"; Task 9 test: "restoring a legacy contract-shaped version works".)
4. **Publish halfway.** Publish fails after the redirect swap (for example, contract validation throws). Nothing must change: the published row, redirects and draft all stay as they were. (Task 8 test: "publish is all-or-nothing".)
5. **Uploads by content.** An upload is renamed `.png` but is an SVG with a script, or an MP4 header is truncated. It must be rejected by its content, without a crash. (Task 6 tests: "a renamed SVG is checked as SVG" and "a truncated MP4 is refused with the length message, not a 500".)

---

### Task 1: Settings storage, SiteSettingsData and defaults

**Files:**
- Create:
  - `apps/cms/database/migrations/2026_12_16_100000_add_status_to_site_settings_versions.php`:
    - adds `status` string(16) default `archived`, indexed;
    - adds `public` json nullable;
    - adds `draft_key` string(16) nullable unique. It is set to `'draft'` only on the draft row, so the database enforces one draft on MySQL and MariaDB; NULLs don't collide.
    - Data step: the newest row becomes `published`.
    - Full `down()`.
  - `apps/cms/app/Domain/Settings/Enums/SettingsStatus.php` (Draft, Published, Archived)
  - `apps/cms/app/Domain/Settings/Data/SiteSettingsData.php`, plus one Data per tab: `ThemeSettingsData`, `BrandSettingsData`, `HeaderSettingsData` (with `MenuItemData`, `MenuLinkData`), `FooterSettingsData` (with `FooterColumnData`, `FooterLinkData`), `HomeSettingsData` (with `HomeSectionData`), `ComponentSettingsData`, `ContactSettingsData`, `SeoSettingsData` (with `RedirectRowData`), `IntegrationSettingsData`, `StatusSettingsData`, `AdvancedSettingsData`, and `PaletteData` for saved palettes. All live in `app/Domain/Settings/Data/`.
  - `apps/cms/app/Domain/Settings/SettingsDefaults.php`
  - `apps/cms/app/Domain/Settings/LegacySettings.php`
  - `apps/cms/app/Domain/Settings/Actions/SaveSettingsDraft.php`
  - `apps/cms/app/Domain/Settings/Actions/ResetSettingsTab.php`
  - `apps/cms/app/Domain/Settings/SettingsTab.php`: an enum of the 12 tab ids with `label()`, `dataKey()` and `needsCode()`. It is the single source for `AdminNavigation::SETTINGS_TABS`, which now maps from it.
- Modify:
  - `SiteSettingsVersion.php`: casts `status`/`public`; scopes `draft()`, `published()`; `settings(): SiteSettingsData`.
  - `SiteSettingsVersionFactory.php`: states `draft()`, `published()`, `archived()`.
  - `SettingsSeeder.php`
  - `AdminNavigation.php`
- Test:
  - `apps/cms/tests/Feature/Settings/SettingsStorageTest.php`
  - `apps/cms/tests/Unit/Settings/SettingsDefaultsTest.php`

**Interfaces:**
- **Produces:**
  - **The Data shape.** `SiteSettingsData` has properties `theme`, `brand`, `header`, `menu`, `footer`, `home`, `comp`, `contact`, `seo`, `integr`, `status`, `adv`, `palettes`. Their property names are the reference `data-k` names exactly (`theme.page`, `brand.h1d`, `header.announceStart`, `adv.oLink`, …).
    - Media slots are nullable `?string` media-asset ULIDs, or the link for `home.heroVideoUrl`.
    - Validation attributes encode the on-screen limits:
      - lengths: header CTA 24, announcement 90, footer description 160, SEO title 60 and description 160;
      - h1 desktop 24–96, tablet 20–80, mobile 20–64; body 14–22, mobile 15–20;
      - hero overlay 0–70;
      - menu ≤ 7 items and ≤ 12 children each, footer columns ≤ 4;
      - hex pattern on every colour; analytics id patterns from Settings.yaml.
  - `SiteSettingsData::readStored(array $data): self`: deep-merges onto `SettingsDefaults::draft()`. Contract-shaped input (has `brand.colors`) goes through `LegacySettings::toDraft()` first.
  - `SettingsDefaults::draft(): SiteSettingsData` and `SettingsDefaults::tab(SettingsTab $tab): array`.
  - `SiteSettingsVersion::currentDraft(): self`: returns the draft row. If there is none, it creates one with `draft_key='draft'` from the published row's data, using insert-or-select on the unique key, so a race yields one row.
  - `SaveSettingsDraft::handle(SiteSettingsData $data, User $by, CarbonImmutable $seenUpdatedAt): SiteSettingsVersion`. It throws `StaleSettings` when the row's `updated_at` differs, and logs the changed paths (code values redacted).
  - `ResetSettingsTab::handle(SettingsTab $tab, User $by): SiteSettingsVersion`
- [ ] **Step 1: Write the failing tests.**
  - `SettingsDefaultsTest`:
    - 'colour defaults come from tokens.json'
    - 'copy defaults come from the fixtures' (brand name, tagline, contact email, SEO title, footer description)
    - 'tokens, fixtures and the reference defaults agree on every shared value' (reads `SS_DATA.defaults` from a JSON copy of the reference defaults, `tests/Fixtures/settings/reference-defaults.json`, extracted once and committed)
    - 'readStored fills missing keys from defaults'
    - 'a contract-shaped row maps to the draft shape'
  - `SettingsStorageTest`:
    - 'the migration marks the newest row published'
    - 'a second draft is never created' (two `currentDraft()` calls, then a direct insert with `draft_key='draft'` throws a unique violation)
    - 'saving the draft logs the changed keys and redacts code'
    - 'a stale save is refused and writes nothing'
    - 'reset restores one tab and leaves the others'
    - 'out-of-range values are refused with the reference messages' (h1d 100, menu of 8, column of 13, footer columns 5, mobile body 14)
    - 'an announcement ending before it starts is refused'
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Settings tests/Unit/Settings`. Expected: FAIL (classes missing).
- [ ] **Step 3: Implement** the migration, the Data classes, defaults, the legacy mapper, the Actions, and the factory and seeder changes.
- [ ] **Step 4: Run the tests.** Same command. Expected: PASS. Then run `php artisan test --compact tests/Database tests/Feature/Authorization` (migrations roll back; the nav still lists 12 tabs), Pint and `composer types:check`.
- [ ] **Step 5: Commit.** `feat(C7): settings versions with one draft, SiteSettingsData and defaults (FR-C15)`

### Task 2: Theme engine twins and the contrast check

**Files:**
- Create:
  - `packages/tokens/theme-fixture.json`: the shared fixture.
    - `defaults`: the 7 brand inputs.
    - `offsets`: for each derived token, which input it derives from and its OKLCH `dL`, `dC` and `dH`, computed once from tokens.json by the script below.
    - `cases`: at least 6 brand sets. These are the defaults, the reference's other palettes from `SS_DATA` (two of them), a very light primary, a very dark primary, and a grey (chroma 0). Each case lists the expected `light`/`dark` token hexes and the 8 contrast rows' ratios and pass flags.
  - `apps/cms/scripts/theme-fixture.ts`: computes `offsets` and the expected case outputs with culori, which is installed only in apps/cms (`pnpm --filter cms theme:fixture`). It is committed and re-runnable; it never runs in CI.
  - `apps/cms/resources/js/theme.ts`: `generateTheme(input: ThemeInput): ThemeTokens` and `contrastRows(input: ContrastInput): ContrastRow[]`. It imports `packages/tokens/theme-fixture.json` for the offsets.
  - `apps/cms/resources/js/theme.test.ts` (`node --test`)
  - `apps/cms/app/Domain/Settings/Actions/GenerateTheme.php`
  - `apps/cms/app/Domain/Settings/Oklch.php`: sRGB ↔ OKLab ↔ OKLCH, gamut mapping by chroma reduction (binary search on C, as culori's `toGamut('rgb','oklch')` with the default ΔE OK = 0.02 JND), and hex rounding.
  - `apps/cms/app/Domain/Settings/ContrastCheck.php`
  - `apps/cms/tests/Unit/Settings/GenerateThemeTest.php`
  - `apps/cms/tests/Unit/Settings/ContrastCheckTest.php`
- Modify:
  - `apps/cms/package.json`: `"theme:fixture": "node scripts/theme-fixture.ts"`, `"test:theme": "node --test resources/js/theme.test.ts"`, plus a turbo `test` hook so `pnpm test` runs it.

**Interfaces:**
- **Produces:**
  - `GenerateTheme::handle(array{primary: string, accent: string, secondary: string, page: string, surface: string, text: string, muted: string} $input): array{light: array<string, string>, dark: array<string, string>}`. The token names are exactly those in tokens.json `light`/`dark`. Non-colour tokens are copied from tokens.json.
  - `ContrastCheck::rows(SiteSettingsData $s): list<array{label: string, fg: string, bg: string, min: float, ratio: float, ok: bool, note: ?string}>`. These are the reference `contrastRows()` with its labels and notes verbatim; `footerBg` comes from the reference `footerBg()`.
  - `ContrastCheck::failures(SiteSettingsData $s): list<string>`: the failing labels.
  - `ContrastCheck::ratio(string $a, string $b): float`
  - TS: `generateTheme` and `contrastRows` with the same outputs. ThemeInput uses the same keys.
- [ ] **Step 1: Write the fixture script** and run `pnpm --filter cms theme:fixture`.
  - Expected: `theme-fixture.json` is written.
  - The `defaults` case's `light` equals tokens.json light colour tokens within ±1 per channel. The script asserts this and exits non-zero otherwise.
- [ ] **Step 2: Write the failing tests.**
  - `theme.test.ts`: 'every fixture case produces the expected tokens' and 'every fixture case produces the expected ratios and flags'.
  - `GenerateThemeTest`: the same two, over the same fixture, plus 'out-of-gamut results are mapped into sRGB'.
  - `ContrastCheckTest`:
    - 'white on #FFFFFF is 1.00 and #000 on #FFF is 21.00'
    - 'the button label picks the reference onColour'
    - 'the header row appears only with an override'
    - 'the announcement row appears only for the brand style'
    - 'a muted grey of #9A9CA5 on white fails secondary text'
- [ ] **Step 3: Run** `pnpm --filter cms test:theme` and `php artisan test --compact tests/Unit/Settings`. Expected: FAIL (modules missing).
- [ ] **Step 4: Implement** theme.ts with culori (`oklch`, `formatHex`, `toGamut`, `wcagContrast`) and the PHP twin by hand. The algorithm, for each derived token:

  ```
  base = oklch(input[token.from])
  out  = { l: clamp(base.l + dL, 0, 1), c: max(0, base.c + dC), h: base.c < 0.0001 ? 0 : (base.h + dH) mod 360 }
  hex  = formatHex(toGamut(out))
  ```
  An achromatic base keeps `c` at `max(0, dC)` only if the default's derived token had chroma. Record the choice in the fixture as `achromatic: "keep-chroma" | "zero"` per token, set by the script from tokens.json.
- [ ] **Step 5: Run both test commands.** Expected: PASS, with identical hexes in PHP and TS (the fixture is the oracle).
- [ ] **Step 6: Commit.** `feat(C7): theme engine twins in PHP and TypeScript from one fixture (FR-C16)`

### Task 3: Public payloads (Settings and Navigation)

**Files:**
- Modify:
  - `scripts/lib/cms-data.ts` and `scripts/generate-cms-data.ts`: support a list of option sets. Add a second set with `roots: ['Settings', 'Navigation']`, namespace `App\Domain\Settings\Data\Contract`, and output dir `apps/cms/app/Domain/Settings/Data/Contract`.
  - The existing generator test: add a case for the second set.
- Create:
  - the generated `apps/cms/app/Domain/Settings/Data/Contract/*.php`, from `pnpm cms:data`, never hand-edited;
  - `apps/cms/app/Domain/Settings/Actions/BuildPublicSettings.php`;
  - `apps/cms/tests/Feature/Settings/PublicSettingsTest.php`.
- Modify: `apps/cms/app/Livewire/Content/SubServiceEditor.php` (reads the published `public.settings`).

**Interfaces:**
- **Consumes:** `GenerateTheme::handle`, `SiteSettingsData`, and `LegalPage` with its status.
- **Produces:** `BuildPublicSettings::handle(SiteSettingsData $s): array{settings: array, navigation: array}`.
  - Each part validates through the generated `SettingsData::validateAndCreate` and `NavigationData::validateAndCreate`.
  - Media ULIDs resolve to the asset's public URL, width, height and alt, in the contract's image shape.
  - Unpublished legal pages are left out.
  - `LegacySettings::toDraft` is its inverse for the fields both shapes share.
- [ ] **Step 1: Write the failing tests.**
  - 'the defaults build payloads that equal the getSettings and getNavigation fixtures'. This compares by key. The only allowed differences are listed in the test, each with a reason: generated theme tokens equal tokens.json within ±1 per channel, and media URLs come from seeded assets.
  - 'an unpublished legal page is left out of navigation.legal'.
  - 'contract-invalid data throws a validation error naming the path'.
  - 'legacy → draft → public round-trips the fixture'.
  - The generator test: 'emits the Settings root into its own namespace'.
- [ ] **Step 2: Run** `pnpm test:scripts` and `php artisan test --compact tests/Feature/Settings/PublicSettingsTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.** Run `pnpm cms:data`. Commit the generated files with the generator change.
- [ ] **Step 4: Run** both commands, plus `php artisan test --compact tests/Feature/Content/SubServiceEditorsTest.php`. Expected: PASS.
- [ ] **Step 5: Commit.** `feat(C7): build the public Settings and Navigation payloads from the draft (FR-C15)`

### Task 4: The settings screen, live preview and the plain tabs

**Files:**
- Create:
  - `apps/cms/app/Livewire/Settings/SiteSettingsEditor.php` and `apps/cms/resources/views/livewire/settings/site-settings-editor.blade.php`
  - `apps/cms/resources/views/livewire/settings/tabs/{theme,brand,comp,contact,status}.blade.php`: one partial per tab, in the reference's card order and markup.
  - `apps/cms/resources/views/components/settings/preview.blade.php`: the preview pane (Desktop/Tablet/Mobile segmented control, "Showing the live settings 1280 px", iframe-less scaled frame as in the reference).
  - `apps/cms/resources/js/settings-preview.ts`: an Alpine component that ports the reference preview builder and the `data-k` binding. It is driven by `$wire.form` and calls `generateTheme` and `contrastRows` from theme.ts on every change.
  - `apps/cms/resources/css/settings.css`: the reference's `.settings`, `.set-*`, `.ss-*` and preview rules, verbatim.
  - `apps/cms/tests/Feature/Settings/SettingsScreenTest.php`
  - `apps/cms/tests/Browser/Settings/SettingsScreenTest.php`
- Modify:
  - `apps/cms/routes/web.php`: `settings` → `SiteSettingsEditor`, name `settings.edit`, with `can:viewAny,App\Domain\Settings\Models\SiteSettingsVersion`.
  - `apps/cms/resources/js/app.ts` (register the component) and `apps/cms/resources/css/app.css` (import).
  - `RouteMatrixTest` gains the route.

**Interfaces:**
- **Consumes:** `SiteSettingsVersion::currentDraft()`, `SaveSettingsDraft`, `ResetSettingsTab`, `SettingsTab`, `ContrastCheck`.
- **Produces:**
  - Component state: `public array $form` (`SiteSettingsData::toArray()`), `public string $tab`, `public string $seenUpdatedAt`.
  - Methods: `save()`, `resetTab(string $tab)`, `cancel()` (reload from the draft), and `undo()`. Undo uses the reference's one-step undo of the last field change, kept client-side in the Alpine component.
  - Later tasks add their partials to the `@include` list, and their actions as methods on this component or on child components named in their tasks.
- **Tab behaviour:**
  - The tab comes from the URL hash, as `AdminNavigation` links do.
  - Tabs `integr` and `adv` render the reference's locked "Manage code" state for users without the permission.
  - Saved palettes: "Save current as palette" adds a palette to `palettes`; picking one applies its 7 colours. The reference's built-in palettes come from `SS_DATA`.
  - Dark mode radios: device / toggle / light.
- [ ] **Step 1: Write the failing tests.**
  - Feature:
    - 'administrators see all 12 tabs in reference order'
    - 'content editors and lead managers get the restricted page'
    - 'saving a theme colour stores it in the draft and not in the published version'
    - 'reset to default on the brand tab restores the defaults'
    - 'the contrast table lists the reference rows with their ratios'
    - 'a failing contrast still saves as a draft and shows the reference warning'
  - Browser:
    - 'changing the primary colour updates the preview and the contrast table without a request' (assert the CSS variable in the preview frame and no Livewire request until Save)
    - 'Desktop/Tablet/Mobile resize the preview to 1280/768/390 px'
    - 'undo reverts the last change'
    - The screenshots `site-settings-theme`, `-brand`, `-comp`, `-contact`, `-status` in both themes, with no JS errors and no axe issues.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Settings/SettingsScreenTest.php`. Expected: FAIL (route missing).
- [ ] **Step 3: Implement.** Rebuild Vite (`node node_modules/vite/bin/vite.js build` in apps/cms).
- [ ] **Step 4: Run** the feature and browser tests. Expected: PASS. Compare the screenshots with the reference tabs by eye.
- [ ] **Step 5: Commit.** `feat(C7): site settings screen with live preview and the theme, brand, buttons, contact and status tabs (FR-C15, FR-C16)`

### Task 5: Header, menu, footer and homepage builders

**Files:**
- Create:
  - `apps/cms/resources/views/livewire/settings/tabs/{header,footer,home}.blade.php`
  - `apps/cms/app/Livewire/Settings/Concerns/BuildsMenus.php`: a trait on `SiteSettingsEditor` with the menu, footer and section methods.
  - `apps/cms/tests/Feature/Settings/MenuBuilderTest.php`
  - browser cases added to `tests/Browser/Settings/SettingsScreenTest.php`

**Interfaces:**
- **Consumes:** `MenuItemData`, `FooterColumnData`, `HomeSectionData`, the `LegalPage` status.
- **Produces:**
  - `addMenuItem()` and `addMenuLink(int $item)`, with `removeMenuItem` and `removeMenuLink`.
  - `sortMenu(string $id, int $position)` and `sortMenuLinks(int $item, string $id, int $position)` for `wire:sort`. There are also `moveMenuItem(int $i, int $dir)` up/down arrow buttons, because the reference says "drag or arrows".
  - `toggleMega(int $item)`.
  - `addFooterColumn()`, `removeFooterColumn`, `sortFooterColumns`, `addFooterLink(int $col)`.
  - `sortSections(string $key, int $position)` and `toggleSection(string $key)`.
- **UI rules:**
  - Add buttons are disabled at the limit, with the reference hints (≤7 top items, ≤12 links per dropdown, ≤4 columns). The server refuses past the limit too.
  - The legal links list shows each `LegalPage`. Unpublished ones show "Page not created yet" and their toggle is disabled.
  - The announcement bar has: message \*, link, style, Show from, Hide after, dismissible ("remembered 7 days").
- [ ] **Step 1: Write the failing tests.**
  - 'an eighth top item is refused'
  - 'a thirteenth dropdown link is refused'
  - 'a fifth footer column is refused'
  - 'sorting moves an item and keeps its children'
  - 'the mega toggle switches display between link and mega'
  - 'an unpublished legal page shows "Page not created yet" and can't be turned on'
  - 'homepage sections reorder, hide and change background'
  - Browser:
    - 'dragging a menu item reorders it in the preview header'
    - 'the arrows move an item'
    - screenshots `site-settings-header`, `-footer`, `-home` in both themes
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Settings/MenuBuilderTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** the feature and browser tests. Expected: PASS.
- [ ] **Step 5: Commit.** `feat(C7): menu, footer and homepage builders with the on-screen limits (FR-C15)`

### Task 6: Uploads through the media library

**Files:**
- Create:
  - `apps/cms/app/Domain/Media/SvgSanitiser.php`
  - `apps/cms/app/Domain/Media/Mp4Duration.php`: reads `moov/mvhd` (versions 0 and 1) and returns seconds or null.
  - `apps/cms/app/Domain/Settings/Actions/GenerateFavicon.php`: writes the PNG-in-ICO.
  - `apps/cms/app/Domain/Settings/SettingsUploadSlot.php`: an enum of the slots (`logo`, `logoAlt`, `logoFooter`, `favicon`, `touch`, `ogImage`, `heroImage`, `heroPoster`, `heroVideo`), each with `rules(): list<mixed>`, `message(): string` (the reference hint) and `key(): string`.
  - `apps/cms/app/Livewire/Settings/Concerns/UploadsSettingsMedia.php`
  - `apps/cms/tests/Unit/Media/{SvgSanitiserTest,Mp4DurationTest}.php`
  - `apps/cms/tests/Feature/Settings/SettingsUploadsTest.php`
  - Test fixtures in `apps/cms/tests/Fixtures/media/`: `clean.svg`, `script.svg`, `external.svg`, `entity.svg`, `short.mp4` (3 s, generated once and committed, under 50 KB), `long.mp4` (25 s, header-only stub: `ftyp` + `moov/mvhd` with the duration), and `truncated.mp4`.
- Modify:
  - `apps/cms/app/Domain/Media/Actions/AddMediaAsset.php`: accept `image/svg+xml` (stored as-is after the sanitiser) and `video/mp4` (stored as-is, duration and size checked) when the caller passes an allowed-types list. The library's own upload keeps JPG/PNG/WebP only.
  - `MediaAsset`: an `is_video`/mime accessor if needed for previews.
  - `apps/cms/resources/views/livewire/settings/tabs/{brand,home}.blade.php`: the upload controls. The social image control goes in the SEO tab in Task 7, using `upload('ogImage')`.

**Interfaces:**
- **Consumes:** `AddMediaAsset::handle(string $localPath, string $originalName, ?User $by, ?array $allowedMimes = null): MediaAsset` (the new optional parameter).
- **Produces:**
  - `SvgSanitiser::check(string $svg): bool`
  - `Mp4Duration::seconds(string $path): ?float`
  - `GenerateFavicon::handle(MediaAsset $favicon): ?string` (the ICO's public path)
  - Component: `upload(string $slot)` (Livewire file upload property `$uploads[$slot]`), `chooseFromLibrary(string $slot, string $assetId)` (reuses the C5 media picker), and `clearUpload(string $slot)`.
  - `home.heroVideoUrl` takes the link alternative.
- [ ] **Step 1: Write the failing tests.**
  - `SvgSanitiserTest`: clean passes; script, `on*`, `foreignObject`, external href, `javascript:` and DOCTYPE/entity fail.
  - `Mp4DurationTest`: short is 3.0; long is 25.0; truncated is null with no exception.
  - `SettingsUploadsTest`:
    - 'a PNG logo is stored and linked to the draft'
    - 'a clean SVG logo is stored as SVG'
    - 'a renamed SVG with a script is refused with the SVG message'
    - 'a favicon under 48×48 or not square is refused'
    - 'a PNG favicon also creates favicon.ico'
    - 'a 160×160 bookmark icon is refused'
    - 'a hero image under 1600 px wide is refused'
    - 'a 25-second video is refused with the length message'
    - 'a truncated MP4 is refused with the length message, not a 500'
    - 'a video over 8 MB is refused'
    - 'a pasted non-https or non-.mp4 link is refused'
    - 'the media library upload itself still refuses SVG and MP4'
    - 'uploads record media usage for the settings' (reuse `SyncMediaUsages`, so the C5 "in use" guard protects them)
- [ ] **Step 2: Run** `php artisan test --compact tests/Unit/Media tests/Feature/Settings/SettingsUploadsTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** the same command, plus `tests/Feature/Media`, which must stay green. Expected: PASS.
- [ ] **Step 5: Commit.** `feat(C7): settings uploads through the media library, with favicon.ico, SVG checks and short MP4 (FR-C15)`

### Task 7: SEO, Integrations and Advanced (manage code)

**Files:**
- Create:
  - `apps/cms/resources/views/livewire/settings/tabs/{seo,integr,adv}.blade.php`
  - `apps/cms/app/Domain/Settings/CustomCssCheck.php`
  - `apps/cms/tests/Unit/Settings/CustomCssCheckTest.php`
  - `apps/cms/tests/Feature/Settings/CodeSettingsTest.php`
- Modify:
  - `SaveSettingsDraft`, `ResetSettingsTab` and (in later tasks) restore and import. When `integr.head`, `integr.body` or `adv.css` would change and the user lacks `manage code`, they throw `AuthorizationException`.
  - The same applies to the component overrides `adv.o*`, because the reference puts them in the code tab.

**Interfaces:**
- **Produces:**
  - `CustomCssCheck::problems(string $css): list<array{line: int, problem: string}>`, using the "New copy" problem strings.
  - SEO redirect rows: `addRedirect()`, `removeRedirect(int $i)`. Each row is from/to paths and type 301|302, validated as site-relative paths starting `/`, with no duplicate `from`, and `from` ≠ `to`.
- [ ] **Step 1: Write the failing tests.**
  - `CustomCssCheckTest`: balanced CSS passes; unclosed `{`, stray `}`, unclosed string, unclosed comment, `</style>`, `@import` and `expression(` each report the right line.
  - `CodeSettingsTest`:
    - 'a code Administrator can change scripts and CSS and each change is logged without its content'
    - 'a non-code Administrator sees the locked state'
    - 'a non-code Administrator can't change scripts or CSS through any action' (save, resetTab('integr'), resetTab('adv'), and a direct `set('form.integr.head', …)` then save; each is refused and the draft is unchanged)
    - 'redirect rows validate paths and duplicates'
    - 'the 404 card saves heading, text and buttons'
- [ ] **Step 2: Run** `php artisan test --compact tests/Unit/Settings/CustomCssCheckTest.php tests/Feature/Settings/CodeSettingsTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run.** Expected: PASS. Take the browser screenshots `site-settings-seo`, `-integr`, `-adv` (code and locked) in both themes.
- [ ] **Step 5: Commit.** `feat(C7): SEO, integrations and advanced tabs behind manage code, with the CSS check (FR-C15)`

### Task 8: Publish, contrast blocking and Clear cache

**Files:**
- Create:
  - `apps/cms/app/Domain/Settings/Actions/PublishSettings.php`
  - `apps/cms/app/Domain/Settings/Actions/ClearSiteCache.php`
  - `apps/cms/app/Domain/Settings/SettingsPublishBlocked.php`: an exception carrying `list<array{tab: string, field: ?string, message: string}>`.
  - `apps/cms/tests/Feature/Settings/PublishSettingsTest.php`
- Modify:
  - `SiteSettingsEditor`: `publish()`, `clearCache()`, the reference confirm dialog, and the blocked summary that links each problem to its tab and field.

**Interfaces:**
- **Consumes:**
  - `ContrastCheck::failures`, `CustomCssCheck::problems`, `BuildPublicSettings::handle`;
  - `RecordRedirect` and the `Redirect` model;
  - `RevalidateFrontend::afterResponse(array $tags)`.
- **Produces:** `PublishSettings::handle(User $by): SiteSettingsVersion`.
  - Inside one transaction, with the draft row locked:
    - validate everything and throw `SettingsPublishBlocked` on any contrast fail, CSS problem or validation error;
    - build the public payloads;
    - turn the current published row to archived;
    - turn the draft into published, with the next `version`, `published_at`, `public`, and `draft_key` null;
    - replace the redirect rows. Remove only redirects that came from settings, tracked by a new `redirects.source` column (`settings`|`content`, default `content`, added by a migration in this task); then insert the draft's rows.
  - After commit: revalidate `settings`, `navigation`, `all`, and log "Published version N by {name}".
  - There is no draft afterwards. The next edit creates one from the published row.
- `ClearSiteCache::handle(User $by): void`: revalidate `['all']` and log it.
- [ ] **Step 1: Write the failing tests.**
  - 'publish blocks on a failing contrast row and names it'
  - 'publish blocks on a CSS problem'
  - 'publish turns the draft into the next published version and archives the old one'
  - 'publish replaces settings redirects and leaves content redirects alone'
  - 'publish revalidates settings, navigation and all' (fake HTTP; assert the queued tags)
  - 'publish is all-or-nothing' (force `BuildPublicSettings` to throw after the redirect swap by binding a failing double; the published row, redirects and draft are unchanged)
  - 'clear cache revalidates all and is logged'
  - 'only Administrators can publish or clear the cache'
  - Browser: 'publish shows the confirm and then the published state'; screenshot of the blocked state.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Settings/PublishSettingsTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** the test, plus `tests/Feature/Publishing` and `tests/Database`. Expected: PASS.
- [ ] **Step 5: Commit.** `feat(C7): publish settings with contrast blocking, redirects and revalidation (FR-C15, FR-C16, FR-A05)`

### Task 9: History, restore, export and import

**Files:**
- Create:
  - `apps/cms/resources/views/livewire/settings/tabs/history.blade.php`
  - `apps/cms/app/Domain/Settings/Actions/RestoreSettingsVersion.php`
  - `apps/cms/app/Domain/Settings/Actions/ExportSettings.php`
  - `apps/cms/app/Domain/Settings/Actions/ImportSettings.php`
  - `apps/cms/app/Domain/Settings/SettingsImportFailed.php` (carries the error list)
  - `apps/cms/tests/Feature/Settings/SettingsHistoryTest.php`
  - `apps/cms/tests/Feature/Settings/SettingsImportTest.php`
- Modify: `SiteSettingsEditor`: `restore(string $versionId)`, `export(bool $includeDraft)` (a streamed download), `import()` (a Livewire file upload).

**Interfaces:**
- **Produces:**
  - `RestoreSettingsVersion::handle(SiteSettingsVersion $version, User $by): SiteSettingsVersion` (the draft). It goes through `SiteSettingsData::readStored`, so legacy and older rows work. A non-code user restoring a version whose code fields differ from the draft keeps the draft's code fields, and the result says so with the reference's restore toast.
  - `ExportSettings::handle(bool $includeDraft): array` (the export document).
  - `ImportSettings::handle(string $json, User $by): SiteSettingsVersion` (the draft). It throws `SettingsImportFailed` with the "New copy" messages.
- [ ] **Step 1: Write the failing tests.**
  - History:
    - 'published versions list newest first with who and when'
    - 'restore copies a version into the draft and does not publish'
    - 'restoring a legacy contract-shaped version works'
    - 'restore by a non-code Administrator keeps the draft's scripts and CSS'
    - 'draft activity lists the latest 20 entries'
  - Import:
    - 'export leaves out media and scripts'
    - 'export then import round-trips into the draft'
    - 'import refuses invalid JSON'
    - 'import refuses a wrong format and a newer version'
    - 'import refuses files over 1 MB'
    - 'import refuses media or script keys and names the key'
    - 'import lists field errors as "{Tab} · {Field}: {message}"'
    - 'import keeps the draft's media and scripts'
    - 'only Administrators can export, import or restore'
  - Browser: the `site-settings-history` screenshot in both themes.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Settings/SettingsHistoryTest.php tests/Feature/Settings/SettingsImportTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit.** `feat(C7): settings history with restore, export and import (FR-C15)`

### Task 10: Gate

- [ ] Run `vendor/bin/pint --format agent` and `composer types:check`. Run `pnpm --filter cms test:theme`, `pnpm test:scripts` and `pnpm contracts:lint`. Rebuild Vite.
- [ ] Run `php artisan test --parallel` on its own, in the background, with the stall watchdog. If a browser worker loses Playwright, rerun that file alone.
- [ ] Compare all 12 tab screenshots, plus the blocked-publish and locked-code states, with the reference in both themes and at the three preview sizes.
- [ ] Do the whole-branch review on the most capable model with this plan's Review Focus. Do one fix pass, each fix with a test that fails first.
- [ ] Stop at the gate with a summary and results. Push and open the PR (stacked on C6 #10) only when asked.
