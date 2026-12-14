# Revision V2 — Functional implementation

**Latest handoff: V2 follow-up on 9 October 2026, baseline revision/v2 at 21ccf42.** The original V2 report below remains historical. The follow-up section at the end records unified service management, institution-level correspondence, upload handling, media recovery, final SQLite/MySQL results and remaining configuration/QA. No commit, merge or push was performed.

Baseline: revision/v1 at **66af900**, with R6 committed and a clean initial working tree. Branch **revision/v2** was created from that baseline. Phase 1–10 and Revision V1 R0–R6 are preserved. The task implements V2-01 through V2-10 and stops before V3, release and Final UI/UX Polish. No automatic commit, merge or push is authorized or performed.

**IMPLEMENTED / VERIFIED:** functional V2 code and automated SQLite/MySQL regressions. **REQUIRES CONFIGURATION:** live LPJ/SK/correspondence division, LPJ/SK final-workflow choice and SK applicant requirement. **REQUIRES MANUAL QA:** interactive browser/device checks. These institutional choices were requested during execution and remained unanswered; the user explicitly permits documenting administrator configuration instead of inventing it.

## Execution status

| Chunk | Status | Evidence / remaining work |
| --- | --- | --- |
| V2-CHUNK-0 | COMPLETE | Architecture/data audit, verified pre-change backup, isolated restore and migration rehearsal. |
| V2-CHUNK-1 | IMPLEMENTED / REQUIRES CONFIGURATION | Navigation/catalogue/tracking/setup/external CTA verified. Live LPJ/SK/surat records await institutional choices. |
| V2-CHUNK-2 | COMPLETE | Scoped agenda/report management; focused suite 131 tests, 836 assertions. |
| V2-CHUNK-3 | COMPLETE | Configurable final authority; focused suite 178 tests, 1,150 assertions. |
| V2-CHUNK-4 | COMPLETE | Targeted tasks, private versions, human approval, explicit physical handover, archive and notifications verified on both databases. |
| V2-CHUNK-5 | COMPLETE | SQLite/MySQL/Pint/PHPStan/build, routes, additive migrations, preservation and both pre/post-V2 restores verified. Manual QA and institutional service configuration remain explicitly pending. |

Chunk 1 is not marked fully operational while its live profile choices are absent. All independent implementation and verification continues in this task.

## Audit findings and architecture reused

The working database contained eight INTERNAL/STANDARD services: PROP, PINJAM, PKM, PREST, P2MW, INKUB, KONSEL and ALUMNI. PINJAM and PREST were unique actual records, verified before changing them. LPJ, ORMAWA_SK and CORRESPONDENCE service records did not exist. Therefore R5 correctly displayed “Layanan Kirim Surat belum tersedia”; it had no valid operational correspondence configuration.

Eight historical alumni submissions, seven users, four roles and eighteen permissions were present. There were no submission file versions; one existing media file existed across the six authoritative physical storage domains. Two pending queue jobs were retained. No active queue/scheduler worker was observed for the quiesced backup.

The implementation reuses:

- R1 service submission methods, safe external URLs and Super Admin service master.
- R3 profiles, LPJ metadata, ORMAWA validation, document requirements, issued SK files and the administrative archive.
- R5 guest/authenticated generic letter intake, distinct receipt secret, safe tracking projections, inbox, classification and disposition.
- Phase 4 configurable workflow steps, historical approval decisions, division policies, submission history and applicant status.
- R4 calendar, categories, WIB display/UTC storage, private attachment versions and separate publication review.
- Phase 8 uploaded report archives, metadata, versions, file validation and private downloads.
- Existing database notifications, safe audit recorder, policies, CSRF, private response middleware, throttles and R6 recovery foundation.

No second submission, correspondence, calendar, approval, report archive or notification engine was created. Manually uploaded head reports remain separate from completed student LPJ.

## Public navigation, service catalogue and tracking

**V2-01/02/03:** the shared desktop/mobile Layanan dropdown now contains Ajukan Layanan, Cek Status, Panduan and FAQ. Separate Kirim Surat/Cek Status Surat entries were removed; the underlying routes and features remain compatible.

Ajukan Layanan lists database-driven available services. Readiness checks active service/division, safe external URL, strict LPJ/correspondence single-PDF configuration, unique guest/nonconfidential/no-workflow correspondence availability, and ordinary workflow configuration. Unready services display information instead of an intake CTA. A ready CORRESPONDENCE service opens the existing R5 form, preserving its receipt secret and generic submission domain.

Cek Status provides two labelled modes: Status Pengajuan Layanan and Status Surat Masuk. The existing ordinary tracking GET is now also accessible to authenticated users. Its POST retains identity verification, guest-only record queries and rate limiting; students can use the existing own-submission dashboard link. The letter mode retains its separate receipt secret and limiter. Old URLs and tracking codes remain valid. Public results do not expose contacts, private documents, internal comments, disposition notes, staff workflow details or private account data. Tracking uses private/no-store headers.

**V2-04/06:** safe idempotent setup uses the audited unique codes PINJAM and PREST. Duplicate-name ambiguity, incompatible profiles or new-profile code/slug collisions stop the transaction. PINJAM is deactivated without deleting history. PREST uses the existing EXTERNAL_LINK method, editable URL, and new nullable external_cta_label. The CTA is **Isi Formulir Prestasi**, with target="_blank" and rel="noopener noreferrer". Existing safe URL validation and internal-intake rejection remain. Repeated setup preserves an administrator-edited external configuration.

Exact supplied URL:

https://docs.google.com/forms/d/e/1FAIpQLSei6hfulQGRBz4GstvPpdnngGIaMJ5d48oUYEvT4cluh3CfSQ/viewform?usp=sharing&ouid=109741266728685838338

No Google Forms response integration or internal Prestasi form was added.

## LPJ, SK and correspondence operational setup

**V2-05:** SetupRevisionV2ServicesAction, an authorized Super Admin screen at **/dashboard/layanan/operasional-v2**, and **lpka:services-setup-v2** create missing profiles through existing service master models. Master Layanan links to the setup screen. Intake controllers do not detect profiles through names or fixed IDs.

