# C6 Leads and Users Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the lead inbox, lead detail and CSV export (FR-C12, FR-C13), and Users & Roles with invites (FR-C14), in apps/cms. They are ported from reference/cms.

**Architecture:**
- DDD Actions in `app/Domain/Leads` and `app/Domain/Identity`, behind thin Livewire pages.
- Lead references come from a row-locked `sequences` table.
- One `LeadFilters` value object drives the inbox, the export count and the CSV, so the export always equals the filters.
- Role and access changes reuse the existing `ConfirmsPassword` concern and `<x-ui.reauth-dialog>`.

**Tech Stack:** Laravel 13, Livewire 4, Alpine, Pest 4 (feature + browser), spatie/simple-excel 3 (already required; OpenSpout's CSV writer adds the BOM by default), spatie/laravel-activitylog, the database queue.

**Spec:** `docs/prd.md` "C6 — Leads and users" (FR-C12, FR-C13, FR-C14). Approved designs: `reference/cms/gigastack-technology-{lead-inbox*,lead-detail*,export-csv*,users-list,user-edit*}.html`.

## Global Constraints
- Spec, verbatim: "references LD-0001+ from an atomic sequence table; notification mail to Administrators and Lead Managers (queued; failure shows the email-notice state)".
- Spec: "CSV export of exactly the current filters with spatie/simple-excel, UTF-8 BOM, gigastack-leads-YYYY-MM-DD.csv; preparing, error, no-rows states".
- Spec: "invite with signed set-password link (48 h); edit name/email/role/enabled behind password.confirm; no self-disable or self-demote; disabling deletes sessions; activity panel".
- Port the reference faithfully. Copy, classes and states are the reference's. New copy is listed in "New copy" below and goes in the PR.
- Leads: Administrators and Lead Managers (`Area::Leads`). Users: Administrators (`Area::Administration`). Use the existing Policies; every Livewire action authorises.
- Statuses: New / In Progress / Qualified / Closed (`LeadStatus`). Notes are append-only (LeadNote already throws on update and delete).
- Times are shown in `config('app.display_timezone')` (Asia/Kolkata), format `j M Y, H:i`. "This month" and the periods are counted in that timezone.
- No MySQL-only SQL; it must run on MySQL 8.4 and MariaDB. ULID keys. Only Actions write domain state.
- No new dependency. No contract change: `createEnquiry` is C8, which will call `RecordLead`.

## User decisions (2026-12-15)
1. **Set-password page:** uses the sign-in screen's layout (`reference/cms/gigastack-technology-sign-in.html`), with new copy.
2. **Lead fields:**
   - Lead detail adds City and Budget rows to the reference cards.
   - The CSV has the reference's 7 columns (Lead ID, Name, Company, Service, Status, Source page, Received), then Email, Phone, City, Budget, Message.
3. **Email change:** the new email applies at once. `email_verified_at` is cleared and Laravel's signed verification link goes to the new address. The activity log reads "Details updated by X · verification sent to the new email".

## Rulings in this plan (review them)
- **Filename:** `gigastack-leads-YYYY-MM-DD.csv`, from the spec. The reference prototype's `gigastack-technology-leads.csv` is a placeholder in its script.
- **Inbox service filter:** offers the contract's 6 services. The reference's sample menu lists 4.
- **New-lead dot:** shows on leads not yet opened (`read_at` null). Opening the detail sets `read_at`. The nav and dashboard "new" counts stay as they are (status New).
- **Password confirmation:** asked for role, enabled and invite changes only. Name and email saves go through without it, as in the reference script. The spec's "behind password.confirm" is read as the CMS rule "role/access changes need password.confirm".
- **Self-demote:**
  - On your own account the role radios are disabled, with the hint "You can’t change your own role." (new copy, styled like the reference's self-note).
  - The server refuses it too.
  - The reference's last-Administrator guard ("At least one Administrator must stay enabled.") is enforced on the server.
- **Re-inviting:** adding a user whose invite is still unaccepted sends a fresh invite, which voids the old link, and shows the reference toast "Invite sent to {email}". Any other existing email gets "This email is already used."
- **Signing out on role change:** a role change away from Administrator also signs the user out of all sessions, as the reference log says ("· signed out of all sessions").
- **Seeding:** no seeded leads, so production starts at LD-0001. Screens are tested with factory leads.

## New copy (not in reference/cms)
- **New-lead email.** Subject: "New lead {LD-0001} · {Service}". Body:
  - "{Name} ({Company}) sent an enquiry from {source page}."
  - the message;
  - button "Open lead".
- **Invite email.** Subject: "You’re invited to the Gigastack Technology CMS". Body:
  - "{Inviter} added you as {Role}. Set your password to sign in."
  - button "Set password";
  - "This link expires in 48 hours."
- **Set-password page:**
  - title "Set your password";
  - fields "New password" and "Confirm password";
  - button "Set password";
  - errors "Use at least 12 characters." and "The passwords don’t match.";
  - invalid link: "This link has expired. Ask an Administrator to send a new invite."
- **Self-demote hint:** "You can’t change your own role."

## Review Focus
1. **The month boundary in India time:** a lead qualified at 23:30 IST on the last day of the month must not count as "Qualified this month" on the 1st. The periods are measured from now in IST. (Task 2)
2. **Retry after "Could not save. Retry safely.":** a retry must not add the note twice. (Task 3)
3. **Spreadsheet formulas in lead text:** a lead named `=HYPERLINK("x")` or starting with `+`, `-` or `@` is exported as text (prefixed `'`), not as a formula. (Task 4)
4. **Old invite links:** an invite link used once, or replaced by a re-invite, shows the expired message and sets nothing. (Task 7)
5. **Two Administrators at once:** each disables or demotes the other, and one enabled Administrator must remain. The guard runs under a row lock. (Task 6)

---

### Task 1: Lead references, RecordLead and the notification

**Files:**
- Create:
  - `apps/cms/database/migrations/2026_12_15_100000_create_sequences_table.php`: `sequences(name string(40) primary, value unsignedBigInteger default 0, timestamps)`, seeded in the migration with the row `leads`. Add `leads.status_changed_at`, `leads.notification_failed_at` (nullable timestamps) and `lead_notes.client_key` (string 26 nullable, unique with lead_id). Write a full `down()`.
  - `apps/cms/app/Domain/Leads/Actions/NextLeadReference.php`
  - `apps/cms/app/Domain/Leads/Actions/RecordLead.php`
  - `apps/cms/app/Domain/Leads/Jobs/SendLeadNotification.php`
  - `apps/cms/app/Domain/Leads/Notifications/NewLeadNotification.php`
- Modify:
  - `apps/cms/app/Domain/Leads/Models/Lead.php`: casts for the new timestamps; `notificationFailed(): bool`.
  - `apps/cms/database/factories/LeadFactory.php`: references from the factory sequence stay as they are.
- Test:
  - `apps/cms/tests/Feature/Leads/LeadReferenceTest.php`
  - `apps/cms/tests/Feature/Leads/RecordLeadTest.php`

**Interfaces:**
- Produces:
  - `NextLeadReference::handle(): string`: `LD-` plus the zero-padded value (4 digits, growing past 9999 as `LD-10000`). It locks the `leads` sequence row (`lockForUpdate`) and increments it inside its own transaction.
  - `RecordLead::handle(array{name: string, email: string, company: ?string, phone: ?string, city: ?string, budget: ?string, service: string, message: string, sourcePage: ?string} $enquiry, string $idempotencyKey): Lead`. A repeated key returns the existing lead with no new reference and no mail. It dispatches `SendLeadNotification` after commit.
  - `SendLeadNotification(Lead $lead)`: queued, `$tries = 5`, `backoff [60, 300, 900, 3600]`. It sends `NewLeadNotification` (mail) to enabled users with role Administrator or Lead Manager. On an exception it sets `notification_failed_at` and rethrows; on success it clears it.

- [ ] **Step 1: Write the failing tests.**
  - `LeadReferenceTest`:
    - 'starts at LD-0001 and counts up': three calls give `LD-0001`, `LD-0002`, `LD-0003`.
    - 'grows past four digits': set the value to 9999, and the next is `LD-10000`.
    - 'gives distinct consecutive references under concurrency':
      - The test uses `DatabaseTruncation`, not the transaction, so child processes see the row.
      - It runs 4 processes with `Process::pool`, each calling `php artisan tinker --execute` 25 times with `app(NextLeadReference::class)->handle()`. Pass the test connection's DB_* settings as env.
      - Expect 100 unique references, exactly `LD-0001`..`LD-0100`.
  - `RecordLeadTest`:
    - 'records a lead with the next reference and status New'.
    - 'returns the same lead for a repeated idempotency key, without a second reference or mail'.
    - 'queues one notification mail to enabled Administrators and Lead Managers only': `Notification::fake()`, after the job runs. A disabled Administrator and a Content Editor get none.
    - 'marks the lead while the mail fails and clears it once sent': make the mailer throw on the first attempt, so `notificationFailed()` is true; the next attempt succeeds, so it is false.
- [ ] **Step 2: Run the tests.** `php artisan test --compact tests/Feature/Leads`. Expected: FAIL (classes missing).
- [ ] **Step 3: Implement** the migration, Actions, job and notification with the signatures above and the "New copy" email text.
- [ ] **Step 4: Run the tests.** Same command. Expected: PASS. Run `vendor/bin/pint --dirty --format agent` and `composer types:check`.
- [ ] **Step 5: Commit.** `feat(C6): lead references from a locked sequence, and the new-lead mail (FR-C12)`

### Task 2: LeadFilters and the lead inbox

**Files:**
- Create:
  - `apps/cms/app/Domain/Leads/LeadFilters.php`
  - `apps/cms/app/Livewire/Leads/LeadInbox.php` and `apps/cms/resources/views/livewire/leads/lead-inbox.blade.php`
- Modify:
  - `apps/cms/routes/web.php`: add `GET /leads` → `leads.index`.
  - `apps/cms/tests/Feature/Authorization/RouteMatrixTest.php`: the new routes; Content Editor gets 403.
  - `apps/cms/resources/css/components.css`: copy the reference's `.kpis`, `.kpi`, `.new-dot`, `.lead-id`, `.chip-filter`, `.chip-select` and `.chip-x` rules verbatim if they are missing; update `ReferenceCssTest`'s count.
- Test:
  - `apps/cms/tests/Feature/Leads/LeadInboxTest.php`
  - `apps/cms/tests/Unit/LeadFiltersTest.php`
  - `apps/cms/tests/Browser/LeadInboxTest.php`

**Interfaces:**
- Produces:
  - `LeadFilters::fromArray(array $input): self`, with keys `status` ('' or a LeadStatus value), `period` ('7'|'30'|'90'|'0'; default '30'; anything else becomes '30'), `service` ('' or a contract service key) and `q`.
  - `LeadFilters::apply(Builder<Lead> $query): Builder<Lead>`. The period counts from now. `q` matches name, company or reference with `%_\` escaped.
  - `LeadFilters::chips(): list<string>`: e.g. `['Status: New', 'Last 30 days', 'Service: Web Design', 'Search: acme']`.
  - `LeadFilters::toQuery(): array<string, string>`: non-default values only.
  - `LeadInbox`: `#[Url]` status, period, service, q; 8 per page; newest first.

- [ ] **Step 1: Write the failing tests.**
  - `LeadFiltersTest`: each filter alone and combined; a bad period falls back to 30; search escapes `%`.
  - `LeadInboxTest`:
    - 'shows the reference columns and "Showing 1–8 of N leads"'.
    - 'keeps status, period, service and search in the URL'.
    - 'counts New and In Progress overall, and Qualified/Closed this month in IST', with a lead at 23:30 IST on the last day of last month (Review Focus 1).
    - 'shows the new dot until the lead is opened'.
    - 'shows "No enquiries yet." with Export disabled ("Nothing to export yet") when there are no leads'.
    - 'shows "No enquiries match these filters" with Clear filters'.
    - 'refuses Content Editors (403)'.
  - Browser: screenshots `lead-inbox` and `lead-inbox-empty` in both themes; no JS errors; axe clean.
- [ ] **Step 2: Run** `php artisan test --compact tests/Unit/LeadFiltersTest.php tests/Feature/Leads/LeadInboxTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement** `LeadFilters`, the component and the view.
  - Port the markup from `lead-inbox.html`.
  - The loading state uses `<x-ui.table loading>` with `wire:loading`, as in `lead-inbox-loading.html`.
  - The KPI month starts at `now(display_timezone)->startOfMonth()` and uses `status_changed_at`.
- [ ] **Step 4: Run** the feature tests and `php artisan test --compact tests/Browser/LeadInboxTest.php`. Expected: PASS. Compare the screenshots with the reference.
- [ ] **Step 5: Commit.** `feat(C6): lead inbox with status cards, filters in the URL and new-lead dots (FR-C12)`

### Task 3: Lead detail

**Files:**
- Create:
  - `apps/cms/app/Domain/Leads/Actions/UpdateLead.php`
  - `apps/cms/app/Domain/Leads/Actions/MarkLeadRead.php`
  - `apps/cms/app/Livewire/Leads/LeadDetail.php` and its view
- Modify: `routes/web.php`: add `GET /leads/{lead:reference}` → `leads.show`; update the RouteMatrixTest.
- Test:
  - `apps/cms/tests/Feature/Leads/LeadDetailTest.php`
  - `apps/cms/tests/Browser/LeadDetailTest.php`

**Interfaces:**
- Consumes: `Lead::notificationFailed()` (Task 1).
- Produces:
  - `UpdateLead::handle(Lead $lead, LeadStatus $status, string $note, string $clientKey, User $by): void`. It runs in one transaction.
    - A status change sets `status_changed_at` and logs activity "status changed" with from/to.
    - A non-blank note is appended once per `(lead, clientKey)`; a repeat of the same key is ignored.
  - `MarkLeadRead::handle(Lead $lead): void` sets `read_at` if it is null.

- [ ] **Step 1: Write the failing tests.**
  - 'shows the reference cards with City and Budget, the budget label from the contract, and "—" for blanks'.
  - 'opening marks it read'.
  - 'saves the status and a note, newest note first, with "Lead updated"'.
  - 'a retry with the same client key adds the note once' (Review Focus 2).
  - 'shows "Notification email not delivered — retrying." while the mail fails'.
  - 'shows "Could not save. Retry safely." with Retry when the save throws' (bind a failing UpdateLead).
  - 'Content Editors get 403'.
  - Browser: screenshots `lead-detail`, `lead-detail-saved` and `lead-detail-email-notice` in both themes.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Leads/LeadDetailTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
  - The component keeps `clientKey` (a ULID) and renews it after a successful save.
  - The saving state uses `wire:loading` to make the fields read-only and show "Saving…", as in `lead-detail-saving.html`.
  - The badge follows the saved status.
- [ ] **Step 4: Run** the feature and browser tests. Expected: PASS. Compare the screenshots.
- [ ] **Step 5: Commit.** `feat(C6): lead detail with status, append-only notes and the email notice (FR-C12)`

### Task 4: CSV export

**Files:**
- Create:
  - `apps/cms/app/Domain/Leads/Actions/ExportLeads.php`
  - `apps/cms/app/Http/Controllers/Leads/ExportLeadsController.php`
  - `apps/cms/resources/views/livewire/leads/export-dialog.blade.php`, included by the inbox
- Modify:
  - `LeadInbox`: add `exportCount(): int` and the dialog state.
  - `routes/web.php`: add `GET /leads/export` → `leads.export` (before `{lead:reference}`); update the RouteMatrixTest.
- Test:
  - `apps/cms/tests/Feature/Leads/ExportLeadsTest.php`
  - `apps/cms/tests/Browser/ExportCsvTest.php`

**Interfaces:**
- Consumes: `LeadFilters` (Task 2).
- Produces:
  - `ExportLeads::handle(LeadFilters $filters): StreamedResponse` via `SimpleExcelWriter::streamDownload('gigastack-leads-'.now(display_tz)->format('Y-m-d').'.csv')`.
  - Header row: `Lead ID, Name, Company, Service, Status, Source page, Received, Email, Phone, City, Budget, Message`.
  - Received is formatted `Y-m-d H:i` in IST. Service, Status and Budget use their labels.
  - Cells starting with `= + - @` get a `'` prefix.
  - Rows are ordered newest first, like the inbox.

- [ ] **Step 1: Write the failing tests.**
  - 'exports exactly the inbox's filtered leads': for 6 filter combinations, the CSV's Lead IDs equal the inbox query's references, in order.
  - 'starts with the UTF-8 BOM and names the file gigastack-leads-YYYY-MM-DD.csv'.
  - 'keeps non-ASCII names intact (₹, é)'.
  - 'neutralises formula cells' (Review Focus 3).
  - 'refuses Content Editors (403)'.
  - Dialog (Livewire): title "Export 12 leads" / "Export 1 lead"; chips; "No leads match these filters" with Export disabled when the count is 0.
  - Browser:
    - screenshots `export-csv` and `export-csv-no-rows`;
    - the error state, by intercepting the export URL with a 500: "Export failed. Try again.";
    - the preparing state: "Preparing file…".
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Leads/ExportLeadsTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
  - The dialog is Alpine, ported from `export-csv.html`'s script.
  - "Export CSV" `fetch`es `route('leads.export', $filters->toQuery())`. While waiting it shows "Preparing file…"; then it saves the blob under the response's filename.
  - It closes with the toast "CSV downloaded · N leads". A non-OK response shows the error alert.
- [ ] **Step 4: Run** the feature and browser tests. Expected: PASS.
- [ ] **Step 5: Commit.** `feat(C6): CSV export of exactly the filtered leads, UTF-8 with BOM (FR-C13)`

### Task 5: Users list

**Files:**
- Create: `apps/cms/app/Livewire/Users/UsersList.php` and its view
- Modify: `routes/web.php`: add `GET /users` → `users.index`; update the RouteMatrixTest (Lead Manager and Content Editor get 403).
- Test:
  - `apps/cms/tests/Feature/Users/UsersListTest.php`
  - `apps/cms/tests/Browser/UsersListTest.php`

**Interfaces:**
- Produces: `UsersList`, with `#[Url] q` and `#[Url] status` ('' | 'enabled' | 'disabled'), 10 per page, ordered by name. Avatar initials as in the reference ("S", "ND"). Last sign-in shows "Today, HH:MM" or `j M Y, H:i` (IST), and "—" if never.

- [ ] **Step 1: Write the failing tests.**
  - 'lists users with role, status and last sign-in'.
  - 'filters by status and search'.
  - 'shows "No users match these filters" with Clear filters'.
  - 'Administrators only'.
  - Browser: the `users-list` screenshot in both themes.
- [ ] **Step 2: Run** them. Expected: FAIL.
- [ ] **Step 3: Implement**, ported from `users-list.html`.
- [ ] **Step 4: Run** them. Expected: PASS. Compare the screenshot.
- [ ] **Step 5: Commit.** `feat(C6): users list with status filter (FR-C14)`

### Task 6: Edit user

**Files:**
- Create:
  - `apps/cms/app/Domain/Identity/Actions/UpdateUser.php`
  - `apps/cms/app/Domain/Identity/Actions/SignOutEverywhere.php`
  - `apps/cms/app/Domain/Identity/LastAdministrator.php` (exception)
  - `apps/cms/app/Livewire/Users/UserEditor.php` and its view
  - `apps/cms/app/Support/UserActivity.php` (activity panel lines)
- Modify:
  - `routes/web.php`: add `GET /users/{user}` → `users.edit`, plus the email verification route (`verification.verify`, signed).
  - `apps/cms/app/Models/User.php`: implement `MustVerifyEmail` for the notification only. Sign-in is not gated on verification.
  - `apps/cms/app/Domain/Identity/Policies/UserPolicy.php`: `changeRole` denies self with "You can’t change your own role."
- Test:
  - `apps/cms/tests/Feature/Users/UserEditorTest.php`
  - `apps/cms/tests/Browser/UserEditorTest.php`

**Interfaces:**
- Produces:
  - `UpdateUser::handle(User $user, string $name, string $email, Role $role, bool $enabled, User $by): void`. It runs in a transaction that locks the enabled Administrators (`lockForUpdate`) and:
    - throws `LastAdministrator` ("At least one Administrator must stay enabled.") if none would remain;
    - refuses self-disable and self-demote;
    - on an email change, clears `email_verified_at` and sends `sendEmailVerificationNotification()`;
    - logs activity per change with the reference texts ("Role changed from A to B by X · signed out of all sessions", "Enabled by X", "Disabled by X · signed out of all sessions", "Details updated by X[ · verification sent to the new email]");
    - calls `SignOutEverywhere` on disable, or on a role change away from Administrator.
  - `SignOutEverywhere::handle(User $user): void` deletes `sessions` rows by `user_id`, and the remember token.
  - `UserEditor`:
    - `save()` validates with the reference messages ("Add a name.", "Add an email address.", "Enter a valid email address.", "This email is already used.") and the summary "Check N fields before saving.";
    - opens `role-confirm` for a role change, with the reference's title, text and button variants;
    - opens `confirm` ("Disable this account?") when switching off;
    - then runs `withPasswordConfirmed('commit')`;
    - toasts as the reference's `commit()`.
  - `UserActivity::for(User $user): list<array{text: string, when: string}>`, newest first, from activitylog entries whose subject is the user.

- [ ] **Step 1: Write the failing tests.**
  - 'changes the role after confirming the password, and logs it'.
  - 'asks for the password once per 15 minutes'.
  - 'disabling deletes the user's sessions' (insert two session rows; both are gone).
  - 'refuses to disable yourself' (the switch is disabled, with the self-note; the server refuses too).
  - 'refuses to demote yourself'.
  - 'keeps the last enabled Administrator', covering both disable and demote (Review Focus 5: two admins; disabling A then B fails on B).
  - 'an email change resets verification and sends the link'.
  - 'name-only changes save without the password'.
  - 'shows the validation summary and field errors'.
  - Browser: screenshots `user-edit`, `user-edit-error` and `user-edit-disable-confirm` in both themes, plus the reauth dialog flow.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Users/UserEditorTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement**, ported from `user-edit.html`.
- [ ] **Step 4: Run** the feature and browser tests. Expected: PASS. Compare the screenshots.
- [ ] **Step 5: Commit.** `feat(C6): edit users behind password confirmation, with the activity panel (FR-C14)`

### Task 7: Invite and set password

**Files:**
- Create:
  - `apps/cms/database/migrations/2026_12_15_100001_add_invites_to_users_table.php`: `invited_at`, `invited_by` (nullable ULID foreign key to users), `invite_accepted_at`.
  - `apps/cms/app/Domain/Identity/Actions/InviteUser.php`
  - `apps/cms/app/Domain/Identity/Actions/AcceptInvite.php`
  - `apps/cms/app/Domain/Identity/Notifications/InviteNotification.php`
  - `apps/cms/app/Livewire/Auth/SetPassword.php` and its view (sign-in layout)
- Modify:
  - `routes/web.php`: add `users.create` (`/users/new` → UserEditor in "new" mode) and the guest route `GET /invite/{user}` → `invite.accept` with the `signed` middleware.
  - `UserEditor`: the "Add user" mode (reference `#new`).
  - `UserSeeder`: log "Account created".
- Test:
  - `apps/cms/tests/Feature/Users/InviteTest.php`
  - `apps/cms/tests/Browser/SetPasswordTest.php`

**Interfaces:**
- Produces:
  - `InviteUser::handle(string $name, string $email, Role $role, User $by): User`.
    - It creates the user, or re-invites an unaccepted one, with a random unusable password.
    - It sets `invited_at = now()` and logs "Invited as {Role} by {Name}".
    - It sends `InviteNotification` with `URL::temporarySignedRoute('invite.accept', now()->addHours(48), ['user' => $id, 'v' => invited_at timestamp])`.
  - `AcceptInvite::handle(User $user, int $version, string $password): void`.
    - It refuses (`InvalidInvite`) if the user is accepted, disabled, or `v` ≠ `invited_at`.
    - Otherwise it sets the password, `invite_accepted_at` and `email_verified_at`, and logs "Accepted invite and set password".

- [ ] **Step 1: Write the failing tests.**
  - 'Add user sends a signed 48-hour invite after the password confirm, with the toast "Invite sent to x"'.
  - 'the link sets a password and signs in'.
  - 'a link older than 48 hours shows the expired message'.
  - 'a used link, or one replaced by a re-invite, shows the expired message and changes nothing' (Review Focus 4).
  - 'adding an accepted user's email says "This email is already used."'.
  - 'short or mismatched passwords show the new errors'.
  - Browser: the `set-password` screenshot in both themes.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Users/InviteTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** the feature and browser tests. Expected: PASS.
- [ ] **Step 5: Commit.** `feat(C6): invite users with a signed set-password link (FR-C14)`

### Task 8: Gate

- [ ] Run `vendor/bin/pint --format agent` and `composer types:check`. Rebuild Vite with `node node_modules/vite/bin/vite.js build` in apps/cms.
- [ ] Run `php artisan test --parallel` on its own. If a browser worker loses Playwright, rerun that file alone.
- [ ] Compare every new screenshot with its reference screen in both themes.
- [ ] Do the whole-branch review on the most capable model with this plan's Review Focus. Do one fix pass, each fix with a test that fails first.
- [ ] Stop at the gate with a summary and results. Push and open the PR (stacked on C5 #9) only when asked.
