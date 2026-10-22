# Final QA V1 — LPKA UMTAS

Audit continued through **12 October 2026** on **qa/v1**, initially clean at **ed330b5** (`feat: complete Design V4 authentication and UI refinement`). Phase 1–10, Revision V1/V2 and Design V1–V4 were reviewed against AGENTS, PRD, ERD, implementation plan and their implementation reports.

**AUTOMATED REGRESSION VERIFIED for the completed runs below. MANUAL BROWSER QA PENDING. RELEASE READINESS: BLOCKED by remaining operational configuration and acceptance checks.** This report is not a production certification or a complete penetration/load test.

During the audit the user separately authorized revision of Data Struktur (Referensi). Only that change was implemented; unrelated QA findings remain open. No commit, push or merge occurred.

## Scope, isolation and evidence

The default SQLite `:memory:` test configuration and existing framework were retained. A new **MySQL 8.0.46** database, **lpka_qa_v1_20261011_025622_3db82f**, was created for this audit. An external PHPUnit configuration forces the testing environment, disposable MySQL target, array mail/cache/session and synchronous test queue. Its bootstrap checks both configured database and `SELECT DATABASE()` before tests; the working database is **lpka_umtas**. Fixture schema refreshes occurred only in isolated test databases. No working-database migration, broad seeder, queue worker, scheduler, live email, external API or production-like account mutation was performed.

Temporary guards, test output, characterization tests, HTTP reports and checksum snapshots are outside Git in **C:/Users/lenovo/AppData/Local/Temp/lpka-final-qa-v1**. They are local audit evidence, not repository artifacts or a substitute for protected production backups. No password, credential, reset token, raw user record, private PDF or SQL dump is included in this document.

Read-only working-database checks used an explicit read-only transaction and raw row/schema hashes. The initial snapshot had **59 tables / 430 rows / 6 physical files**. A later snapshot had **59 tables / 444 rows / 9 files**. Independent CMS activity in `ormawas` and `public_site_settings`, audit appends and runtime cache/session activity was already present **before** the authorized structure transaction; it was retained. Do not interpret the entire audit interval as a quiesced database.

The structure transaction separately verified **54 protected tables unchanged**, including users, roles, permissions, pivots, submissions, approvals and workflows; historical audit rows matched and five content audits were appended. All upload inventories before/after that transaction matched. Initial-to-later user/role/permission hashes also matched. The file-reference audit reports **3 submission references, 1 report reference and 5 public-media references**, with **zero missing, invalid, size-mismatched or unreferenced files**. All original bytes were retained.

## Architecture and verification coverage

The actual system uses one generic `submissions` domain with configurable service methods/profiles, requirements and workflow steps. Correspondence uses that domain with separate receipt verification and disposition metadata. Internal staff tasks are a separate minimal domain; output archives reference existing authorized sources instead of copying bytes. Private downloads use policies and controllers. Public media is owner/publication checked, not an unrestricted storage browser. Audit, role/division boundaries and human final decisions remain authoritative.

