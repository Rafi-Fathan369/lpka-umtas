# Revisi Proposal Kegiatan — LPJ H+7

Implemented on the existing `qa/v1` working tree on 20 October 2026. Earlier Phase 1–10, Revision V1/V2 and design/management work is preserved. No commit, push, merge, new role, permission, dependency, signature or user-account change is included.

## Existing architecture and scope

The application already had generic submissions, configurable service workflows, separate approval records, private versioned requirement uploads, applicant/internal comments, database notifications and the administrative document archive. Previously, the last ordinary approval immediately changed a submission to `COMPLETED`. LPJ already had its own form profile and single required PDF rules, but no Proposal→LPJ lifecycle, actual-end-date verification or H+7 deadline existed.

The inspected development service `PROP` (ID 1), **Proposal Kegiatan**, is an internal student service owned by PMB. Its existing workflow is Super Admin → Kepala Bagian → Kepala LPKA. The similarly named `LPJ01` / Laporan Kegiatan (ID 9) actually has the **CORRESPONDENCE** profile. It was retained without changes and is never selected by its name or code as an LPJ target.

Only explicitly configured Proposal Kegiatan services opt into this lifecycle. The implementation does not infer a proposal policy from names, IDs, filenames or the presence of the word “proposal”. Both proposal and LPJ remain ordinary `submissions` using their respective configured requirements, workflow decisions, private files, revisions and histories. The additional table stores the relationship and activity-confirmation metadata, not a second submission/workflow/document engine.

## Lifecycle

1. A newly created proposal snapshots the enabled service's LPJ target and deadline duration.
2. Existing reviewers make their normal decisions. After the actual configured last approval, an enrolled proposal stays `APPROVED` / Disetujui, with no current workflow step. Its approval records are retained and its current submitted documents are indexed as `PROPOSAL` in the existing private administrative archive.
3. The owning student selects **Konfirmasi Kegiatan Selesai** and enters the actual end date. Valid dates cannot be in the future in Asia/Jakarta.
4. An active authorized Super Admin verifies that exact date or requests a correction with a required reason. The verification request carries the date the administrator reviewed; a stale date fails with 409. Correction clears the prior verification/deadline and lets the student reconfirm. Earlier values and operations remain in submission history.
5. Verification calculates the deadline from the actual end date and the snapshotted number of **calendar days**, in **Asia/Jakarta**, ending at **23:59:59 WIB**. The inclusive final second is accepted. UTC is stored. Approval and verification timestamps are not calculation anchors. An older actual end date may therefore produce a deadline already in the past when verified.
6. The student uploads one valid PDF through the same proposal page. This creates and immediately submits one linked generic LPJ using the LPJ service's current configured workflow. The activity date is the verified actual end date. A late upload is accepted and labelled **Terlambat**.
7. The LPJ follows normal verification, revision, approval/rejection and completion. Revisions retain earlier bytes and approvals and return to the existing relevant workflow step. The proposal page also offers LPJ revision upload and applicant-visible revision comments; the full LPJ record remains available for examination and history.
8. Accepted LPJ files are indexed through the existing `LPJ` administrative archive path. Proposal and LPJ source records and archive rows have authorized links in both directions. Bytes are not copied. The proposal remains Disetujui; the linked LPJ becomes Selesai.

Lateness uses the **first LPJ submitted_at** against the verified deadline. Later review or revision does not turn an on-time first submission into a late one or erase an initially late submission. Before upload, lateness compares the current server time. Display countdowns refresh once a minute and are informational; server timestamps remain authoritative.

## Configuration and historical protection

Service master fields:

- `proposal_lpj_enabled`: false by default; enable only for Proposal Kegiatan.
- `lpj_service_type_id`: an available internal LPJ profile, same division, nonconfidential, student-only, configured workflow, exactly one required PDF up to 20 MB.
- `lpj_deadline_days`: default 7, configurable from 1 to 365 days.

These controls appear in the existing service management form and have server-side validation. Existing clients omitting these new fields preserve the current configuration.

An idempotent authorized setup command is available:

```powershell
php artisan lpka:proposal-lpj-setup <proposal-service-id> --actor=<super-admin-id> --days=7
```

