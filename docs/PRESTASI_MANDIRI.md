# Prestasi Mandiri — Register PMB

> Historical baseline. The later [points, academic-year and verification enhancement](PRESTASI_POINTS_LEADERBOARD.md) supersedes PMB-only verification, team-read restrictions and the absence of scoring/leaderboard features below. Earlier test results remain a record of that implementation.

Implemented on `qa/v1`, preserving the existing dirty working tree. This is the separately requested achievement register, not a Proposal/LPJ submission or another approval chain. No commit, push, merge, authentication change, role, permission, package, reset or historical approval modification is included.

## Recording and authorization

`/dashboard/prestasi` provides the list, analytics, SIMKATMAWA preparation and option management as in-page tabs. The existing Super Admin dashboard has a prominent **Tambah Prestasi** action; the Administrasi hub links to the register without adding another main sidebar destination. Student, PMB and head dashboards/navigation expose their authorized entry point.

| Actor | Read | Record/edit | Verify | Recap/export/report marker | Master options |
| --- | --- | --- | --- | --- | --- |
| Mahasiswa | Own explicitly linked records only | Create; edit own active PENDING records | No | No | No |
| Super Admin | All | Create historical/new, edit PENDING; reopen verified corrections with reason; archive/restore | No | Yes | Yes |
| Kepala Bagian PMB | All | Correction notes while PENDING | Yes | Yes | No |
| Kepala Bagian KWI/KAL | Denied | Denied | Denied | Denied | Denied |
| Kepala LPKA | All, including analytics/details | Read-only | No | Overall filtered list and analytics; no report mutation/export | No |

Active account, verified email and existing capabilities are required. PMB ownership is resolved using the active PMB division row and the actor's actual `division_id`. Mixed roles fail closed. Relevant capabilities are `view-submission`/`create-submission` for students, `manage-settings` for administrators, `review-division-submission` for PMB, and `view-system-report` for the head. Revocations remain effective. Policies authorize pages/files, while locked actions authorize mutations again against fresh actor/record state.

There are two verification states: **PENDING / Belum Diverifikasi**, and **VERIFIED / Terverifikasi**. Every saved record immediately appears in the authorized list and internal statistics. There is no draft/delete interface; submitted records cannot be deleted by students. Archived records retain their bytes/history and are omitted from default totals, with an explicit archive filter.

## Four-stage form and ownership

The form has Data Prestasi, Bukti Pendukung, Mahasiswa, and Dosen & Konfirmasi stages. Moving between stages retains the actual input elements. Native browser validation opens the stage containing an invalid field. Without JavaScript, sections remain visible and ordinary HTML form submission/filtering still works; dynamic member/adviser controls and enhanced search require JavaScript.

Competition, branch, organizer, year, level, category, rank, participation and format are required. University count can remain unavailable for historical entries. Activity date is optional when only a year is known; supplied dates must match the year and cannot be in the future. Participants require NIM, name and program. Individual entries have one participant; teams require at least two and allow up to 50. Up to ten optional advisers have stable UUID keys, optional NIDN/NUPTK and optional assignment evidence.

**The user explicitly confirmed that a certificate file or HTTPS URL is mandatory at save time.** Existing retained current certificate files satisfy this on edits. Other evidence is optional, avoiding invented requirements from the referenced screenshots, which were not available in this message. PMB must still assess the evidence's validity. The application validates external URLs but does not fetch them or claim they are authentic/available.

Students use their existing profile NIM/name/program; NIM and program must be completed first. An administrator can record an unregistered student without creating an account or password. The name/NIM account search is administrator-only, bounded to 15 active verified student accounts. Linking requires explicit account selection, confirmation, and a participant NIM matching that account. Matching NIM alone never grants access. Existing account ownership cannot silently be reassigned. An unlinked verified entry must be reopened for correction before adding its explicit account link.

Team membership is a retained identity snapshot, not an authorization grant: only the explicit owner receives student access. NIM is normalized to uppercase without whitespace and restricted to ASCII letters/numbers/dot/slash/hyphen; a unique `(achievement_id, nim)` constraint prevents duplicates within one team. This gives consistent NIM comparisons on MySQL and SQLite.