| Profile | Explicit institutional choices | Implemented intake |
| --- | --- | --- |
| LPJ | Active owning division; Admin → Kepala Bagian or Admin → Kepala Bagian → Kepala LPKA | Nama kegiatan, tanggal kegiatan, pengaju, optional ORMAWA, exactly one required PDF up to 20 MB. No additional financial/documentation/supporting uploads. |
| ORMAWA_SK | Active owning division, final workflow and applicant document requirement name | Required active ORMAWA, configurable applicant documents, existing private final SK output/release. |
| CORRESPONDENCE | Active owning division | Existing generic guest/authenticated form, exactly one PDF up to 20 MB, receipt secret, classification/disposition. No automatic head approval. |

The SK starter requirement is one required PDF and remains editable through existing requirements management. An intended active ORMAWA master record must exist before a student can submit SK.

The command accepts --actor, --lpj-division, --lpj-workflow=division|head, --sk-division, --sk-workflow=division|head, --sk-requirement and --correspondence-division. The actor must be an active verified authorized Super Admin; changes are attributed to that actor. Omitted choices defer creation and report missing configuration. Repeated execution preserves existing profile rows, workflows, requirements, names and inactive states. Existing incomplete records can be repaired through Master Layanan.

PMB selections in automated tests are fixtures, not live institutional policy. The live command was run as actor 1 **without** unspecified choices. It applied PINJAM/PREST safely and reported LPJ/SK/surat as requiring configuration. No new operational profiles were assigned to a division without authorization.

## Scoped agenda and internal reports

**V2-07/08:** existing policies, actions and scoped selectors now permit head management. The record and proposed scope are authorized again under mutation locks, including direct actions and replacement uploads.

| Actor | Agenda management | Active PUBLIC publication | Uploaded internal reports |
| --- | --- | --- | --- |
| Guest / mahasiswa | Public reads only | Denied | Denied |
| Kepala Bagian | Own active division, including drafts; foreign/null scope denied | Denied | Own division, with existing upload/read capabilities |
| Kepala LPKA | Institution-level null-division agenda; authorized broader internal reads | Denied under preserved publication boundary | Institution-level management; existing authorized institution-wide reads |
| Super Admin | Existing administrative management | Existing administrative publication authority | Existing administration |

Creation does not confer public publication. Heads manage INTERNAL content or PUBLIC drafts; active PUBLIC content and public attachment release retain Super Admin review. An authorized head's file-only replacement of a published agenda stores a new private version and resets attachment publication. WIB calendar behavior, categories, retained files and audit remain. This conservative publication assumption preserves R4's review boundary.

Head reports use Phase 8 report_archives, private storage, title/year/period/division/description, retained original/random filename metadata, versions and audits. Kepala LPKA manages institution-level metadata, rather than division-owned records. Foreign division filters, reassignment and direct version IDs cannot widen access. Report types, audit access and confidential aggregate safeguards retain existing restrictions.

There is no new role or permission. RevisionV2PermissionSeeder adds only the existing upload-report-archive capability to the existing Kepala LPKA role, preserves all other grants/revocations, audits once and clears permission cache. RolePermissionSeeder includes that approved grant for fresh installations. The live deployment uses the narrow V2 seeder instead of rerunning the broad sync.

## Configurable workflow and final authority

**V2-09** primarily uses existing configuration. Admin → Kepala Bagian completes after the division's final authorized decision. With an additional Kepala LPKA step, the division decision leaves the submission IN_REVIEW until the authorized head decides. General letters retain classification/disposition/administrative completion rather than acquiring an automatic head step.

The actual code defect fixed is direct ordinary completion authority. CompleteSubmissionAction now requires a transaction, re-locks fresh state, authorizes visibility, checks the actual last configured step and recorded decision, verifies final actor/capability/role/division, and requires APPROVED with no current step. A direct Super Admin action cannot bypass the final institutional decision. Explicit reordering ensures existing ascending relationship order does not accidentally select the first step/decision.

In-progress/historical workflow role/order/delete guards are preserved. Decisions and workflow snapshots are not silently rewritten. Premature issued SK output remains denied; final output/release and applicant status reuse R3. R5 completion retains its separate authorization. Phase 10 AI remains assistive-only.

## Internal assignments, documents and physical handover

**V2-10** adds a minimal internal staff task domain rather than treating a staff instruction as a student service request.

One active verified Kepala LPKA with existing view-submission and approve-head-submission capabilities selects one active verified Super Admin with view-submission and verify-submission. Students/division-head mixed roles are denied; staff who also hold Kepala LPKA are excluded from recipients to preserve separation of preparation and approval. Only the issuing head and selected administrator can list/read/download/act on that task. Another Super Admin or another head cannot gain access through generic permissions, guessed IDs, notifications or archive filters.

Lifecycle: **ASSIGNED → IN_PROGRESS → SUBMITTED_FOR_REVIEW → APPROVED → DELIVERED → COMPLETED**. Revision loop: **SUBMITTED_FOR_REVIEW → REVISION_REQUIRED → new PDF version → SUBMITTED_FOR_REVIEW**.

1. The issuer records title/instructions, selected assignee, destination office, optional deadline and optional private instruction PDF.
2. The assignee explicitly starts work, uploads private draft versions and submits the current draft.
3. The issuer requests revision with a required reason or approves the exact submitted version. Resubmission after revision requires a new version.
4. Approval fixes approved file ID/time; draft replacement after approval is denied.
5. The administrator personally delivers the physical document to ADUM or the named office and explicitly records delivery time in WIB, optional note and optional PDF proof. UTC is stored; delivery cannot precede approval or be in the future.
6. DELIVERED requires a separate completion action. Completion indexes the outgoing document transactionally.

**Approval does not mean delivery.** The website records a staff attestation and cannot independently prove physical handover. ADUM has no role/login/dashboard/API, automatic email or electronic delivery.

Files reuse the private submissions disk with randomized internal-tasks/{task-id}/ paths. Normalized original filenames remain metadata. Existing PDF MIME/extension/signature validation applies up to 20 MB. Size and SHA-256 are stored and checked before review, approval, delivery, completion and download. All previous versions remain available to authorized task actors. Approved identity is immutable in normal application operations.

A portable generated nullable current-kind value and unique constraint permit at most one current version per task/kind. Composite foreign keys ensure review/approved/history/archive file references belong to the same task. Locked actions control state; ordinary model update/delete of task state, versions, histories and outgoing entries is rejected.

## Outgoing archive, notifications and audit

