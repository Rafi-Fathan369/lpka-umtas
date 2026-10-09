# Revision V2 — Functional implementation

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