Entry/adviser UUIDs are normalized to lowercase, so retry identity and duplicate-adviser checks also behave consistently across database collations.

## Schema and history

Additive migration: `2026_10_22_000004_create_student_achievement_tables.php`.

| Table | Purpose |
| --- | --- |
| `achievement_options` | Group/code, editable label/order/availability, stable statistical classification. |
| `achievements` | Owner/entrant/source, competition details, classification foreign keys, dates/URLs, status/revision, verification/reporting attribution and archive marker. |
| `achievement_participants` | Current NIM/name/program snapshots with unique membership. |
| `achievement_advisers` | Current adviser snapshots with stable evidence-slot UUIDs. |
| `achievement_files` | All immutable private versions, slot/current marker, original filename, path/MIME/size/SHA-256/uploader. |
| `achievement_verifications` | Immutable PMB actor/time/notes for each verified content revision. |
| `achievement_histories` | Immutable actor/event/reason/time and complete content/participant/adviser/current-file-ID snapshots. |

The migration also adds one false-by-default service flag, `achievement_register_enabled`; existing service columns and rows are preserved. Enum schema helpers and a nullable generated current-slot key are supported by both databases. Unique constraints enforce entry-token idempotency, participant NIM, adviser key, file version/current slot, and verification per content revision. Foreign keys retain business records; ordinary model update/delete of main state and historical files/history/verifications is blocked. Actions use explicit internal writes under transactions/locks. Privileged SQL can bypass model guards, as elsewhere in this application.

Editing records a complete BEFORE_EDIT snapshot before replacing current participant/adviser rows. File replacement never overwrites bytes. Opening a verified correction requires an administrator reason, preserves a BEFORE_CORRECTION snapshot and earlier PMB decisions, resets status/reporting marker, and increments the revision. PMB then verifies the new content revision. Historical verification identity/time and previous participant/adviser values remain readable. Soft-deleted user attribution is retained through historical relationships and the existing user-retention mechanism.

PMB correction notes stay PENDING and appear in the authorized record history. Archiving/restoring requires a reason and explicit checkbox confirmation. Reporting is a separate manual boolean with actor/time; marking it does not change verification. Repeated marking with the same value adds no duplicate history. Verification and content writes reject stale revisions. Entry tokens prevent duplicate creations when a successful request is retried; concurrent state changes are serialized by row locks.

Registered administrative audits: `ACHIEVEMENT_CHANGED`, `ACHIEVEMENT_MASTER_SAVED`, `ACHIEVEMENT_EXPORTED`, `ACHIEVEMENT_FILE_VIEWED`. Safe general audit metadata contains only existing allowlisted version/active fields. Private content belongs in the authorized achievement history, not general audit metadata. Audit failures roll back mutations and newly written files are removed while prior bytes/current flags remain.

## Private evidence and recovery

Evidence reuses the authoritative private `submissions` disk at `achievements/{id}/{40-random-hex}.{ext}`. Requests cannot choose stored paths, ownership, current markers or version numbers. PDF uses existing byte-MIME/signature validation; images require matching PNG/JPEG extension, detected MIME and readable image metadata, up to 20 MB and 16,000 pixels per dimension. SVG, executable content, mismatches, empty/oversized files are rejected. These checks are not a malware scan or full document parser.

Every preview/download checks the record policy, generated namespace, exact size and SHA-256. Responses are private/no-store/noindex/no-referrer, `nosniff`, with a sandbox content policy. Authorized original-name downloads and inline preview URLs never expose storage paths. All retained versions remain available; removing an adviser retires that slot's current marker without deleting its prior file.

The existing backup file-reference audit conditionally includes all `achievement_files` versions on the same disk, including archived records. Older backups without the module remain supported; an achievement schema missing its evidence table fails the reference audit. No extra physical upload domain, byte copying, retention purge or orphan cleanup is introduced. Abrupt process termination can leave an orphan despite ordinary exception cleanup.

The current local PHP limits are `upload_max_filesize=20M` and `post_max_size=20M`. A 20 MB file plus multipart overhead, or multiple files totalling that limit, exceeds the request limit. The form checks the aggregate upload budget before submission and keeps inputs on the page with a clear message; the existing controlled 413 handler remains the server fallback. Use smaller evidence/URLs or raise the deployment's verified web-server/PHP request limit to the intended combined upload budget. No global PHP or environment configuration was changed.