The old R3 administrative_document_entries requires a submission foreign key and exclusive submission-file source check. Weakening that model or inserting a fake student submission would corrupt the historical architecture. The minimal outgoing_document_entries reference index therefore extends the **same administrative archive screen** with SURAT_KELUAR. It displays title, source task, exact approved PDF, destination, responsible staff, delivery and completion. Bytes are not copied. Scope follows the exact issuer/assignee policy; legacy submission archive constraints are unchanged.

Existing database notifications cover assignment, review submission, revision, approval, delivery and completion. They contain generic messages and task ID rather than private titles/instructions/filenames/notes. Opening an owned notification rechecks current task permission before marking read or redirecting; arbitrary stored URLs are not trusted. Email/WhatsApp delivery is not claimed.

Registered safe audits cover task assignment/start/upload/submit/revision/approve/deliver/complete/download, outgoing indexing and the one permission grant. Metadata uses existing allowlists (safe version/size/registered role); private task notes remain in authorized history.

Transactions couple state/current markers, history, audit, database notifications and outgoing reference. Failed audited writes roll back and remove new bytes while retaining older versions/current flags. Unexpected task write/download failures return controlled responses and log only exception class names.

Authentication, verified email, CSRF, existing write throttles, validated Form Requests, scoped queries, policy/action checks, private/no-store/noindex headers and authorized downloads apply. There is no public task/file/archive route.

## Additive schema, deployment and routes

Already-run migrations were not edited. New migrations:

- **2026_10_09_000001_add_external_cta_label_to_service_types.php**: nullable CTA string, maximum 100 characters; existing null labels use the normal fallback.
- **2026_10_09_000002_create_internal_task_tables.php**: four new tables, ownership/current-version constraints and issuer/assignee/status indexes.

| Table | Stored data |
| --- | --- |
| internal_tasks | Issuer/assignee, title/instructions, destination, optional deadline, lifecycle, review/approved file IDs, approval/delivery/completion times and handover note. |
| internal_task_file_versions | Task/kind, uploader, normalized/random names, private path, MIME/size/SHA-256, version and current marker. |
| internal_task_histories | Immutable operation, actor, from/to state, private notes, task-owned optional file and creation time. |
| outgoing_document_entries | Unique completed source task and exact approved file reference; creation time. Display metadata uses retained task relationships. |

Issuer/assignee deletion is restrictive. Uploader/history actor may become null while records remain. No task/version/archive cascade deletion is introduced.

Both migrations passed on the isolated historical restore first (batch 17), then succeeded on working MySQL (batch 17). RevisionV2PermissionSeeder and lpka:services-setup-v2 --actor=1 succeeded on both; live profile choices were omitted. No migrate:fresh, historical truncation, broad permission sync or old migration edit occurred.

| Method | New path | Name |
| --- | --- | --- |
| GET / POST | /dashboard/layanan/operasional-v2 | services.operational-setup / .store |
| GET | /dashboard/penugasan | internal-tasks.index |
| GET | /dashboard/penugasan/buat | internal-tasks.create |
| POST | /dashboard/penugasan | internal-tasks.store |
| GET | /dashboard/penugasan/dokumen/{file} | internal-tasks.files.download |
| GET | /dashboard/penugasan/{task} | internal-tasks.show |
| POST | /dashboard/penugasan/{task}/{operation} | internal-tasks.transition |

Operations are limited to start/upload/submit/revision/approve/deliver/complete. No generic client status update, reassign/delete/history edit endpoint exists. Old intake/tracking/workflow/report/archive routes are retained.

## Tests and final verification

Four new V2 files add **34 cases**:

| File | Cases | Coverage |
| --- | --- | --- |
| PublicServicesTest | 6 | Setup UI/authorization/idempotence, missing choices, exact editable external CTA, retired history, unified tracking, unready intake. |
| HeadManagementTest | 5 | Own/institution agenda/report management, replacement, foreign reassignment/publication denial, narrow grant preserving revoked permissions. |
| WorkflowAuthorityTest | 2 | Real LPJ/SK submission-to-final-decision journeys; optional head step, preserved decisions/files, foreign/premature/direct completion denial. |
| InternalTasksTest | 21 | Exact recipient/issuer isolation, notifications, invalid/mixed/unverified actors, injection/immutability, full revision/approval/delivery/archive journey, stale transitions, current/owner constraints, rollback preserving old bytes, tampering, backup references and PDF boundaries. |

Earlier read-only agenda/report expectations were updated only for approved V2 scope; foreign/student/publication denials remain. Existing ready-service CTA fixtures now include an actual workflow. No assertion was removed to hide a failure, and no test was deleted, skipped, disabled or moved away from SQLite.

Focused results: public channels/navigation **48 tests / 359 assertions / 18.992 s**; agenda/reports **131 / 836 / 21.554 s**; configured workflows/intake **178 / 1,150 / 30.251 s**; V2 plus backup foundation **89 / 634 / 19.740 s**.

The first full SQLite run passed 859/861. Two old public CTA fixtures lacked the workflow now required for a ready intake; adding explicit fixture workflow retained their original assertions. The final rerun passed. Earlier tracking data, fixture seeding and last-step ordering issues were corrected and verified.

| Final check | Result |
| --- | --- |
| Full default SQLite php artisan test --compact -d memory_limit=512M | **PASS: 861 tests, zero failed, 5,218 assertions, 121.204 seconds.** SQLite unchanged. |
| Guarded isolated MySQL V1 + V2 suite | **PASS: 414 tests, zero failed, 2,679 assertions, 144.656 seconds.** |
| php vendor/bin/pint --test | PASS |
| php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress | PASS, zero errors; no new ignores/baseline. |
| npm.cmd run build | PASS, 22 modules, 4.97 seconds. Existing optional Fontaine notice is non-blocking. |
| php artisan route:list --json | PASS: 198 routes, eight new routes, no duplicate names; authenticated/verified task routes and write throttles confirmed. |
| php artisan migrate:status | PASS: all 32 migrations Ran; both V2 migrations in batch 17. |
| git diff --check / status / untracked review | PASS: 43 modified tracked files, 37 new files, no deletions or staged changes; branch revision/v2 remains at baseline 66af900. |

Tests ran sequentially without competing fake-storage processes. Build ran after tests. Herd PHP 8.4 and a 512 MB child test limit were used. MySQL guard asserted configured and actual SELECT DATABASE() equal **lpka_umtas_testing** before RefreshDatabase tests. No test reset targeted working or restored historical data. npm.cmd runs the normal build script despite the npm.ps1 PowerShell restriction.