`--lpj=<existing-lpj-service-id>` selects a ready target explicitly. If omitted and no target is configured, setup creates one nonpublic internal LPJ service with the **same division and copied existing proposal workflow**, one required PDF up to 20 MB. Code/slug collisions abort rather than adopting an unrelated row. Repeating setup retains the target, requirements and workflow. This starting workflow is an explicit conservative assumption; an authorized service manager may later configure the LPJ workflow through the existing controls and historical workflow guards.

Development setup was rehearsed on the isolated historical restore and then applied to the audited `PROP` service as actor 1. It created `LPJ-PROP` (ID 10), retained the three existing reviewer roles/order, and enabled H+7 for **new** Proposal Kegiatan records. A read-only readiness check found one eligible active, verified account with the required capabilities at each of the three existing reviewer stages. No role/permission or existing requirement/workflow was changed.

There is **no historical backfill**. Existing proposals, including old drafts subsequently submitted, have no follow-up row and keep the earlier completion behavior. Policy snapshots belong to the creation of a new proposal; later duration/target changes or disabling the service policy do not rewrite existing follow-up rows. Existing independent LPJ services retain their behavior. A target used by this linked flow requires intake through the originating proposal rather than the standalone submission endpoint.

## Authorization, consistency and audit

- Student mutations require an active authorized owner, approved proposal, and the appropriate confirmation/verification state. Other students cannot read or mutate its records or private files.
- Activity-date verification/correction and institution monitoring require the existing Super Admin role and verification/read capabilities. Mixed student/division-head/institution-head roles do not gain this administrative action. Existing authorized division/head read and workflow rights remain unchanged.
- LPJ review uses its configured service workflow and existing role/division policies. There is no unconditional administrative or head approval bypass.
- Routes retain authentication, verified email, CSRF, existing write throttles and private/no-store response middleware. Linked resource URLs and downloads are independently authorized. Internal comments are not projected into the student panel or monitoring.
- Mutation actions lock fresh proposal and follow-up rows and reauthorize inside transactions. Unique constraints cover both `proposal_id` and nullable `lpj_submission_id`: one LPJ per proposal and no LPJ shared across proposals.
- Once LPJ is submitted, the verified date and link cannot be changed through the date endpoint. Earlier incorrect dates can be corrected before LPJ submission. A rejected LPJ is retained as that proposal's one LPJ; no automatic replacement/reset workflow was added.
- Follow-up model updates/deletes are guarded; controlled internal queries perform authorized transitions. Foreign keys preserve root submissions and service targets. Existing account-retention checks include confirmer/verifier references.
- History records actual-date confirmation, date correction, verification/deadline, LPJ linking and final acceptance. Registered administrative audits contain safe subject references and no private notes, dates, documents or answers. Database notification links recheck the existing submission policy when opened.
- Audit/storage failures roll back state, history, link and database notifications. Failed linked uploads remove newly written files and preserve previous bytes. Existing filesystem crash-atomicity limitations remain.

## Interface

Student and administrative dashboards link to **Proposal & LPJ**. `/dashboard/pengajuan/proposal-lpj` provides scoped 20-row pagination, literal title/code search and filters/counts for approved proposals, awaiting activity confirmation, date verification, awaiting LPJ, due soon, late, LPJ review and LPJ completion. Categories can overlap; “due soon” means at most 48 hours remaining. Late monitoring includes unsubmitted overdue LPJ and first submissions received after the deadline.

The proposal panel has an original SVG document illustration, six connected circular stages, an accessible native progress indicator, actual status labels, WIB deadline/countdown, confirmation/verification actions and linked private versions. Restrained navy, teal, amber and red distinguish state. Cards, clear file controls, functional hover/entrance transitions and narrow-screen grid changes are scoped to this flow. Motion respects `prefers-reduced-motion`. Countdown timers are removed on navigation/reinitialization. No fictional photo, organization, activity or metric was inserted.

New routes: `GET /dashboard/pengajuan/proposal-lpj`, `POST /dashboard/pengajuan/{submission}/konfirmasi-kegiatan`, and `POST /dashboard/pengajuan/{submission}/lpj`. Existing intake, revision, workflow, archive and download routes are reused.

## Additive migration and preservation

`2026_10_20_000001_add_proposal_lpj_follow_ups.php` adds the three service settings and `proposal_follow_ups`. The latter holds unique proposal/LPJ references, target/duration snapshots, confirmation state, actual end date, confirmer/verifier attribution and times, correction reason and UTC deadline. It uses portable Laravel schema operations supported by SQLite and MySQL. No earlier migration was edited and no table/data was deleted.