## Statistics and interactive presentation

Default analytics includes both pending and verified records, labelled separately in metrics/legends/tooltip/text breakdowns. All global filters—year, status, level, category, rank, program, participation, search and archive scope—feed one authorized query used for list, metrics, charts and export. Grouped SQL computes totals, status, level/category/rank, annual trends, program counts and unique normalized NIMs. Whole source tables are not loaded for statistics.

One team achievement counts once. Unique students are distinct normalized NIMs across matching records; a student with multiple achievements counts once. Unique NIMs are also grouped per level, where one student can legitimately appear in several levels. Program counts use distinct achievement IDs per program; a multi-program team contributes once to each relevant program, so program sums can exceed the institutional total. A selected program limits unique-member metrics to that program. Participant rank remains distinct from prize winners; Harapan ranks share the Harapan distribution group.

The dashboard uses native SVG/CSS and the existing JavaScript stack: counters, verified/pending stacked level/rank/program bars, category donut with count/percentage/status tooltips, annual status lines, verification ring, restrained header motion, reveal/hover states, animated progress and success feedback. No chart/CDN/package dependency was added. Textual values accompany charts. Reduced-motion CSS and JavaScript retain the final values without animation.

Validated filter/pagination requests can replace the results panel via authenticated same-origin JSON, with loading skeleton and cancellation of stale requests. Standard GET/filter links work without enhancement. Failed enhanced requests return to ordinary navigation. Copy buttons use the clipboard with a selectable-text fallback and acknowledge success only after it resolves. The four-step form remains keyboard-labelled, with local horizontal scrolling for the list and responsive layouts.

## SIMKATMAWA preparation and service integration

PMB/Admin rekap defaults to VERIFIED. Users may explicitly inspect all statuses; the selection is retained on export. Manual reporting markers remain separate from PMB verification and are audited. Copy Data/NIM/Nama/Informasi and private evidence detail links help manual entry. This does not call SIMKATMAWA or claim acceptance.

Export is an actual UTF-8 Open XML `.xlsx` ZIP workbook, written using installed PHP ZIP/XML capabilities without another dependency. It includes all filtered rows beyond screen pagination, participants/advisers, classifications, status/reporting, external evidence URLs and an authorized detail link. Rows are processed in bounded batches with a temporary spooled worksheet. NIMs and all user values are literal inline strings, preserving leading zeros and preventing formulas from being executed. The attachment is private/no-store, throttled and audited; temporary output is deleted after sending.

`lpka:achievements-setup --actor=<authorized-super-admin-id>` idempotently seeds only new option rows and enables the internal register for the uniquely identified nonconfidential PREST service owned by PMB. It retains the existing external URL, service availability, fields, requirements/workflows and historical submissions. Public cards/detail CTAs then point to the achievement form; the old external URL remains stored as reference. Other service CTAs and workflows are unchanged. Master labels/deactivation are preserved on repeat seeding. Existing seeded classifications remain stable; changed guidance can add new options without reclassifying old records.

## Verification

Verification on 22 October 2026 used Herd PHP 8.4, the unchanged default SQLite `:memory:` environment, and the guarded separate MySQL `lpka_umtas_testing` database. Database test processes ran sequentially to avoid shared fake-storage collisions. No reset targeted the working database.