## Backup, restore and data preservation

The pre-change verified R6 generation **lpka-20261009T013650Z-763d1de87b8f** contains 55 tables and six physical upload domains. A new isolated **lpka_restore_v2_baseline_20261009_0136** restore verified 317 rows, schema, foreign keys, retained bytes and references; working data/files remained unchanged. Both V2 migrations and the no-choice setup were then rehearsed there.

A protected pre-change snapshot outside Git at C:/Users/lenovo/.codex/backups/lpka-v2-preservation-20261009/baseline.json recorded 55 tables / 319 rows, including subsequent backup/restore audits. It contains raw length-delimited row hashes, schema hashes, old service values, old audit maximum ID and size/SHA-256 upload inventories.

Working-database preservation passed:

- **49 unchanged historical/master tables** match row counts and raw hashes; every old table remains. New schema has 59 tables.
- All eight submissions, existing requirements/workflows/decisions/history/users/roles/permissions and the one uploaded file remain unchanged.
- Eight existing service rows retain their original fields except approved PINJAM deactivation and PREST external configuration/CTA.
- Prior audit rows match their original hash; new events are append-only.
- Exactly two migration rows and one existing role-permission grant were added.
- Four task tables remain empty in live development; no test task/submission/organization fixture was inserted there.
- Cache/sessions are recorded separately as runtime data. Cache remained 47 rows but its permission values changed; session count changed from 2 to 1 during runtime/authentication activity. Their schemas remain unchanged. This is not counted as historical business-data preservation.

Post-V2 verified generation **lpka-20261009T024109Z-ce485ca20683** contains 59 tables and six physical domains. Restore into new isolated **lpka_restore_v2_final_20261009_0700** verified **325 rows**, schema, foreign keys, file inventories and references; live data/files remained unchanged. The pre-V2 generation was also restored again using the final V2 code into **lpka_restore_v2_old_20261009_0815**: **55 tables / 317 rows**, confirming backward recovery compatibility.

The final preservation check after recovery rehearsals passed, with seven appended audit rows versus the protected baseline and the original audit prefix unchanged. All eight historical submissions and all stored upload bytes remain intact. The file-reference audit found zero missing, invalid or size-mismatched references in every domain. The one unreferenced existing media file was retained and included in the backup; no cleanup was attempted. Isolated restore databases/artifacts remain available for operator review rather than being deleted.

Backups remain outside Git with R6 OS ACL protection. New task file versions are authoritative references on the same private domain, including retained older versions. Pre-V2 backups without task tables remain compatible; a partial task schema fails closed. No orphan cleanup or uploaded-byte overwrite is performed.

## Manual QA checklist — REQUIRES MANUAL QA

Application: http://lpka-umtas.test. Use controlled nonconfidential QA data. Institution approves live profile choices before intake testing.

- **Guest:** desktop/mobile Layanan menu, catalogue, Kirim Surat one-PDF intake, receipt secret, both Cek Status modes with correct/incorrect credentials, old tracking URLs and exact Prestasi external link.
- **Mahasiswa:** LPJ title/date/applicant/optional ORMAWA and single PDF; SK active ORMAWA/configured documents and authorized final output; old own submissions; another student's file and internal comments/task/report denial.
- **Super Admin:** approve/apply setup fields and repeat safely; edit external URL/CTA; inspect retired PINJAM history; agenda publication review, report versions, incoming classification/disposition; selected task inbox/notification, PDF draft/revision; explicit physical delivery then completion/SURAT_KELUAR.
- **Each Kepala Bagian PMB/KWI/KAL:** own agenda drafts/internal content and report uploads/replacements; configured division decisions; foreign/null scopes, direct edit/download IDs and public publication bypass denial; no task access.
- **Kepala LPKA:** institutional agenda/report management and authorized cross-division reads; final service decision only at configured head step; select one admin, create assignment, review PDF, require revision, approve exact new version; verify approval has no delivery and completion is denied until staff records handover; inspect completed archive.
- **Multiple admins/heads:** a nonrecipient/nonissuer cannot see list/detail/files/archive or another user's notification; revoke capability/disable account and retest.
- **Usability:** narrow viewport tables/forms, labels/errors, keyboard navigation, tracking tabs, file controls, WIB dates and empty states.

Browser automation initialization failed with **failed to write kernel assets: The system cannot find the path specified. (os error 3)** through both CUA and the computer-use runtime. No interactive visual/device testing was executed or claimed. Rendered feature response checks do not replace it.

## Assumptions, limitations and deferred work

- Live LPJ/SK/surat ownership, workflow and SK requirement remain **REQUIRES CONFIGURATION**; setup UI/CLI is verified. No institutional choice was fabricated.
- Agenda public content/attachment review remains administrative; broader head publication authority requires an explicit later decision.
- PDFs are limited to 20 MB; signature/MIME checks are not a malware scan. Deployment PHP/web-server limits must permit that size.
- Physical delivery is explicit staff attestation. No ADUM account/API/electronic sending or AI decision exists.
- Task reassignment, delegation, cancellation/rejection state, deadline scheduler and retention/purge were not requested.
- Normal failures clean up bytes transactionally; abrupt termination can leave an orphan. R6 retains rather than deletes unreferenced files.
- Eloquent guards do not prevent privileged direct database edits. SHA-256 is integrity checking, not an institutional digital signature or external tamper-evident ledger.
- Sequential transitions and database constraints are tested; no concurrent stress/load test is claimed. Browser/mobile visual QA is pending.
- Offsite backups, encryption/key management and OS scheduler installation remain existing deployment responsibilities.
- Google OAuth, full Super Admin user/role UI, ADUM integration, AI generated letters/approval and Final UI/UX Polish are **DEFERRED** outside V2.

## File inventory and handoff

V2 creates **37 files** and modifies **43 existing files**. No existing file is deleted. V1 documentation remains a historical record. Exact paths are appended below from Git.

No .env, secrets, SQL dump, private PDF or temporary helper enters Git. Protected backups/preservation reports and test output remain outside the repository. Existing R6 temporary-helper cleanup blocked by approval review was not retried through another mechanism.

Proposed commit after review: **feat: implement revision v2 services and internal task workflows**.

Recommended handoff: institution selects the remaining service choices, Super Admin applies the setup and performs manual QA, then reviews the complete diff before any separately authorized commit/merge/release. Stop at V2. No Final UI/UX Polish, automatic commit, merge or push.