Before migration, a managed backup **lpka-20261019T221936Z-fb9cba6c0c34** captured **59 tables / six physical storage domains**. Isolated restoration verified **499 rows**, schema, foreign keys, retained bytes and references. The additive migration and service setup succeeded on the restore before running on working MySQL. All **35 migrations** are now Ran; the new table has zero working historical enrollments. Backup artifacts and QA logs remain outside Git.

A second isolated pre-change restoration was used for preservation comparison. All original rows in 54 checked tables match their protected hashes (new audit/requirement/workflow rows are checked as append-only). All nine original service rows retain their old fields except the expected PROP update timestamp; new policy fields are additive. One LPJ service, one requirement and three copied workflow rows were added. Existing users, roles, permissions, submissions, approval decisions and uploaded bytes were preserved. Six upload-domain inventories match the pre-change backup; two pre-existing unreferenced media files were retained.

Post-change managed generation **lpka-20261019T230932Z-9bcb77ac4fa3** was restored into the new isolated database `lpka_restore_proposal_h7_final_e3ad1c0a`: **60 tables / 516 rows**, with foreign keys, schema, file inventories and all 18 authoritative file references verified. Existing table schemas match the pre-change backup except the intended `service_types` additions; `proposal_follow_ups` is the one new table. Working data/files remained unchanged by recovery verification. The backup process used explicit protected operator settings in outside-Git helpers; `.env` was not edited and no recurring/offsite backup installation is claimed.

## Tests and final verification

New coverage: `tests/Feature/Submissions/ProposalLpjTest.php` has **34 cases**, covering the actual full proposal/LPJ revision/approval/archive journey; accurate draft/revision/rejected proposal labels and mutation denial; date correction/stale verification; future/invalid dates; WIB month/year/leap boundaries and fractional final-second inclusion; configurable snapshots; late acceptance; duplicate uniqueness; unauthorized/mixed/inactive/unverified actors, including direct actions; private downloads/internal comments; standalone bypass; PDF extension/content/size rejection; transaction/audit failure cleanup; monitoring and historical opt-out. Two additional JavaScript cases cover countdown boundaries and lifecycle timer cleanup.

Final dedicated MySQL feature run on the expanded coverage: **34 passed, 179 assertions, 51.859 seconds**. Earlier related workflow/profile/management regressions passed **129 tests, 868 assertions, 53.822 seconds**. Initial test-fixture issues included dataset nesting, an incorrect expectation denying the Kepala LPKA's existing authorized read, and revision-only fields mistakenly included in a rejection request. The fixtures were corrected to follow the existing rules; no application authorization check or validation rule was removed or weakened.

The first full SQLite run overlapped an operator backup-restore rehearsal that temporarily enabled maintenance mode. It produced 110 direct HTTP 503 failures and 18 consequential assertion/setup failures. That run is retained as invalid QA evidence; no test or maintenance safeguard was disabled. Rehearsals were finished, maintenance was confirmed inactive, and the full suite was rerun sequentially without backup operations.

| Final check | Result |
| --- | --- |
| Full default SQLite `php artisan test --compact -d memory_limit=512M` | **PASS on final code: 1,142 tests, 7,959 assertions, zero failures/errors/skips, 252.249 seconds.** SQLite remains `:memory:`. |
| Isolated MySQL full regression | **PASS: 1,139 tests, 7,934 assertions, zero failures/errors/skips, 430.393 seconds (JUnit).** Guarded configured and actual database both equal `lpka_proposal_h7_qa_20261020_94a36dc6`. This full run preceded the final three presentation-state cases and direct-action verification assertions; the final dedicated 34-case MySQL rerun above verifies those additions. |
| `node --test tests/Frontend/*.mjs` | **PASS: 34 tests, zero failures/skips.** |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS, zero errors, no new ignores/baseline. |
| `npm.cmd run build` | PASS after database tests: 28 modules, 7.42 seconds. The existing optional Fontaine fallback-font notice is non-blocking; no package was added. |
| Routes and migrations | PASS: 215 routes, zero duplicate names; 35 migrations Ran, new migration in batch 20. Auth/verified/private middleware and write throttles confirmed. |
| `git diff --check` | PASS after the final documentation update. |