| Check | Result |
| --- | --- |
| Focused SQLite: achievements, agenda, admin navigation, service portal and backup | PASS: 196 tests, 1,289 assertions, 42.573 seconds. |
| Final full `php artisan test --compact -d memory_limit=512M` | PASS: **1,372 tests, zero failed, 9,944 assertions, 266.422 seconds.** |
| Final isolated MySQL achievements/admin/service/backup suite | PASS: **109 tests, zero failed, 829 assertions, 79.041 seconds.** Configured and actual test database checked before execution. |
| All `tests/Frontend/*.mjs` | PASS: **73 tests**, zero failed/skipped, including ten achievement behavior cases. |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS: **zero errors**, no new ignore/baseline. |
| `npm.cmd run build` | PASS: **43 modules**, 10.38 seconds; PDF.js support assets copied. Existing optional Fontaine and plugin-timing notices are non-blocking. The command shim bypasses PowerShell's `npm.ps1` restriction. |
| Routes | PASS: 248 total, 12 achievement routes, no duplicate names. All 12 require authentication, verified email and private-response middleware; all five writes are throttled. |
| Working development migration | PASS: new migration Ran in batch 29. Narrow setup succeeded and repeat setup made no master/audit changes. |
| Working public catalogue and PREST detail | HTTP 200; the CTA points to `/dashboard/prestasi/tambah`, and no legacy external-form CTA is rendered. |
| Built frontend delivery | HTTP 200 for generated CSS and JavaScript; achievement styles and initialization code are present in the actual served assets. |
| `git diff --check` | PASS; repeated after the final documentation update. |

The new feature suites contain 32 cases covering immediate pending recording, historical administrator entry, explicit identity linking, mandatory certificate/profile validation, owner edits and verified locks, PMB-only decisions and notes, KWI/KAL/mixed/inactive/revoked-capability denial, team/NIM statistics and filters, authentic and malicious evidence, current-version database uniqueness, retained adviser/file/history values, transactional failure cleanup, private path/integrity checks, correction/reverification, archive/restore, reporting idempotency, true XLSX/XML/formula safety/full pagination, master repeatability and PREST integration. The ten JavaScript cases execute counters/reduced motion, navigation-clone initialization, stepper validation/retained controls, combined-upload budget, filtered pagination and clipboard acknowledgment.

The full regression initially exposed stale expectations in one earlier homepage case: its old ordering/ORMAWA preview and old agenda-link markup contradicted the already approved focused homepage. That case now verifies news before agenda, absence of the removed ORMAWA preview, and the actual agenda-link destination/label while retaining chronological bounds, private/inactive/past exclusion and news-detail assertions. No test was removed, skipped, disabled or moved away from SQLite. The final full rerun passed.

Before migration, the deployment helper checked `local`, MySQL, loopback host, configured **and actual** `lpka_umtas`, plus the active verified administrator. It hashed original-column rows from **61 existing business tables / 502 rows** outside Git. The additive migration and narrow PREST setup preserved those rows/columns, all old service values including its external URL, and the complete original audit prefix. New options total **21**; the six live achievement data/history/evidence tables remain empty. The setup itself appended one safe administrative audit event; the subsequent preservation check observed two appended events in total without changing the old prefix. Existing accounts, roles/permissions, settings, CMS, submissions, approvals and workflows retain their original hashes. Super Admin remains active. Runtime cache/session rows are excluded from business-data hashing.

Preservation evidence is outside Git at `%TEMP%/lpka-achievements-preservation.json` and `%TEMP%/lpka-achievements-preservation-final.json`; test/build/route logs use the `lpka-achievements-*` prefix there. These are validation reports, not a new full recovery generation; the existing documented backup/restore system remains authoritative.

The branch remains `qa/v1` with the pre-existing dirty work preserved and zero staged files. `.env` remains ignored. Existing Appearance-file deletions outside this task were left as found. No commit, push or merge was performed.

## Manual acceptance — pending

Browser inventory returned `apps: []`, `browsers: []`; interactive visual/device QA was unavailable and is not claimed.

- Student: complete profile, four-stage individual/team form, compulsory certificate alternatives, optional advisers, preview/upload errors, save/return/edit, PMB note, verified read-only and another student's denial.
- Super Admin: dashboard entry, NIM/name account selection and confirmation, unregistered historical entry/year-only dates, repeat entry, correction reason/history/reverification, archive/restore and master deactivation.
- PMB: pending queue/filter, file preview, correction note, verification identity/time, official recap and reporting marker. KWI/KAL must be denied, including direct URLs.
- Head: global filters/charts and read-only details; no mutation controls or write access.
- Review 320/360/390/768/1440px, keyboard/focus, native PDF/image preview, dropdowns, local table scroll, four-step validation, counters/bar/donut/trend/ring motion, reduced motion, empty/loading/success states and repeated Livewire navigation.
- Open the workbook in Excel/LibreOffice, check leading-zero NIM, line breaks, filtering, complete row count and controlled evidence URLs; exercise clipboard fallback on the deployed origin.
- Verify actual web-server upload limits, near-limit multipart requests, permissions/storage, backup/restore and operational monitoring before institutional release.