### Created files

- app/Actions/InternalTasks/CreateInternalTaskAction.php
- app/Actions/InternalTasks/TransitionInternalTaskAction.php
- app/Actions/Services/SetupRevisionV2ServicesAction.php
- app/Console/Commands/SetupRevisionV2ServicesCommand.php
- app/Enums/InternalTaskStatus.php
- app/Http/Controllers/InternalTasks/InternalTaskController.php
- app/Http/Controllers/ServiceMaster/OperationalServiceSetupController.php
- app/Http/Requests/InternalTasks/CreateInternalTaskRequest.php
- app/Http/Requests/InternalTasks/InternalTaskIndexRequest.php
- app/Http/Requests/InternalTasks/TransitionInternalTaskRequest.php
- app/Http/Requests/ServiceMaster/SetupRevisionV2ServicesRequest.php
- app/Models/InternalTask.php
- app/Models/InternalTaskFileVersion.php
- app/Models/InternalTaskHistory.php
- app/Models/OutgoingDocumentEntry.php
- app/Notifications/InternalTaskNotification.php
- app/Policies/InternalTaskFileVersionPolicy.php
- app/Policies/InternalTaskPolicy.php
- app/Services/InternalTasks/InternalTaskFiles.php
- app/Services/InternalTasks/InternalTaskInput.php
- app/Services/InternalTasks/InternalTaskQuery.php
- app/Services/PublicWebsite/ServiceIntakeAvailability.php
- database/migrations/2026_10_09_000001_add_external_cta_label_to_service_types.php
- database/migrations/2026_10_09_000002_create_internal_task_tables.php
- database/seeders/RevisionV2PermissionSeeder.php
- docs/REVISION_V2.md
- resources/views/administrative-archive/outgoing.blade.php
- resources/views/internal-tasks/create.blade.php
- resources/views/internal-tasks/index.blade.php
- resources/views/internal-tasks/show.blade.php
- resources/views/public/tracking-navigation.blade.php
- resources/views/service-master/operational-setup.blade.php
- routes/internal-tasks.php
- tests/Feature/RevisionV2/HeadManagementTest.php
- tests/Feature/RevisionV2/InternalTasksTest.php
- tests/Feature/RevisionV2/PublicServicesTest.php
- tests/Feature/RevisionV2/WorkflowAuthorityTest.php

### Modified files

- app/Actions/Agendas/PublishAgendaAttachmentAction.php
- app/Actions/Agendas/SaveAgendaAction.php
- app/Actions/Reporting/SaveReportArchiveAction.php
- app/Actions/Submissions/CompleteSubmissionAction.php
- app/Enums/AdministrativeDocumentKind.php
- app/Http/Controllers/AdministrativeArchive/AdministrativeArchiveController.php
- app/Http/Controllers/Agendas/AgendaController.php
- app/Http/Controllers/Notifications/NotificationController.php
- app/Http/Controllers/PublicWebsite/PublicWebsiteController.php
- app/Http/Controllers/Reporting/ReportArchiveController.php
- app/Http/Requests/AdministrativeArchive/ArchiveIndexRequest.php
- app/Http/Requests/Agendas/PublishAgendaAttachmentRequest.php
- app/Http/Requests/ServiceMaster/ServiceTypeRequest.php
- app/Models/AdministrativeDocumentEntry.php
- app/Models/ServiceType.php
- app/Policies/AgendaPolicy.php
- app/Policies/ReportArchivePolicy.php
- app/Providers/AppServiceProvider.php
- app/Services/Agendas/AgendaCalendarQuery.php
- app/Services/Audit/AuditRecorder.php
- app/Services/Backup/BackupFileReferences.php
- database/seeders/RolePermissionSeeder.php
- resources/views/administrative-archive/index.blade.php
- resources/views/agendas/form.blade.php
- resources/views/agendas/show.blade.php
- resources/views/layouts/app/sidebar.blade.php
- resources/views/notifications/index.blade.php
- resources/views/public/letter-tracking.blade.php
- resources/views/public/navigation.blade.php
- resources/views/public/service.blade.php
- resources/views/public/services.blade.php
- resources/views/reporting/archives/form.blade.php
- resources/views/service-master/index.blade.php
- resources/views/service-master/service-form.blade.php
- resources/views/submissions/guest-tracking.blade.php
- routes/service-master.php
- routes/submissions.php
- routes/web.php
- tests/Feature/PublicWebsite/PublicWebsiteTest.php
- tests/Feature/Reporting/ReportingArchivesTest.php
- tests/Feature/RevisionV1/AgendaTest.php
- tests/Feature/RevisionV1/FinalIntegrationTest.php
- tests/Feature/RevisionV1/ServiceChannelsTest.php

## V2 follow-up — unified service management, uploads and media

**IMPLEMENTED / VERIFIED:** all requested source changes and automated checks, including actual HTTP image bytes, private/public boundaries and a 13 MB PDF upload in isolated QA. **REQUIRES MANUAL CONFIGURATION:** Herd PHP limits, canonical APP_URL, approved LPJ/SK configuration, official descriptions and explicit ownership of the retained unassigned image. **REQUIRES MANUAL QA:** interactive browser/mobile review; both browser automation runtimes failed initialization. This follow-up stops at V2 and does not perform Final UI/UX Polish.

### Baseline and changes

The initial branch was revision/v2, clean at **21ccf42 — feat: implement revision v2 core modules**. Existing V1/V2 code, four roles, permission grants, generic submissions, configurable workflows, correspondence secrets, private file versions, issued SK, internal tasks, archives and audit history were inspected and preserved. The working database had 59 tables, nine services, eight historical submissions and two physical upload files. The user-created service **9 / LPJ01 / Laporan Kegiatan** actually used the CORRESPONDENCE profile; it was not an LPJ profile. This distinction is retained rather than silently changing the profile or creating a duplicate intake.

**Dashboard > Manajemen Layanan** is now the single service interface at /dashboard/layanan. Its list includes active, inactive and archived services, public visibility and readiness. Existing create/edit forms configure names, saved descriptions, division or LPKA ownership, INTERNAL/EXTERNAL_LINK, safe URL/CTA, form profile, document requirements and workflow. Operational LPJ/SK/correspondence setup is an expandable section on that same screen. The old operational GET redirects there; its POST remains compatible and returns there. Existing configured profiles link to their edit forms and are never overwritten by repeated setup.

