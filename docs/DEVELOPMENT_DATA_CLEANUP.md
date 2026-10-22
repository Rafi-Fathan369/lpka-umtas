# Development test-data cleanup — 20 October 2026

Latest follow-up: **22 October 2026** — the owner explicitly identified the four current dashboard submissions as trials and requested their deletion. The four submissions and 111 directly linked rows were removed; details appear in the dated follow-up below. Earlier preparation/execution evidence remains a historical record.

Status: **COMPLETED AFTER EXPLICIT OWNER CONFIRMATION**. The owner confirmed that the displayed submissions were development tests and requested their removal. On 20 October 2026 at 06:29 WIB, 120 approved linked database rows were deleted transactionally from local `lpka_umtas`. No uploaded bytes, accounts, configuration or institutional audit logs were deleted. No additional backup was created after confirmation; the already verified backup remains. No commit, push, merge, migration, seeder, permission change or application-code change was performed for this task. The original preparation evidence below is retained with final execution results appended.

## Target and safeguards

- Branch `qa/v1`; the initial working tree already contained 137 changed/untracked paths. Existing changes are retained; this task adds only this document to the repository.
- Laravel environment `local`, uncached configuration, application URL `http://localhost:8000`.
- Actual connection: MySQL over `127.0.0.1:3306`; configured database and `SELECT DATABASE()` both return `lpka_umtas`.
- MySQL server hostname equals this computer's hostname. This is the local development instance, not an identified staging/production target. Credentials were neither printed nor modified.
- Schema inventory: 60 tables. Foreign keys were inspected, including composite document references and references from agendas, correspondence and Proposal–LPJ follow-ups.
- No queue worker or scheduler worker was observed before backup. Managed backup temporarily entered maintenance mode and restored availability afterward. Tests ran after backup/restore maintenance finished.
- No `migrate:fresh`, `db:wipe`, truncate, foreign-key disabling, auto-reseeding, storage purge or user-account change was used.

## Backup and verified restoration

Protected backup directory, outside Git and public/storage roots:

`C:/Users/lenovo/.codex/backups/lpka-cleanup-20261020/lpka-20261019T232335Z-5ed935f5f7fa`

The generation name uses UTC; creation occurred on 20 October in WIB. It was created through the existing `ManagedBackup` service. Existing backup retention was effectively disabled for this operation to avoid purging older generations.

| Evidence | Result |
| --- | --- |
| SQL dump | `database.sql`, 158,558 bytes, nonempty |
| SQL SHA-256 | `793a74bc89863922eba88aa28443ad5102990666ecfdfb8f91a30f00ac2848a6` |
| Database contents | 60 tables / 523 rows, including the backup-start audit event |
| Uploaded bytes | 20 files across six physical storage domains; all retained versions included |
| Manifest and file checksums | Verified, including a second verification after rehearsal/tests |
| Isolated restored database | `lpka_restore_cleanup_20261020_23de7c59` |
| Restore checks | Exact table/schema/row hashes; foreign keys; upload inventories and references passed |
| Reference audit | 11 submission references, one report-file reference, six public-media references; zero missing/invalid/size-mismatched references |
| Existing unreferenced media | Two files retained and backed up; no orphan cleanup |
| Working database/files during restore | Preserved |

Operator evidence and Laravel-bootstrapped helpers are retained in the protected `preflight-evidence` directory beside the generation. They contain the exact candidate plan, inventory, connection checks, restore verification and preservation results. They are not application endpoints or automatic cleanup jobs. `dry-run.php` refuses a working-database target and always rolls its isolated transaction back.

## Candidate classification — subsequently confirmed by owner

At preparation time only ID 9 was explicitly titled “Ujicoba”; short/random titles alone were not accepted as proof. Some attachments have institutional document names. The owner subsequently confirmed that the displayed submissions were trials and instructed their removal, authorizing the exact ID 1–12 scope presented in the confirmation request. Independent public content and report archives were not included.

| Submission IDs | Title | Service code | Current status |
| --- | --- | --- | --- |
| 1 | SDAJLS | ALUMNI | COMPLETED |
| 2 | SDAJLS | ALUMNI | IN_REVIEW |
| 3, 4, 5, 6 | n | ALUMNI | DRAFT |
| 7 | n | ALUMNI | REJECTED |
| 8 | n | ALUMNI | IN_REVIEW |
| 9 | Ujicoba | LPJ01 | IN_REVIEW |
| 10 | fa | INKUB | REJECTED |
| 11 | JUOAFUA | PROP | IN_REVIEW |
| 12 | dfsd | PROP | IN_REVIEW |