| Requested area | Executed evidence and practical limit |
| --- | --- |
| 1. Public website/CMS | PublicWebsite, RevisionV1/PublicContent and Design suites cover active/published/future/deleted content, escaped text, editor authorization and CMS saves. Real guest HTTP checks returned 200 for 20 public/auth/helper endpoints. |
| 2. News, ORMAWA, hero | ServiceMediaFollowup/Homepage tests cover valid bytes, wrong MIME/path, previews, unpublished denial and retained images. Real logo/hero/news image responses returned 200 with PNG/JPEG bytes. Later read-only data confirms published news with thumbnail, active ORMAWA with logo and active greeting with photo. No fictional content inserted. |
| 3. Services/configuration | ServiceMaster, ServiceChannels, PublicServices and ServiceMediaFollowup tests cover configurable ownership/method/profile/requirements, readiness, lifecycle, safe external URLs and preserved history. Live LPJ/SK configuration is still absent (QA-01). |
| 4. Proposal/LPJ/SK/correspondence | SubmissionCore, SubmissionProfiles, Correspondence and WorkflowAuthority cover actual fixture intake, draft/send, revisions, required PDFs/ORMAWA, outputs and final decisions. Tests use approved-choice fixtures; live institutional LPJ/SK choices were not invented. |
| 5. Uploads/server limits | Requirement/Report/Agenda/InternalTask validators and feature tests cover extension/MIME/signature/container/size/path failures. A real nginx boundary request and a separate PHP multipart probe reproduce QA-02. |
| 6. Unified tracking | PublicServices, SubmissionCore and Correspondence cover code+email/NIM versus separate letter code+receipt secret, wrong identity, throttles and redaction. Actual tracking GETs use private/no-store headers. |
| 7. Super Admin operations | Master/CMS/workflow/report/audit/letter and selected staff-task operations pass in isolated tests; capabilities are enforced server-side. No working account login or administrative business action was used for QA. |
| 8. Division isolation | Foundation, Workflow, Reporting, Agenda and HeadManagement cover foreign/null scope, guessed IDs, revoked/inactive/mixed roles and confidential records. |
| 9. Kepala LPKA approvals | WorkflowAuthority exercises division-final and additional head-final paths, preserved decisions and denied premature/direct completion. No universal head step was introduced. |
| 10. Agenda/publication | Agenda/HeadManagement cover internal/public state, scoped head management, administrative publication review, attachment release/revocation, retained versions and WIB/UTC boundaries. |
| 11. Internal archives | Reporting/SubmissionProfiles/InternalTasks cover private report versions, SK outputs, source-authorized administrative/outgoing references, filtered CSV, audit privacy and student/guest denial. |
| 12. Internal tasks/ADUM | InternalTasks covers exact issuer/assignee isolation, revision, approval of the exact PDF, integrity, explicit handover, separate completion and archive/notifications. Physical delivery remains staff attestation; there is no ADUM API or independent proof of real delivery. |
| 13. Auth/settings | Auth, Settings, Foundation and AccountDesign cover login/redirect/logout, verification, reset tokens, 2FA, configured passkeys, field errors and four-role settings. Additional isolated probes confirmed QA-05/06. Actual WebAuthn device and mailbox delivery are pending. |
| 14. Four dashboards | RoleDashboard, DashboardDesign/MobileRefinement and account round-trip tests cover all four roles, scoped metrics/links and repaired shell structure. No live user data was changed for role testing. |
| 15. Mobile/responsive | JavaScript tests cover drawer focus/inert state, Escape, resize, repeated navigation and confirmation/upload guards. Rendered and compiled CSS checks cover light scopes and responsive source rules. Actual geometry/device/visual QA remains pending (QA-07). |
| 16. Website return | Account/Design tests check existing named home/dashboard/settings/logout routes for every role and guest/unverified boundaries. Return navigation does not rely on browser history. |
| 17. Private files | File/policy tests cover applicant ownership, division, exact task actors, confidentiality and retained versions. Actual guest HTTP requests to 17 internal/account/file endpoints redirected to login; attempts to serve existing private references through public storage returned 403. |
| 18. Backup/restore | Backup tests exercise roots, checksums, references, failure handling, retention, OS access and isolated restore logic. R6/V2 runbooks and historical real restore evidence were reviewed. This audit did not create a fresh working-data backup or rehearse its live recovery (QA-03). |

Full tests also include dynamic questionnaires, integration identity/schema portability, registered provider boundaries and AI authorization/confidentiality/advisory safeguards. SIAKAD, campus SSO, Tracer, WhatsApp and workflow email are disabled in current configuration; Phase 9 implements a foundation, not live campus adapters. AI is disabled. Provider tests use fakes, not paid calls or actual campus services. External provider readiness cannot be inferred from these tests.

## Executed checks and results

Herd PHP **8.4.26**, Node **24.15.0** and the existing tools were used. Database suites ran sequentially; the supplemental characterization tests do not write fake upload disks. No test/assertion/policy was removed or skipped to obtain a pass.