The readiness report identifies disabled ownership/status, archived state, hidden public visibility, unsafe/missing external URLs, strict one-PDF requirements, missing workflow, missing required SK documents and missing/temporary descriptions. Technical readiness does not invent institutional approval steps or make a placeholder description official. Public visibility controls the catalogue, public detail, guest intake, correspondence intake and public AI knowledge sources; hidden services may still be offered in the authenticated student intake when otherwise available. No AI engine or decision behavior is added.

**Institution-level correspondence** uses nullable division_id on service_types and submissions. Null means LPKA ownership, not a wildcard division grant. Newly received letters retain that null snapshot; existing submissions retain their original division snapshots even when service ownership is edited. Confidential services and Kepala Bagian workflow steps require an actual division. Kepala Bagian authorization continues to use division_id and exact correspondence disposition recipients.

The unique existing CORRESPONDENCE service 9 was explicitly moved to institution ownership under an authorized actor and transaction after migration. Its name, code, slug and **one required PDF / 10 MB** configuration were preserved. It is ready, public, has no approval workflow, and the catalogue exposes **Kirim Surat** through the existing form. Its name can be corrected by the administrator in Manajemen Layanan; no duplicate SURAT record was manufactured. The application supports up to 20 MB, while this service's smaller existing limit remains authoritative and is supplied to the client guard.

Super Admin receives, verifies and classifies ordinary letters. An undisposed verified letter can now be processed, explicitly handled and completed administratively. Its handling timestamp/note is retained, and private notes remain in authorized history. Disposition to a Kepala Bagian/Kepala LPKA remains optional. Once disposed, only the exact active authorized recipient processes/handles it; Super Admin cannot bypass that recipient's handling to complete it. Re-disposition resets the current processing marker and retains earlier records/notes. Guest/authenticated intake, one private PDF, receipt hash/secret, safe tracking, notifications and audit remain. No automatic Kepala LPKA approval was introduced.

LPJ and ORMAWA_SK use the existing R3 intake, metadata, workflow and issuance engines. All settings are editable centrally. LPJ retains activity name/date/applicant, optional ORMAWA and one required PDF; SK retains required active ORMAWA, configurable applicant documents, configured decisions and authorized output. No live LPJ/SK service or final-workflow choice was fabricated. Administrators may select approved division/workflow choices in inline setup or configure institution-owned services through the normal editor with an appropriate non-division workflow.

Service lifecycle actions lock fresh records, authorize server-side and use transactions/audits. Deactivation stops availability; archive additionally records archived_at while retaining all relationships. Reactivation requires valid ownership/channel/requirements/workflow; setting the ordinary active checkbox cannot bypass archived state. Hard deletion is allowed only when there are no submissions, requirements, workflow steps or AI knowledge-source references. Historical files/decisions are protected by their parent submissions and restrictive foreign keys. Audit rows remain as historical subject references. Configuration dependencies must be removed explicitly through their existing safe controls, not cascade-deleted with a service.

Official descriptions remain editable and are rendered from saved data. Blank descriptions and recognized “Konfigurasi awal layanan …” placeholders generate an admin warning and a neutral public information-pending message. Existing stored descriptions were not mass-rewritten, and no official requirements were invented.

### Upload limit findings and Herd configuration

The observed 413 is a server limit mismatch: the loaded Herd PHP 8.4 INI reported **upload_max_filesize=2M** and **post_max_size=8M**, while the application permits PDFs up to 20 MB. A 12.8 MB request exceeds post_max_size before normal Laravel form validation. The inspected Herd nginx site limit is **128M** and the main nginx limit is **512M**, so neither observed nginx value explains this rejection.

Laravel source does not change the global PHP INI. Required Windows operator steps:

1. Confirm the site's active Herd PHP version is 8.4. In the project PowerShell terminal, run **php --ini** and **php -i | Select-String 'Loaded Configuration File|upload_max_filesize|post_max_size'**. The inspected CLI file was **C:/Users/lenovo/.config/herd/bin/php84/php.ini**; edit the INI used by the site's web PHP process if it differs.
2. Set **upload_max_filesize = 20M** and **post_max_size = 32M** in that INI. The POST limit includes multipart overhead. Restart the relevant Herd PHP/nginx services using Herd, then confirm the loaded settings and retry a controlled valid PDF. Do not publish a phpinfo endpoint.
3. Keep nginx's effective request limit at least 32M. The observed 128M site setting already satisfies this, so no nginx change was made.
4. Set the canonical local **APP_URL=http://lpka-umtas.test** when approved, then run **php artisan config:clear**. The inspected value was http://localhost:8000. No .env or global PHP/server configuration was modified by this task.

Client guards validate the actual configured PDF limit and 4 MB image limit on file change and submission, report an accessible error and prevent an oversized submission in place. Text and selected files remain on that page. Normal server validation preserves text; unexpected letter/CMS failures now also return text and a controlled error rather than silently losing the form. Browser security requires selecting the file again after a full-page reload. When PHP discards an entire oversized POST, its text may also be unavailable.

PostTooLargeException now returns a safe HTML or JSON 413, private/no-store and nosniff, even with app.debug enabled. It exposes no stack, paths or exception class. This handler cannot override a rejection issued directly by nginx before PHP. PDF extension, detected MIME, signature, size, private storage and randomized naming checks remain; validation errors from the underlying document action are mapped to the letter file field.

### Actual media findings and repair

Both existing news rows had **thumbnail=NULL** and the existing ORMAWA had **logo=NULL**. News 1 / as additionally had deleted_at set; its detail 404 was correct and was not changed into public access. News 2 / s and ORMAWA ukm-basketbal returned 200, while their image routes returned 404 because no image reference existed. There were **no non-null news/ORMAWA references to genuinely missing files** in the inspected live data.

One retained JPEG existed on public_media: **media/df778caf15e1fa11e91f1de406e546a0dc433ce8.jpg**, 1,781,708 bytes, 3024 × 1675, valid image/jpeg. Its SHA-256 remained **249d1cf37eaca82efc5c2e1cfb49390f9db2cd36f9649c9b498592984cbd55ca**. It was not referenced by any image owner. The other physical file was a referenced private report archive, which also remained intact. A missing database association explains why the retained image cannot render; the available evidence cannot determine which earlier request removed/omitted the association or which record owns this JPEG. The low PHP upload limit can reject larger image uploads, but this 1.7 MB JPEG alone does not prove that failure mechanism.