## Manual QA and remaining limits

CUA inventory returned no apps or browsers. Interactive desktop/mobile visual verification remains **PENDING**; rendered response assertions do not replace it.

- Student: submit a new configured proposal, follow real reviewers, confirm actual end date, correct a requested date, inspect countdown, upload on time/late, revise LPJ from the proposal page and inspect linked histories/files.
- Super Admin: verify/correct an exact date, inspect all monitor filters/counts, review LPJ and inspect both administrative archive links. Check stale/open forms and validation feedback.
- Division/head accounts: follow configured final decisions and test foreign-division URLs/files; ensure date verification remains administrative and historical unrelated service flows remain unchanged.
- Desktop and 360/390/768 px layouts: connected stages, file controls, long titles/filenames, keyboard focus, error feedback, confirmation dialog, loading/double-submit behavior, reduced motion and navigation timer cleanup.
- Deployment: allow the configured PDF maximum in PHP/web-server/reverse-proxy limits. Existing MIME/signature checks are not malware scanning. No new mail/WhatsApp delivery, scheduled deadline-reminder job, exception/waiver extension workflow, automatic signature or ADUM integration is claimed.

The policy assumes the student's confirmed actual date is attested and checked by Admin; the system cannot independently prove when an activity ended. Human reviewers remain responsible for proposal/LPJ decisions. No production-readiness claim is based solely on automated tests. Review this diff and perform the manual checklist before institutional release.

## File inventory for this task

Compared with the protected task-start snapshot and previously clean tracked files: **19 new files, 28 modified files**. All 117 pre-existing dirty paths remain present. No deletion or staged change. No seeder or permission was added.

Created:

- app/Actions/Services/ConfigureProposalLpjAction.php
- app/Actions/Submissions/ConfirmProposalActivityAction.php
- app/Actions/Submissions/UploadProposalLpjAction.php
- app/Console/Commands/ConfigureProposalLpjCommand.php
- app/Http/Controllers/Submissions/ProposalLpjController.php
- app/Http/Requests/Submissions/ProposalActivityRequest.php
- app/Http/Requests/Submissions/ProposalMonitorRequest.php
- app/Http/Requests/Submissions/UploadProposalLpjRequest.php
- app/Models/ProposalFollowUp.php
- app/Services/Submissions/ProposalLpjConfiguration.php
- app/Services/Submissions/ProposalMonitoringQuery.php
- database/migrations/2026_10_20_000001_add_proposal_lpj_follow_ups.php
- docs/PROPOSAL_LPJ_H7.md
- resources/css/proposal-lpj.css
- resources/js/proposal-lpj.js
- resources/views/submissions/proposals/index.blade.php
- resources/views/submissions/proposals/panel.blade.php
- tests/Feature/Submissions/ProposalLpjTest.php
- tests/Frontend/ProposalLpjTest.mjs

Modified:

- app/Services/Users/UserRetention.php
- resources/views/layouts/app/admin-navigation.blade.php
- app/Actions/Submissions/CompleteSubmissionAction.php
- app/Actions/Submissions/CreateSubmissionAction.php
- app/Actions/Submissions/SyncAdministrativeDocumentsAction.php
- app/Enums/AdministrativeDocumentKind.php
- app/Http/Controllers/DashboardController.php
- app/Http/Controllers/ServiceMaster/ServiceTypeController.php
- app/Http/Controllers/Submissions/SubmissionController.php
- app/Http/Requests/AdministrativeArchive/ArchiveIndexRequest.php
- app/Http/Requests/ServiceMaster/ServiceTypeRequest.php
- app/Models/AdministrativeDocumentEntry.php
- app/Models/ServiceType.php
- app/Models/Submission.php
- app/Policies/AdministrativeDocumentEntryPolicy.php
- app/Policies/SubmissionPolicy.php
- app/Services/AdministrativeArchive/AdministrativeArchiveQuery.php
- app/Services/Audit/AuditRecorder.php
- resources/css/app.css
- resources/js/app.js
- resources/views/administrative-archive/index.blade.php
- resources/views/dashboard.blade.php
- resources/views/layouts/app/navigation.blade.php
- resources/views/service-master/service-form.blade.php
- resources/views/submissions/index.blade.php
- resources/views/submissions/show.blade.php
- resources/views/submissions/timeline.blade.php
- routes/submissions.php