| Command/check | Result |
| --- | --- |
| Focused public/media/intake/LPJ/SK/correspondence/workflow/task/backup/account suite before structure revision | **PASS: 365 tests, 2,793 assertions, 78.561s.** |
| Full default SQLite suite before structure revision | **PASS: 1,030 tests, 7,167 assertions, 159.297s.** |
| Focused PublicWebsite + PublicContent + PublicPages after structure revision | **PASS: 118 tests, 951 assertions, 23.039s.** Includes six new structure cases. |
| Final full SQLite `php artisan test --compact -d memory_limit=512M` | **PASS: 1,036 tests, 7,202 assertions, 250.429s.** |
| Final full guarded MySQL suite, same Laravel command with external `--configuration` | **1,036 cases passed, zero case failures/errors, 7,202 assertions, 366.422s; Artisan/shell exit 1 remains unresolved (QA-09).** No risky count was reported in this rerun. This is not a clean command-level PASS. |
| Isolated finding-characterization probes | **4 cases / 22 assertions, 2.909s.** These confirm defects, not passing security contracts (QA-05/06). |
| `node --test tests/Frontend/*.mjs` | **PASS: 23 tests, zero failed/skipped, 463.0598ms** on the latest rerun. |
| `php vendor/bin/pint --test` | **PASS.** |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | **PASS: zero errors** after the structure changes. |
| `npm.cmd run build` | **PASS: 25 modules, 8.29s.** Existing optional Fontaine/plugin timing notices are non-blocking; no dependency installed. |
| `php artisan route:list --json` | **201 routes, zero duplicate names; all 108 dashboard-prefixed routes have authentication middleware.** Resource policies, verification and throttles were checked in source/tests. |
| `php artisan migrate:status` | **33 migrations Ran** on the working DB; no migration applied by this audit/revision. |
| `php artisan schedule:list` | No scheduled tasks currently defined. |
| `php artisan lpka:files-audit` | PASS, all six physical domains accounted for; zero incomplete references. |
| `git diff --check` | **PASS after final documentation.** |
| Browser/device QA | **PENDING**, initialization unavailable. |

The first guarded MySQL run had 1,030 passing cases but **1,029 risky classifications** and a nonzero Artisan exit. The external guard had bootstrapped Laravel and left its global exception/error handlers installed. Cleanup of those guard-created handlers through the framework's existing `HandleExceptions::flushState()` removed this harness contamination; a two-case diagnostic then passed with zero risky classifications. The final full rerun reports all 1,036 cases passing without a risky count, but the Artisan/shell exit remains 1; this separate unresolved result is QA-09. A subsequent direct Pest diagnostic with `--fail-on-risky` also exited 0. No application handler, test security setting or PHPUnit risky check was disabled.

A later PHPStan worker initially failed with Windows **Unable to create file mapping**; an unchanged rerun passed. The first standalone multipart probe displayed PHP's oversized-body warning before JSON; disabling display output only in that isolated probe made its result parseable. PHP/nginx size limits and application exception handling were not changed.

## Findings and severity

**CRITICAL:** no critical authorization bypass, historical-data loss or private-file disclosure was reproduced in the executed coverage. This does not establish absence of vulnerabilities outside that coverage.

Severity distinguishes confirmed code defects, operational configuration gaps and verification gaps. None of the open findings below was auto-fixed.

| ID | Severity | Finding / state |
| --- | --- | --- |
| QA-01 | **HIGH** | Live LPJ and ORMAWA_SK profiles are not configured. Release configuration gap. |
| QA-02 | **HIGH** | PHP POST and nginx limits cannot accept the application's full 20MiB PDF request or larger combined document requests. Confirmed boundary failure. |
| QA-03 | **HIGH** | Managed backup destination/schedule/quiescence are unconfigured; current-data production recovery acceptance is absent. Operational release gate. |
| QA-04 | **MEDIUM** | Canonical APP_URL and passkey relying-party/origin configuration target localhost:8000 rather than the reviewed site. Configuration gap. |
| QA-05 | **MEDIUM** | Forgot-password responses distinguish existing versus absent fixture emails. Confirmed information disclosure. |
| QA-06 | **MEDIUM** | Self-deletion of accounts with retained submission/task ownership throws a database exception after logout. Confirmed functional error; historical rows remain protected. |
| QA-07 | **MEDIUM** | Desktop/mobile/browser/accessibility acceptance cannot be executed by the available runtime. Verification gap and release acceptance gate. |
| QA-08 | **LOW** | Seven active public services still carry temporary/blank official descriptions. Editorial configuration remains pending. |
| QA-09 | **MEDIUM** | Full isolated MySQL assertions pass but the Artisan/shell command returns exit 1. Command-level CI acceptance remains unresolved. |