`LPJ01` is actually the existing CORRESPONDENCE profile, not the new linked LPJ service. Its one letter-detail row and one disposition belong to submission 9. PROP IDs 11/12 are historical proposals without H+7 enrollment. The live `proposal_follow_ups` table is empty; no historical enrollment or deadline is created by cleanup.

All seven accounts are retained. Some reviewer account names include “(Uji)”, but these accounts currently support configured workflows. The student accounts are not conclusively dummy accounts. In particular, the existing inactive student is not reactivated. No password, role, permission or user division is changed.

## Approved counts — dry-run and actual execution matched

The owner confirmed **all submission IDs 1–12** as test records. The proposed-removal column below equals the actual deleted count, and all expected-after counts were verified after commit.

| Table | Before | Proposed removal | Expected after |
| --- | ---: | ---: | ---: |
| submissions | 12 | 12 | 0 |
| submission_histories | 49 | 49 | 0 |
| submission_approvals | 11 | 11 | 0 |
| submission_comments | 6 | 6 | 0 |
| submission_revision_requirements | 1 | 1 | 0 |
| submission_files | 11 | 11 | 0 |
| letter_details | 1 | 1 | 0 |
| letter_dispositions | 1 | 1 | 0 |
| notifications | 28 | 28 | 0 |
| administrative_document_entries | 0 | 0 | 0 |
| submission_output_files | 0 | 0 | 0 |
| proposal_follow_ups | 0 | 0 | 0 |
| **Total** | **120** | **120** | **0** |

Notifications were individually matched by the existing `SubmissionWorkflowNotification` type and selected `data.submission_id`; this is not an unrestricted notification deletion. All three queued jobs are AI knowledge-source indexing jobs and remain untouched.

**Physical file deletions proposed: zero.** The 11 submission-file metadata rows would be removed with the selected submissions, but their private source bytes remain in place as well as in the verified backup. They have no remaining application download record after cleanup. This deliberately retains potentially genuine documents rather than purging storage. Removing retained orphan bytes is outside this approval scope.

The existing public agenda has no source-submission reference and remains. The independently uploaded report titled `UJICOBA`, its retained file/version, CMS content, news, ORMAWA, public media, questionnaires, knowledge data and audit logs remain outside this submission cleanup. Internal-task and outgoing-archive tables are empty and require no deletion.

## Rehearsal and preservation evidence

The exact candidate cleanup was exercised through Laravel Query Builder on the verified isolated restore, inside a transaction that was **always rolled back**. Roots were locked; revisions and archive links were handled before approvals/files; dispositions before letter details; all dependent rows before submissions. No model business-action endpoint was weakened to permit history deletion.

- Simulated removal: exactly 120 rows; zero submissions and selected notifications remained inside the transaction.
- All foreign keys passed while the simulated empty state was in effect.
- Unaffected table hashes and every affected table's schema/count expectations passed.
- Repeating the same selected operations inside the transaction removed zero further rows.
- Rollback restored all 60 isolated tables to their exact initial snapshots.
- Working database snapshots were unchanged by rehearsal.
- Final working checks: all 56 non-runtime/non-audit table snapshots match the backup; the original audit prefix is unchanged. Backup/restore appended three legitimate audit events (127 → 130), which are retained. Cache/session tables are runtime state and are not treated as business-data deletions.
- All 20 source files still match the backup inventories byte-for-byte.

| Retained configuration | Verified count/state |
| --- | --- |
| Users | 7 |
| Super Admin ID 1 | Active, verified, application access allowed; recognized password hash and `manage-services` capability retained |
| Roles / permissions | 4 / 18 |
| User-role / role-permission links | 7 / 32 |
| Divisions | 3 |
| Services / requirements / workflow steps | 10 / 16 / 21 |
| Proposal–LPJ configuration | Existing opt-in configuration and linked LPJ service preserved |
| Working submissions | Before cleanup: 12; after confirmed cleanup: **0** |

Credential-based interactive login was not performed or claimed. No password reset or production-like user mutation was necessary.

## Relevant tests before confirmation

Herd PHP 8.4, isolated default SQLite `:memory:` environment:

```text
php -d memory_limit=512M artisan test --compact
  tests/Feature/Submissions/ProposalLpjTest.php
  tests/Feature/ServiceMaster/ServiceMasterTest.php
  tests/Feature/Dashboards/RoleDashboardTest.php
  tests/Feature/Foundation/AuthorizationTest.php
  tests/Feature/Auth/AuthenticationTest.php
```

Passed: **109 tests, 615 assertions, 33.650 seconds**. Coverage includes isolated new submissions, Proposal–LPJ H+7 deadline/upload/authorization behavior, services, role dashboards and authentication. No test submissions were inserted into the working database. `git diff --check` passed. No frontend/application code was changed, so a frontend rebuild or full-suite rerun was not needed for this preparation.

These were pre-cleanup results. The same isolated suite was rerun after cleanup: **109 passed, 615 assertions, 39.171 seconds**. No working test data was recreated. Browser login and a human intake journey remain manual checks.

## Final execution and verification

- Local environment, actual database/server identity, verified backup and unchanged candidate/business snapshots were checked again. New records or changed dependencies would have stopped execution.
- Maintenance mode protected the operation and was released in `finally`; the application is online afterward.
- A single transaction deleted exactly **120 rows**, in the rehearsed foreign-key order: 12 submissions, 49 histories, 11 approvals, six comments, one revision requirement, 11 file metadata rows, one letter detail, one disposition and 28 matched notifications.
- All submission statuses, workflow queue and total submission dashboard metrics are now **0**. Notifications and Proposal–LPJ follow-ups are **0**.
- Foreign keys passed before commit. Unaffected tables matched their immediate pre-cleanup row/schema hashes, including all users, permissions, services, CMS and all 130 audit logs. All source-file inventories remained unchanged. Repeating the same selected deletion operations inside the transaction removed zero additional rows.
- Super Admin ID 1 remains active, verified and authorized. Total services **10**, active services **9**, users **7**, requirements **16**, workflow steps **21**; these intentional configuration/user metrics are not reset to zero.
- The actual local Super Admin dashboard query returned all-zero submission metrics. Its Blade view rendered successfully against the emptied working database using an in-memory authenticated context; no password, persisted login or user record was changed. The check generated **zero new Laravel ERROR entries**. This is a server-render check, not interactive browser QA.
- Relevant post-cleanup tests passed as above, including isolated new submission and Proposal–LPJ H+7 journeys. `git diff --check` passed. No new application code, migration, seeder, permissions or dependencies were added.
- Execution receipt, per-table after counts and dashboard evidence are stored outside Git under the protected `preflight-evidence` directory. No additional backup, uploaded-byte deletion, commit, push or merge was performed.

## Restore procedure

Keep the entire generation, including `database.sql`, manifests and `files/`. Do not replace it with the evidence directory. Existing restore verification already proved that the dump is importable and uploads match their references.

To repeat verification, pause/drain writers and set process-local backup configuration without editing `.env`:

```powershell
$env:BACKUP_DESTINATION='C:/Users/lenovo/.codex/backups/lpka-cleanup-20261020'
$env:BACKUP_MYSQL='C:/Program Files/MySQL/MySQL Server 8.0/bin/mysql.exe'
php artisan lpka:backup-restore-check lpka-20261019T232335Z-5ed935f5f7fa --database=lpka_restore_cleanup_recovery_20261020 --quiesced
```

The target must be a **new**, nonexistent `lpka_restore_...` database. The command refuses to overwrite an existing target, compares restored schema/rows/checksums/FKs and restores copies of uploaded bytes into a separate protected rehearsal directory. It does not cut the application over or overwrite live storage.

If actual rollback becomes necessary, first stop application writers and retain a new snapshot of the then-current database. Restore into a new isolated target, verify it, then explicitly authorize an operator-controlled connection cutover or reviewed selected-row recovery. A whole-database cutover also reverts legitimate changes after this snapshot; do not perform it automatically. No uploaded-byte replacement is needed for the proposed cleanup because source files are retained.

## Handoff

The owner's section-4 confirmation was obtained and the approved scope is complete. Refresh the dashboard to see zero submission metrics. Total/active service and registered-user metrics retain their real configuration counts. Future submissions can be created normally; no test submissions were recreated automatically. The independently uploaded `UJICOBA` report remains because it is not a submission-derived archive. Retained private source bytes and the pre-existing verified backup were not purged. Any later storage purge or unrelated content cleanup requires its own exact scope.

## Follow-up — four confirmed trial submissions, 22 October 2026