Images already use **storage/app/public-media** through the **public_media** disk, private visibility, serve=false, and owner-checked **/media/{kind}/{identifier}** routes. They do not use Storage::url or storage/app/public. The missing public/storage link is therefore not the cause of these missing owner references; creating it alone would not fix them. No new image disk, mass path rewrite, uploaded-byte deletion or forced reupload was introduced.

PublicMedia now resolves strict image paths only within this disk, verifies canonical root containment and actual JPG/PNG/WebP bytes/dimensions/MIME-extension agreement, and rejects traversal, foreign/private roots, PDFs and renamed PDF content. A narrowly supported legacy **public-media/media/…** prefix resolves to the same existing disk without rewriting database paths. PublicAssetController continues to resolve published/active owners before serving an image; unpublished, future and soft-deleted news remains private.

Berita list/detail and ORMAWA list/detail share a responsive media component with escaped alt text, a title/name fallback and an explicit image-unavailable empty state for missing/invalid references. Their image URLs are relative to the current host, avoiding an incorrect localhost asset host. Homepage news/ORMAWA lists reuse the same components.

Successful CMS saves redirect to the saved edit form with feedback. Authorized per-section preview routes show saved images even for drafts/inactive organizations, without publishing them. The form explains retained-image behavior, reports reference validity and provides explicit recovery choices for valid unassigned stored images. Recovery requires an active authorized Super Admin with both existing manage-news and manage-settings permissions, plus the section permission; opaque tokens are re-resolved and bytes validated in the save action. Soft-deleted/unpublished references are included when deciding whether a file is unassigned. An administrator must deliberately select the correct image-to-owner association. Upload/reuse/remove choices are mutually exclusive, and retained bytes are never copied or overwritten. The preview picker shows at most 100 candidates.

Public/storage is only relevant to separate files intentionally stored on the public disk. If that separate disk needs its normal link, run **php artisan storage:link** from the project PowerShell terminal and inspect **Get-Item public/storage -Force**; its target must be storage/app/public. Do not force-replace an existing unknown link or link any private/media/archive/task/SK storage root. This follow-up did not create a symlink.

### Schema, security and preservation

One additive migration, **2026_10_09_000003_extend_service_management_and_correspondence.php**, makes the two division foreign-key columns nullable without dropping their relationships; adds is_public (default true), archived_at and an availability index to service_types; and adds handled_at/processing_note to letter_details. It first passed on the isolated historical restore, then on working MySQL in **batch 18**. All **33 migrations** are Ran. Old migrations were not edited. Rollback refuses institution-owned, archived, hidden or handled data instead of inventing replacement divisions or discarding state. No seeder, role, permission, package or dependency was added.

Service routes remain auth/verified/Super Admin/manage-services; lifecycle additionally uses the existing write throttle. CSRF, strict operation allowlists, policies/action authorization, row locks, recipient/division checks and transaction/audit boundaries apply. CMS preview/recovery routes require auth/verified/Super Admin and the relevant server-side gates. Recovery is never a public file-browser endpoint. Public media cannot resolve submission/report/task/correspondence/SK/private archive PDFs.

Pre-change backup **lpka-20261009T035512Z-bcf56614226e** was verified into **lpka_restore_v2_followup_20261009_0400** (59 tables / 354 rows); migration rehearsal used that isolated restore. Post-change backup **lpka-20261009T042913Z-f7e4caf28271** was verified into **lpka_restore_v2_followup_final_20261009_0435** (59 tables / 365 rows), with live data/files unchanged.

Protected raw-hash preservation checks matched **54 unchanged tables**, all 59 old tables, eight old submissions, nine service records, **53 historical audit rows** and both upload files. The sole service change was service 9's approved null division plus update timestamp; previous name/code/profile/requirements/workflows were retained. One migration row was added and seven audit rows were appended after backup/restore operations; prior audit bytes matched. Cache/session runtime data is accounted for separately. File-reference audit found one valid private archive reference, one retained unassigned public image, and **zero missing, invalid or size-mismatched references**. QA fixtures, helper scripts, cookie/receipt captures, test output and protected backups stayed outside Git; no working-database test fixture, migrate:fresh, truncation or broad seed synchronization was used.

### Final verification — 9 October 2026

The new ServiceMediaFollowupTest adds **30 Laravel cases**; the frontend test adds **one Node case**. They cover central configuration, institution ownership, public visibility/AI source exclusion, lifecycle/audit/history protection, LPJ/SK/letter setup, null-division authority guards, guest/authenticated large-PDF intake, optional disposition, administrative completion, malformed/spoofed/oversized PDF rejection with text retention, safe HTML/JSON 413, news/ORMAWA upload references, saved previews, actual file-response bytes, draft/inactive privacy, explicit retained-file recovery, deleted-owner retention, compatible/missing/malicious paths and unauthorized media access. The Node case verifies in-place prevention, text retention, a replacement clearing the error, exact-limit acceptance and no duplicate listeners.

Earlier tests were updated only for the requested setup redirect and CMS saved-edit redirect; their configuration, publication, retention and authorization assertions remain. No test was deleted, weakened, skipped, disabled or moved away from SQLite.

| Final check | Result |
| --- | --- |
| Focused services/public CMS/correspondence/V2 suite | **PASS: 283 tests / 1,995 assertions / 54.529 s.** |
| Full default SQLite php artisan test --compact -d memory_limit=512M | **PASS: 891 tests / 5,443 assertions / 173.764 s; zero failed.** |
| Full guarded isolated MySQL regression, lpka_umtas_testing | **PASS: 891 tests / 5,443 assertions / 312.797 s; zero failed.** Guard checked configured and actual SELECT DATABASE() before tests. |
| node --test tests/Frontend/upload-guard.test.mjs | **PASS: 1 test; zero failed/skipped.** |
| php vendor/bin/pint --test | **PASS.** |
| php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress | **PASS: zero errors; no ignore/baseline additions.** |
| npm.cmd run build | **PASS: 23 modules / 6.51 s.** Existing optional Fontaine notice remains non-blocking. |
| php artisan route:list --json | **PASS: 201 routes, no duplicate names; three new protected routes.** |
| php artisan migrate:status | **PASS: 33 Ran; follow-up migration in batch 18.** |
| Backup/restore, raw preservation and lpka:files-audit | **PASS**, as recorded above. |
| git diff --check / final status | **PASS; revision/v2 remains at 21ccf42; no staged changes/deletions/commit.** |