### QA-01 — operational profiles

**Evidence/root cause:** nine live service rows were inspected. `LPJ01` is **CORRESPONDENCE**, institution-owned, guest-capable, with one required PDF capped at **10MB** and no approval workflow. It is not an LPJ profile. There is no live service with `form_profile=LPJ` or `ORMAWA_SK`. Existing setup correctly waits for approved institutional choices.

**Reproduce:** Super Admin → Manajemen Layanan → inspect profiles/readiness and inline operational setup. Check the actual profile instead of interpreting a service code/name as LPJ. The student cannot select an unavailable LPJ/SK intake.

**Required decision:** institution approves owning division or institution scope, allowed final workflow and required SK applicant documents; use the existing setup/editor. Do not duplicate or silently reclassify the existing correspondence service.

### QA-02 — multipart and aggregate request limits

**Evidence/root cause:** loaded PHP INI reports `upload_max_filesize=20M`, `post_max_size=20M`; the active Herd default server has `client_max_body_size 20M`. Main nginx's 512M setting is overridden at the server. Multipart envelopes add bytes beyond the file itself. PROP permits three required documents of up to 10MB each, plus an optional document, so aggregate POST needs can also exceed 20M.

**Reproduce safely:** send a synthetic exactly 20MiB PDF multipart body to a deliberately nonexistent loopback application route, never an intake endpoint. **20,971,677 bytes → nginx 413**. Separate loopback PHP probe, using the loaded INI and no Laravel/database: a 19MiB PDF produced a valid `$_FILES` entry; a 20MiB PDF in a **20,971,762-byte** body discarded both fields and files. This separates PHP parsing from nginx rejection. The ordinary Laravel 413 handler cannot override nginx.

**Required operator work:** set compatible PHP POST and effective nginx aggregate-request limits after reviewing all configured per-service document maxima and multipart overhead, restart/recheck the actual web SAPI, and retry boundary/multiple-file cases in isolated intake. A 32M request limit may cover a single 20MiB upload but does not automatically cover PROP's optional fourth 10MiB document. No global INI, nginx file or application size rule was changed.

### QA-03 — current recovery readiness

**Evidence/root cause:** backup destination is unset, schedule_enabled and writers_quiesced are false; schedule:list is empty. R6/V2 documents previously verified isolated restores, but those are historical checkpoints, not a fresh recovery of current nine files and current rows.

**Reproduce:** read backup configuration, run schedule:list and the read-only files-audit. Do not invoke a backup with a false quiescence claim.

**Required operator work:** configure a protected external destination, validated MySQL client binaries, retention, volume encryption/offsite copy, independent APP_KEY/config recovery and a writer-drain maintenance procedure; verify a new full generation and restore into a fresh `lpka_restore_...` database. Install/test OS scheduling and monitor failures. Review the existing R6 runbook before any cutover. No live backup/restore/retention job was started here.

### QA-04 — canonical URL and deployment configuration

**Evidence/root cause:** `APP_URL=http://localhost:8000`; reviewed site is `http://lpka-umtas.test`. Fortify derives passkey RP ID and allowed origins from APP_URL. CLI/queued notification URLs also depend on it. Ordinary web-request links correctly use the actual request host, so this is not a claim that every navigation link is broken.

**Reproduce:** compare the configured RP/origin to the site's browser origin, and inspect an isolated queued reset/verification notification URL. Actual WebAuthn device verification remains pending.

**Required configuration:** approved canonical HTTPS origin, matching passkey configuration, real approved mail transport and reviewed workers. The current environment is local/debug with log mail and database queue; these are development settings, not evidence of a publicly exposed production deployment. Production environment/debug/session/TLS/mail and worker acceptance must be reviewed before release. Nothing was changed in .env.

### QA-05 — email enumeration

**Root cause:** installed Fortify `PasswordResetLinkController::store` selects different success/failure responses. `FailedPasswordResetLinkRequestResponse` exposes an email validation error and JSON 422. The route has no additional IP throttle middleware; the password broker's known-account resend throttle does not make the responses uniform.