The owner requested removal of the four submissions shown in the current dashboard. The existing preference against an additional backup was retained. This cleanup creates no new database/file backup and does not imply that the 20 October backup contains these later records.

Preflight confirmed Laravel `local`, configured and actual MySQL `lpka_umtas`, loopback host, and the MySQL server hostname matching this development computer. No credential was printed or changed. The existing dirty `qa/v1` tree was retained. No queue/scheduler worker was observed. There were exactly four submissions, all within the approved scope: Proposal IDs **13, 15, 16** and the linked LPJ ID **14**. Their statuses were APPROVED, COMPLETED, and two REVISION_REQUIRED, matching the displayed counters. No other submissions or drafts were included.

All reverse foreign keys were checked, including composite file/archive references. There was no public-agenda reference to these submissions. The existing independent agenda, report archive, internal-task domain, achievement module, CMS, contact settings, master data, queued AI indexing jobs and institutional audit logs were outside the deletion scope.

A Laravel Query Builder dry-run deleted the exact scoped rows inside a transaction, verified zero actual dashboard metrics, surviving row hashes and file checksums, proved repeated scoped deletes removed nothing more, then rolled back. Rollback restored every original non-runtime table hash. Execution rechecked the exact plan, original row hashes and file inventories; changed state would have stopped it. The actual transaction ran during a short maintenance window, following foreign-key order, with maintenance released afterward.

| Table | Deleted | After |
| --- | ---: | ---: |
| `submissions` | 4 | 0 |
| `submission_histories` | 38 | 0 |
| `submission_approvals` | 8 | 0 |
| `submission_comments` | 7 | 0 |
| `submission_revision_requirements` | 2 | 0 |
| `submission_files` metadata | 7 | 0 |
| `submission_reviews` | 4 | 0 |
| `submission_pdf_annotations` | 8 | 0 |
| `submission_admin_follow_ups` | 4 | 0 |
| `proposal_follow_ups` | 3 | 0 |
| `administrative_document_entries` derived from selected submissions | 3 | 0 |
| Matched `SubmissionWorkflowNotification` rows | 27 | 0 |
| **Total** | **115** | **0** |

Review drafts, output files, letter details and dispositions were already empty and had no deletions. No foreign-key disabling, truncation, ID/sequence reset, migration, seeder, permission change or application-code change occurred. Model immutability/business guards were not weakened; this was an explicitly authorized one-off development-data deletion, not a new application deletion endpoint.

All **53 unaffected non-runtime tables** retained their exact row hashes, including **217 audit logs**. Existing **8 users**, **8 services**, **13 requirements**, **19 workflow steps**, **4 roles**, **18 permissions** and their assignments/configuration were preserved. Super Admin ID 1 remains active, verified and authorized. All **27 physical files** across the authoritative storage roots retained their sizes/checksums; seven removed submission-file metadata rows have no remaining application download records, but their source bytes were retained. No storage purge was performed.

The actual working `DashboardQuery` returned total/submitted/in_review/in_process/revision_required/completed/rejected/queue all **0** after commit. Notifications and Proposal–LPJ follow-ups are also **0**. No new test submission was inserted into the working database. Server-render/query and HTTP checks do not claim interactive browser login/visual QA.

Execution evidence outside Git: `%TEMP%/lpka-cleanup-four-20261022-dry-run.json` and `%TEMP%/lpka-cleanup-four-20261022-execute.json`. These contain scoped IDs, counts, row hashes and retained-file checksums; they are validation receipts rather than a new restorable database backup. Only this documentation is modified in the repository for the cleanup; no commit, push or merge.

Post-cleanup verification passed: the working dashboard rendered successfully against the actual emptied database in an in-memory authenticated context (no persisted login/account change); all dashboard submission metrics remained zero. Homepage HTTP returned **200** and maintenance mode was released. A second row-hash/file-checksum comparison passed after rendering. There are **8 services / 7 active services / 8 users**, unchanged by this cleanup.

Relevant tests ran only in isolated SQLite `:memory:`: Proposal–LPJ H+7, Proposal V5 review/routing, role dashboards, authorization, authentication and service master. **PASS: 146 tests, zero failures, 916 assertions, 148.200 seconds.** Tests did not recreate working submissions. `git diff --check` passed after this documentation update. No PHP/frontend application source changed, so a build, migration, seeder, new permission or unrelated full-suite rerun was not necessary. Refresh the dashboard to discard any page cached by browser navigation.