Actual HTTP checks used a new protected SQLite QA file and isolated media/private/session roots, not the live or MySQL regression database. PHP's local test server ran with explicit 20M/32M limits: published news and active ORMAWA image URLs returned **200 with matching SHA-256 bytes**; draft news image returned **404**; private PDF storage URL returned **403**. A **13,631,504-byte valid PDF** received a 302 to the existing receipt route, its receipt returned 200, and exactly one submission/private version was stored. A second server with post_max_size=8M returned safe **413 HTML and JSON**, with no exception/trace disclosure. Both temporary servers were stopped. These test-process overrides do not change Herd's configuration.

Live Herd read-only checks returned 200 for catalogue, letter form, published news s and active ORMAWA ukm-basketbal. Their current image routes still correctly return 404 until an administrator explicitly assigns the retained image or uploads an appropriate image; live records were not falsely republished or guessed into an association. The source rendering/upload/preview pipeline is verified, while live media association remains manual configuration.

### Remaining configuration, QA and limits

- **REQUIRES MANUAL CONFIGURATION:** apply PHP 20M/32M and canonical APP_URL; choose official LPJ/SK ownership, workflow and SK applicant requirements; review service 9's retained misleading name and approved smaller 10 MB limit; replace official description placeholders; identify and explicitly associate the retained JPEG with its correct owner. No requirement to reupload that JPEG exists.
- **REQUIRES MANUAL QA:** desktop/mobile Manajemen Layanan, inline setup and profile editor; deactivate/archive/valid restore/safe delete; catalogue visibility/description/CTA; guest/student letter intake, wrong/correct receipt secret and no private notes; admin-only handling versus exact disposed recipient; LPJ/SK configured journey and issued output; news draft/published upload/edit preview/list/detail; ORMAWA metadata/Instagram/logo preview/list/detail; retained-image selection; oversize in-place error/text retention and normal validation reselection; keyboard/labels/narrow viewport. Use controlled nonconfidential data.
- Both CUA and the computer-use runtime again failed initialization with **failed to write kernel assets: The system cannot find the path specified. (os error 3)**. No interactive browser/device visual QA is claimed. Rendered feature checks and actual HTTP byte checks do not substitute for it.
- Public visibility is a catalogue setting, not a new authenticated-service permission. Runtime caches/sessions and recovery audit appends are not historical business-row changes. No concurrency stress test is claimed.
- Media recovery does not infer image ownership, search another storage domain or mass-normalize paths. The root cause of an earlier association being cleared cannot be reconstructed from the current database alone. Privileged direct database writes can bypass ordinary model guards.
- Existing 4 MB image / up-to-20 MB PDF validators are format checks rather than a malware scanner. Abrupt termination can leave orphaned new bytes; this task retains rather than purges them.
- No new roles/permissions/dependencies, ADUM integration, OAuth change, AI approval, final design polish, automatic commit, merge or push is included. Recommended next step: administrator configuration and manual QA, then review the complete diff. Proposed commit: **fix: unify service management and repair public media uploads**.

### Follow-up file inventory

This follow-up creates **10 files** and modifies **47 existing files**, including this document; none is deleted. The inventory below is relative to baseline 21ccf42, separate from the original V2 inventory above.

Created:

- app/Actions/Services/ChangeServiceLifecycleAction.php
- app/Http/Controllers/PublicWebsite/PublicMediaPreviewController.php
- app/Services/PublicWebsite/PublicMedia.php
- database/migrations/2026_10_09_000003_extend_service_management_and_correspondence.php
- resources/js/upload-guard.js
- resources/views/components/public-media.blade.php
- resources/views/errors/413.blade.php
- resources/views/public-content/media-field.blade.php
- tests/Feature/RevisionV2/ServiceMediaFollowupTest.php
- tests/Frontend/upload-guard.test.mjs

Modified:

- app/Actions/Correspondence/DisposeLetterAction.php
- app/Actions/Correspondence/ReceiveLetterAction.php
- app/Actions/Correspondence/UpdateLetterAction.php
- app/Actions/PublicWebsite/SavePublicContentAction.php
- app/Actions/Services/SetupRevisionV2ServicesAction.php
- app/Console/Commands/SetupRevisionV2ServicesCommand.php
- app/Http/Controllers/Correspondence/PublicLetterController.php
- app/Http/Controllers/PublicWebsite/PublicAssetController.php
- app/Http/Controllers/PublicWebsite/PublicContentController.php
- app/Http/Controllers/PublicWebsite/PublicWebsiteController.php
- app/Http/Controllers/ServiceMaster/OperationalServiceSetupController.php
- app/Http/Controllers/ServiceMaster/ServiceTypeController.php
- app/Http/Requests/PublicWebsite/SavePublicContentRequest.php
- app/Http/Requests/ServiceMaster/ServiceTypeRequest.php
- app/Http/Requests/ServiceMaster/SetupRevisionV2ServicesRequest.php
- app/Models/LetterDetail.php
- app/Models/ServiceType.php
- app/Models/ServiceWorkflowStep.php
- app/Models/Submission.php
- app/Policies/LetterDetailPolicy.php
- app/Policies/ServiceTypePolicy.php
- app/Services/Ai/KnowledgeCatalog.php
- app/Services/Correspondence/CorrespondenceIntake.php
- app/Services/PublicWebsite/ServiceIntakeAvailability.php
- bootstrap/app.php
- docs/REVISION_V2.md
- resources/js/app.js
- resources/views/administrative-archive/index.blade.php
- resources/views/correspondence/show.blade.php
- resources/views/dashboard.blade.php
- resources/views/public-content/form.blade.php
- resources/views/public/article.blade.php
- resources/views/public/letter-form.blade.php
- resources/views/public/news-list.blade.php
- resources/views/public/ormawa-list.blade.php
- resources/views/public/ormawa.blade.php
- resources/views/public/service.blade.php
- resources/views/public/services.blade.php
- resources/views/service-master/index.blade.php
- resources/views/service-master/operational-setup.blade.php
- resources/views/service-master/service-form.blade.php
- resources/views/submissions/workflow-queue.blade.php
- routes/public-content.php
- routes/service-master.php
- tests/Feature/RevisionV1/FinalIntegrationTest.php
- tests/Feature/RevisionV1/PublicContentTest.php
- tests/Feature/RevisionV2/PublicServicesTest.php