**Reproduce only with fixture accounts:** POST JSON to /forgot-password using a seeded QA email and a guaranteed absent QA email, with notifications faked. Result: **known 200, absent 422 with email error**. No real mailbox or user email was queried.

**Recommended separate correction:** review uniform response semantics and abuse controls while preserving reset delivery, broker/token rules and existing security requirements. No response or authentication logic was changed in this audit.

### QA-06 — account deletion with retained ownership

**Root cause:** `DeleteUserForm::deleteUser` executes `tap(Auth::user(), $logout(...))->delete()`. Existing restrictive foreign keys intentionally preserve applicant submissions and internal-task issuer/assignee ownership. The UI shows deletion to verified accounts without checking those dependencies, and the exception is not converted to a controlled validation response.

**Reproduce only in isolation:** create a verified student with a submission, or a verified head/administrator linked to an internal task; open profile and submit the correct fixture password to the existing deletion action. All three cases produced **QueryException after logout**, while the account and source records survived.

**Recommended separate correction:** offer an explicit dependency-aware refusal or an institution-approved account lifecycle; perform logout only after a successful authorized operation. Preserve restrictive FKs and records. Do not “fix” this by cascading deletion, weakening ownership constraints or deleting live users.

### QA-07/08 — acceptance and editorial gaps

Both CUA and computer-use runtime initialization returned **failed to write kernel assets: The system cannot find the path specified. (os error 3)**. No working browser session/screenshots/rect measurements were available. The user's prior V3 comfort confirmation is prior evidence, not manual verification of the entire system.

Live readiness warnings still identify temporary official descriptions on PROP, PKM, PREST, P2MW, INKUB, KONSEL and ALUMNI. The later snapshot confirms the previously absent ORMAWA logo and greeting photo/content have been independently configured; those earlier absences are no longer reported as open defects. The single-image structure field remains unconfigured, and the authorized data-driven fallback now shows the corrected LPKA hierarchy.

### QA-09 — MySQL command-level result

The final full run's saved Pest summary contains `result=passed`, 1,036 passed cases and 7,202 assertions, without case failures/errors or a risky count. The surrounding Artisan/shell process returned 1. Direct two-case MySQL Pest diagnostics, including `--fail-on-risky`, returned 0. The initial guard-handler contamination was corrected, but it does not explain the remaining full-run exit discrepancy. Its cause has not been isolated; do not suppress exit codes or claim the MySQL command passed. Reproduce with the same external guarded configuration and capture full process/event diagnostics before CI sign-off. No application fix was made for this finding.

## Authorized Data Struktur amendment

The user separately requested removal of **Wakil Rektor III only from LPKA reference structure**, with Kepala LPKA at the top and PMB/KWI/KAL below it.

Pre-change inspection found five entries. The only FK dependency was `organization_members.parent_id` with RESTRICT; Kepala LPKA referenced the Wakil Rektor row. No user/workflow/university-wide relation pointed to it. The target had no name/photo. The model has no SoftDeletes/deleted_at, so adding a new soft-delete schema was unnecessary.

The existing content-management delete endpoint now handles organization references under the same administrative gate, locks the record, rejects deletion while children exist, and writes a safe audit in its transaction. Organization lists use display order and show the parent. The seeder now starts at Kepala LPKA and does not recreate a Wakil Rektor row. Published structure pages use active ordered references only when the existing official CMS image is absent/invalid; uploaded official images and publication access remain supported.

On working MySQL, existing authorized administrator **ID 1** was used for attribution without login/account mutation. One transaction reparented Kepala LPKA, set orders 1–4 through the existing SavePublicContentAction, then removed reference **ID 1** through the content controller. Result:

| ID | Position | Parent | Order |
| --- | --- | --- | --- |
| 2 | Kepala LPKA | null | 1 |
| 3 | Kepala Bagian PMB | 2 | 2 |
| 4 | Kepala Bagian KWI | 2 | 3 |
| 5 | Kepala Bagian KAL | 2 | 4 |