## Scope and limitations

No screenshots were available for visual/form-reference comparison; supplied field requirements and the explicit certificate clarification govern this implementation. No fictional achievement data, student account, adviser, proof or statistic was inserted in development. There is no official SIMKATMAWA template certification, external reporting integration, adviser portal, automatic identity matching, team-member sharing, draft workflow, duplicate-event matching heuristic, concurrent load/stress test or interactive browser acceptance claim. Unique NIM correctness depends on PMB checking submitted identity/evidence. Anonymous public access to achievement identities/files is not provided.

Next step: authorized role-based manual acceptance and verification of the current institutional reporting guidance, followed by review of the scoped diff. Existing Proposal/LPJ, correspondence, archives, Google/Fortify, WhatsApp and historical approvals remain separate.

## File inventory

Created (43 files):

- `app/Models/Achievement.php`, `AchievementOption.php`, `AchievementParticipant.php`, `AchievementAdviser.php`, `AchievementFile.php`, `AchievementHistory.php`, `AchievementVerification.php`; `app/Models/Concerns/ImmutableAchievementRecord.php`.
- `app/Policies/AchievementPolicy.php`, `AchievementFilePolicy.php`.
- `app/Services/Achievements/AchievementAccess.php`, `AchievementInput.php`, `AchievementFiles.php`, `AchievementQuery.php`, `AchievementExcel.php`.
- `app/Actions/Achievements/SaveAchievementAction.php`, `TransitionAchievementAction.php`, `SaveAchievementOptionAction.php`.
- `app/Http/Controllers/Achievements/AchievementController.php`.
- `app/Http/Requests/Achievements/AchievementIndexRequest.php`, `SaveAchievementRequest.php`, `AchievementTransitionRequest.php`, `SaveAchievementOptionRequest.php`.
- `app/Console/Commands/SetupAchievementRegisterCommand.php`; `database/seeders/AchievementOptionSeeder.php`; `database/migrations/2026_10_22_000004_create_student_achievement_tables.php`; `routes/achievements.php`.
- `resources/views/achievements/index.blade.php`, `results.blade.php`, `analytics.blade.php`, `form.blade.php`, `participant-fields.blade.php`, `adviser-fields.blade.php`, `show.blade.php`, `reason-action.blade.php`, `masters.blade.php`.
- `resources/css/achievements.css`; `resources/js/achievements.js`.
- `tests/Feature/Achievements/AchievementRegisterTest.php`, `AchievementSecurityTest.php`; `tests/Support/AchievementFixtures.php`; `tests/Frontend/AchievementsTest.mjs`; `docs/PRESTASI_MANDIRI.md`.

Modified for this task: `app/Models/ServiceType.php`; `app/Services/PublicWebsite/PublicServicePresentation.php`, `ServiceIntakeAvailability.php`; `app/Services/Audit/AuditRecorder.php`; `app/Services/Backup/BackupFileReferences.php`; `app/Services/Users/UserRetention.php`; `routes/web.php`; `database/seeders/DatabaseSeeder.php`; `resources/css/app.css`; `resources/js/app.js`; `resources/views/components/public-service-card.blade.php`, `sidebar-icon.blade.php`; `resources/views/public/service.blade.php`; `resources/views/service-master/service-form.blade.php`; `resources/views/layouts/app/navigation.blade.php`, `admin-navigation.blade.php`; `resources/views/dashboards/premium.blade.php`; `resources/views/dashboard.blade.php`; `resources/views/administration/index.blade.php`.

One existing regression fixture assertion in `tests/Feature/RevisionV1/AgendaTest.php` is aligned with the already approved focused homepage: news before agenda and no ORMAWA homepage preview. Its bounded chronological agenda, publication/privacy exclusion and news-detail checks are retained; it now explicitly asserts absence of the removed preview. The application homepage is not changed by this task.