Four saved-content events and one deleted-content event were appended. No university-wide structure, role, permission, user, workflow or file was removed/changed. The working public structure page returned 200, contained the four ordered positions and omitted Wakil Rektor III. The actual administrative index also rendered the corrected working-data order through its authorized controller/view, with the ordinary shared error-bag context and without login/account mutation. Admin index/edit/delete and non-admin denial were feature-tested; interactive visual QA remains pending. All six files in the initial audit snapshot still match their original checksums; three independently added public-media files were retained.

Six new cases verify hierarchy, idempotent seeding, admin/public ordering, dependent-delete refusal, safe reparent/delete, preserved users/children/audit and guest/three nonadministrator denial. Three old fixture assumptions were updated for the explicitly approved four-position hierarchy and public fallback, retaining inactive-data and cycle checks. Official-image/publication/retained-file tests remain passing.

## Manual acceptance checklist

Use an isolated staging deployment with controlled nonconfidential fixtures and approved service choices. Test **320, 360, 375, 390, 428, 768, 1024 and 1440px**, short-height screens, zoom, Light/Dark/System, keyboard and a screen reader.

- **Public:** homepage real hero/nav/footer, greeting/news/ORMAWA/agenda, corrected structure, profile/guide/FAQ/portal/download/questionnaire pagination, unpublished/future/deleted content and media denial.
- **Intake/tracking:** guest/student proposal and all document maxima; configured LPJ single PDF/activity/optional ORMAWA; SK active ORMAWA/configured documents; correspondence alternatives/one PDF/receipt secret; wrong credentials, old/new tracking paths, CSRF and throttles.
- **Super Admin:** service readiness/lifecycle/editor, CMS previews/publication, reference delete guard, verification/letter classification/optional disposition, report uploads/version replacement, source archives/audit and assigned staff-task operations.
- **Each division head:** own division decisions/agenda/report management, foreign and null scopes, confidential isolation, direct IDs/downloads and forbidden publication.
- **Kepala LPKA:** configured final step, institution-level agenda/report management, exact staff assignment, revision and exact PDF approval; verify approval never means physical handover or completion.
- **Staff/ADUM:** explicit physical delivery date/note/proof and separate completion/archive; another administrator/head cannot see the task, file, notification or outgoing entry.
- **Auth:** actual mail verification/reset, reset expiry, password confirmation, real 2FA/recovery, passkey device/origin/support/cancel/error cases, settings values/errors and safe response to retained-data account deletion.
- **UI:** no squeezed mobile workspace, clipped fields or horizontal page overflow; local table scroll; drawer focus/Tab/Escape/backdrop/resize, repeated Livewire navigation, confirmations and website/dashboard/account/logout round trips for all four roles.
- **Recovery/operations:** fresh encrypted/offsite backup, isolated current-data restore, exact files/FKs/counts, protected config/APP_KEY, worker/scheduler monitoring, TLS/debug/session/log review and approved provider/mail checks.

Record observed failures and exact device/browser/viewport; do not sign off based on HTTP 200 or automated totals alone.

## Release assessment and handoff

**Not production-ready for institutional sign-off yet.** Resolve HIGH operational gates, review MEDIUM defects and document accepted resolutions, complete current-data recovery and browser/device/auth/mail acceptance, then repeat relevant regressions on the reviewed release. Optional campus/AI features may remain explicitly disabled/deferred; do not imply they are live merely because their foundations passed fake-provider tests. No institutional workflow choice or physical delivery fact was invented.

This QA work adds `docs/FINAL_QA_V1.md`. The separately authorized amendment modifies:

- `app/Http/Controllers/PublicWebsite/PublicContentController.php`
- `app/Http/Controllers/PublicWebsite/PublicWebsiteController.php`
- `database/seeders/PublicWebsiteSeeder.php`
- `resources/views/public-content/index.blade.php`
- `resources/views/public/page.blade.php`
- `tests/Feature/PublicWebsite/PublicWebsiteTest.php`

It adds `tests/Feature/PublicWebsite/OrganizationStructureTest.php`. No migration, seeder file, permission, role or module was added; no .env/dependency/lockfile changed. Existing source outside this amendment was preserved. Final Git status remains uncommitted on qa/v1, with no staged files, deletion, push or merge.
