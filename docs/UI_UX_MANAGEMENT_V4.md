# LPKA UMTAS — UI/UX & Management Improvement V4

Implementation date: 19 October 2026. Branch: `qa/v1`, HEAD `ed330b5`. No commit, push or merge is performed. This work extends the existing application and stops at this request.

## Baseline and safety audit

The initial working tree already contained 36 modified tracked files and 37 new files from the structure, public division and Super Admin V3 work. Those 73 paths were recorded with SHA-256 hashes outside Git before this task. Their implementations were inspected and retained; this is not a restart of any phase or design revision.

Already present: administrative account/profile/role/password-reset actions and last-admin protection; service readiness/checklist queries, five-step anchors, configurable workflow disclosure; private/versioned archives and downloads; scoped PMB/KWI/KAL pages with CMS hero and manager photos, related published news/agenda and PMB ORMAWA integration. The public navigation had already removed its separate ORMAWA entry while retaining the directory/detail routes and CMS.

Sources reviewed include AGENTS, PRD, ERD, implementation plan, previous design/revision documents and the actual models, policies, requests, actions, routes, queries, views and tests. R6 backup/restore behavior and the existing isolated restore runbook in `REVISION_V1.md` were reviewed. No database migration is required for V4, so no live migration, seeder, reset, restore or new production-like record is executed. Existing nullable division hero columns predate this task.

A protected temporary preservation snapshot records hashes of the working database's 55 business/master tables. Cache, cache locks, sessions and migration runtime records are treated separately. The snapshot is verification evidence, not a substitute for an R6 database/upload backup. Test writes use SQLite memory or the separately guarded disposable MySQL database and fake storage.

## Design and interactions

The existing Blade/Livewire/Flux/Tailwind shell remains the layout owner. `management-v4.css` extends it with a shared blue/teal/violet/amber palette, readable status surfaces, tighter card hierarchy, consistent action variants, illustrated empty states, grouped filters, account initials and restrained elevation. No framework, package, icon library, font dependency or third-party template is installed. The document/check SVG is original code-native artwork with no outside asset dependency.

Progressive enhancement in `management.js` animates visible dashboard/profile surfaces, grouped status bars, workflow disclosure and step selection. Actual server counts remain unchanged. A navigation skeleton appears only during Livewire navigation; normal validated POST forms show pending state and reject duplicate submission while preserving the original submit button's name/value. Confirmation cancellation never marks a form pending. Navigation cleanup cancels observers, animations, timers and pending state; reduced motion suppresses movement. Content and native links/disclosure remain usable without JavaScript. The existing keyboard/focus/Escape confirmation and Flux mobile drawer are reused.

Dashboard adds total services alongside active services and authorized users. A status bar comparison uses actual non-draft aggregates, appears only when data exists, and discloses the separate approved-before-completion count. Broad confidential counts remain non-identifying; no new identifying drill-down is introduced. Priorities keep the real scoped queue, configuration and assigned-task links. Sidebar adds actual queue status destinations with one active selection.

## Unified service centre

The service list now includes profile entry cards, outline icons, stored summaries, division, active/archive/readiness labels, requirement/workflow counts, access type and clear Kelola/Edit/activation/deletion actions. Search, division/status/readiness filters and pagination remain; a validated internal guest/account/external filter is added.

The long initial-setup accordion is removed. Missing LPJ, SK and correspondence profiles have **Belum Dikonfigurasi / Konfigurasi Layanan** cards; existing profiles link to their actual records. The per-profile setup screen reuses `SetupRevisionV2ServicesAction`, with a new scoped mode that applies only the selected profile. It does not run the legacy PINJAM/PREST conversion or create unrelated profiles. Existing records and repeated setup are preserved, and code/slug collision validation remains. The old setup URL and full setup action/CLI remain compatible for intentional legacy use.

No owning division, final approval choice, SK applicant requirement or official content is invented. The new screen requires those decisions explicitly; correspondence may explicitly choose institution scope instead of a division, but cannot submit both choices. LPJ retains exactly one required PDF up to 20 MB; SK retains its ORMAWA/output process; correspondence retains intake, receipt tracking, classification and disposition without a head-approval workflow. Actual intake readiness is still decided by the existing backend rules, not the visual stepper.

The service workspace retains one valid metadata form, its external publication controls, original requirement/workflow CRUD and five numbered sections. Empty states link to the actual configuration forms. Specific backend readiness messages remain visible. A red Hapus layanan control remains visible even when dependencies block deletion; it explains retention and requires confirmation. Requests validate confirmation, and the locked lifecycle action/model still reject submissions, requirements, workflow or knowledge-source dependencies. Nonactivation/archive retain records and files; permanent deletion is limited to dependency-free rows and uses the existing safe audit mechanism. Reactivation still validates readiness.

The audit found an existing correspondence reactivation defect: the availability query required one persisted available row while the candidate was still stored as inactive. Readiness now checks the candidate's availability and the absence of any other available correspondence row. Valid reactivation succeeds; a second candidate remains blocked. Existing guest/nonconfidential/no-workflow/single-PDF rules are unchanged and now have specific readiness explanations.

## Submission and workflow presentation

The scoped workflow queue adds literal title/tracking search and real status counts/filters. Its base query remains `SubmissionAccessQuery::workflowQueue`: filters cannot widen division, confidentiality, role or current-step access. Applicant names appear only on this authorized queue and authorized detail views. Existing source/status/date fields and pagination are retained.

Detail views show structured applicant, historical destination division, current role/stage and actual current/retained file counts. A workflow diagram is shown only under the existing approval-read policy, for authorized internal roles. Configuration nodes use actual configured roles and stages; runtime nodes use current step and recorded latest decisions. Progress is labelled as stages with a latest approved decision, rather than an invented completion percentage. Recorded examiner names appear when available; no individual is invented for a role-based queue. Mobile uses a vertical timeline.

Verify/forward retains its existing action. Approve, request revision and reject now have separate submit buttons with the original server decision values. Confirmation names the selected action and marks rejection as dangerous. Required notes/document checks, current-stage authority, configured final decision, immutable history and all backend workflow actions remain intact. No bypass, automatic Proposal→LPJ link, H+7 rule, automatic signature or new approval authority is implemented. File access remains authorized attachment download; no new inline preview is claimed.

## Accounts and role permissions

The existing user module adds real role-assignment counts, initials, relevant NIM and visible red HAPUS AKUN entry points. A role count includes inactive accounts and counts a multi-role account in each assigned role. Existing profile/verification/login evidence, filters, reset broker and four-role/division assignment remain.

Administrative deletion requires an authorized active verified Super Admin with `manage-users`, a typed exact account name, explicit acknowledgement and the existing confirmation dialog. The action shares V3's global Super Admin role/user lock order, rechecks fresh authorization and protects the last capable active verified administrator. Every retained user foreign-key history domain is explicitly checked, including nullable uploader/approver/activity references. A schema-coverage regression detects newly added user foreign keys without retention coverage.

If there is history, the user is deactivated; identities, files, approvals, correspondence/tasks and audit attribution remain. Accounts with no historical references may be permanently removed; credentials, reset tokens, notifications and sessions are account resources, while earlier audit subject references remain historical. Administrative self-deletion always uses deactivation and then ends the session safely. No agent action deletes/deactivates a live account; concurrent application activity detected at the end of QA is recorded in Verification.

Self-service deletion also checks history before deleting or logging out. A historical account receives a controlled instruction to contact Super Admin for deactivation. This closes the earlier logout-before-FK-failure path and prevents nullable historical attribution from being erased through self-service. Unused account deletion and password confirmation retain their existing behavior.

The role page replaces technical permission lists with readable grouped checklists and important-permission indicators. Editing requires **both** `manage-users` and `manage-settings`, existing Super Admin authorization, a fixed official role name, registered web-guard permissions and acknowledgement. No permission or role is created or granted automatically. The action locks using the same order, rechecks fresh capabilities, retains at least one active verified administrator able to manage users/settings, audits atomically and clears permission caches even after rollback. Direct user permission grants are not edited. Policies, ownership, division and confidential boundaries remain authoritative even if a role receives extra capabilities.

New registered safe audit events: `USER_DELETED`, `USER_RETAINED_DEACTIVATED`, `ROLE_PERMISSIONS_UPDATED`. Payloads contain subject/actor references and only existing safe metadata; names, email, passwords, tokens, answers, notes and private paths are not added to audit metadata. These events also work with existing audit filters. Audit-write failure rolls the account/grant transaction back.

## Archives and public pages

Report archive UI adds a document icon, actual latest version number, retained initial uploader, creation date and a clear Lihat & unduh link to the authorized version screen. Versions are aggregated/eager loaded. Existing title/type/division/year/period/status filters remain.

Administrative archive retains the submission and outgoing-task domains separately on its existing screen. It gains a validated scoped division filter and clearer file/version/empty-state presentation. Division choices derive only from visible historical submissions. Outgoing tasks have no division ownership, so a division filter excludes them; their issuer/assignee boundary is unchanged. No bytes are copied and no archive engine is rebuilt.

Public PMB/KWI/KAL reuse the already implemented CMS hero, official manager/position/photo, scoped service/news/agenda and responsive ORMAWA components. V4 adds division-specific supporting accents, a geometric typographic hero fallback and card hover treatment. No fictional photo, name, organization, news, event or statistic is inserted. ORMAWA placement under PMB remains presentation/navigation only, not a change to institutional authority. Published/active/available predicates, old routes and private media validation are retained.

## Verification

| Final check | Result |
| --- | --- |
| Default SQLite full regression: php artisan test --compact -d memory_limit=512M | **PASS: 1,108 tests, 7,775 assertions, zero failures/errors/skips; 481.757 s.** Default SQLite :memory: configuration is unchanged. |
| Guarded isolated MySQL regression | **PASS: 446 tests, 3,042 assertions, zero failures/errors/skips; 214.425 s.** |
| node --test tests/Frontend/*.mjs | **PASS: 32 tests, zero failures/skips.** Six new frontend cases cover management interactions, navigation skeleton and exact workflow decision intent. |
| php vendor/bin/pint --test | **PASS.** |
| php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress | **PASS: zero errors.** No ignore or baseline changes. |
| npm.cmd run build | **PASS: 27 modules transformed, 7.18 s.** Existing optional Fontaine and plugin-timing notices are non-blocking; no package is installed. |
| Route inspection | **PASS: 212 routes, zero duplicate names.** Four new routes retain authenticated/verified role and permission checks; writes are throttled. |
| git diff --check | **PASS after final documentation update.** |
| Git safety | **qa/v1 at ed330b5; 60 modified tracked files, 57 untracked paths, zero staged files and zero deletions.** These totals include the 73 pre-task paths. All 73 remain present. |
| Browser/device verification | **PENDING: no enabled browser/app surface.** No visual pass or screenshot is claimed. |

The new feature file contributes **27 cases** for service/profile filtering/setup/activation/deletion, account retention/deletion/self-service/last-admin safety, registered role permissions and transactional audit rollback, schema retention coverage, scoped queue and archive views, and private-document policy boundaries. Older regressions remain enabled.

MySQL used only **lpka_management_v4_qa_20261019_f607fb44**. Its bootstrap guard asserted configured and actual SELECT DATABASE() names match that target and that application configuration is not cached. The selected suite covered Management V4, Admin V3, Service Master, Workflow, Submissions, Reporting, all Revision V2 tests, Revision V1 submission profiles/correspondence, public division pages and settings. This is a focused MySQL regression, not a claim that every SQLite case was rerun on MySQL. Database suites ran sequentially, followed by the build. npm.cmd invokes the normal build script while avoiding the PowerShell npm.ps1 execution restriction. Evidence and disposable test databases remain outside Git.

**Working database preservation observation:** intermediate checks matched all 55 protected table snapshots with zero new audit/job rows. The final check matched 54 tables but detected a changed users table and three appended audit rows; the original audit prefix still matched. User count remains seven. User ID 3 was set inactive, with audit actor ID 1: USER_RETAINED_DEACTIVATED and USER_ACCOUNT_UPDATED at 04:52:23 UTC, then another USER_RETAINED_DEACTIVATED at 04:53:04 UTC (11:52:23 and 11:53:04 WIB). No agent command or browser action submitted a live account mutation. The audit identifies the application actor, not which external caller initiated it. The change is retained and is not automatically reverted; a completely unchanged final users table is **not** claimed. All other original business/master rows, including roles/permissions/submissions/approvals/files, matched their snapshots; no job was appended and the working migration count remained 34.

The final read-only R6 reference audit covers **six physical domains / 20 stored files / 18 references**: zero missing, invalid or size-mismatched references. Two unreferenced files are retained. This verifies current reference integrity; it is not a new full backup/restore rehearsal or a before/after byte snapshot of this task.


Earlier focused execution passed **78 tests / 583 assertions / 83.764 seconds**. It preceded the final archive/permission-lockout/button refinements; the final full regression is authoritative. The first static analysis reported five type declaration/collection-shape errors in new code; they were fixed without ignores or baseline entries, then PHPStan passed.

Earlier presentation assertions now check the requested profile cards and the new scoped setup screen, including absence of the removed accordion. Existing service deletion tests now supply the required acknowledgement. Their original deletion, retention, audit and authorization assertions remain; no test is skipped or disabled. Legacy setup outcome messages remain visible through shared feedback.

The initial full run completed 1,107 cases and identified three fixture/presentation failures: an LPJ fixture did not use the required single-PDF requirement, a new link test compared source encoding instead of visible DOM text, and an older test still expected the removed inline setup form. These were corrected without weakening business validation or resource authorization. A subsequent intermediate rerun was deliberately stopped when the correspondence reactivation defect was identified; no pass result is claimed for that interrupted run. Focused verification after all corrections passed **33 tests / 286 assertions / 26.224 seconds**. The final full result above is authoritative.

## Manual QA and remaining configuration

CUA inventory on this task returned `apps: []`, `browsers: []`. No browser screenshot or interactive desktop/mobile result is claimed. Rendered feature tests and JavaScript unit tests do not prove visual/device quality or production readiness.

Use controlled nonconfidential test data and an institution-approved environment:

- Inspect dashboard, sidebar/drawer, queue status links, skeleton, confirmation focus/Escape, saved feedback and reduced motion at 360/390/768/1024/1440 px. Check other roles' existing dashboards and return-to-website links.
- Filter services across guest/account/external, inactive/archive and readiness states. Create each missing profile with approved choices, repeat safely, then edit requirements/workflow on that same record. Ensure no unrelated legacy service changes.
- Confirm red delete controls and cancellation. Verify unused vs historical account/service outcomes and last-admin denial. Verify failed confirmation leaves the session and historical data intact. Do not use real accounts for destructive QA.
- Review grouped grants with a second controlled administrator; verify student/division/private-document denials and all four role boundaries after changes. Test permission rollback and retained administrative access.
- Exercise configured admin→division and admin→division→head flows, latest decisions, examiner disclosure, revision/resubmission, distinct decision buttons, required notes and final completion. Compare timeline/files/approvals before and after.
- Inspect report versions/downloads and administrative division/year/type/search filters; confirm students/foreign divisions and unassigned task actors cannot read files. Physical ADUM delivery remains explicit staff attestation.
- Inspect PMB/KWI/KAL and ORMAWA with real published media and with missing-image fallbacks. Verify news/agenda publication boundaries, manager labels, cards and mobile navigation. Configure official photos/content through existing CMS.

Live LPJ/SK ownership, optional head stage and SK applicant requirements remain institutional choices until explicitly applied. Public hero/manager images depend on real CMS content. Deployment SMTP/reset delivery, upload server limits, off-site backups/key custody and actual restore scheduling retain their existing operational checks; V4 changes no deployment secrets or configuration.

Application guards protect normal interfaces/actions, not privileged SQL or unguarded custom code. Account retention must be extended when a new historical user-reference domain is added; its regression detects foreign keys, while future polymorphic history references require explicit review. Sequential locks/constraints are tested; no concurrent stress test, physical-delivery proof, malware scan or production release is claimed.

Recommended next step: review the diff, apply approved institutional configuration, perform the manual desktop/mobile checks and then separately authorize any commit/release. Proposed commit message: `feat: unify service management and refine secure administrative workflows`.

## Scoped file inventory

The inventory below compares against the saved pre-V4 working state, including already-untracked V3 files. It does not misattribute earlier work to V4.

V4 creates **20 files** and modifies **47 existing files** relative to the pre-task state. No file is deleted; no migration, seeder, role, permission definition or dependency is added.

Created:

- `app/Actions/Users/DeleteUserAccountAction.php`
- `app/Actions/Users/SaveRolePermissionsAction.php`
- `app/Http/Requests/ServiceMaster/ServiceLifecycleRequest.php`
- `app/Http/Requests/Submissions/WorkflowQueueRequest.php`
- `app/Http/Requests/Users/DeleteUserAccountRequest.php`
- `app/Http/Requests/Users/SaveRolePermissionsRequest.php`
- `app/Services/Users/PermissionPresentation.php`
- `app/Services/Users/UserRetention.php`
- `docs/UI_UX_MANAGEMENT_V4.md`
- `resources/css/management-v4.css`
- `resources/js/management.js`
- `resources/views/components/management-empty.blade.php`
- `resources/views/components/management-illustration.blade.php`
- `resources/views/components/management-loading.blade.php`
- `resources/views/dashboards/status-visual.blade.php`
- `resources/views/service-master/lifecycle-actions.blade.php`
- `resources/views/service-master/profile-setup.blade.php`
- `resources/views/users/delete-account.blade.php`
- `tests/Feature/Design/ManagementV4Test.php`
- `tests/Frontend/ManagementTest.mjs`

Modified:

- `app/Actions/Services/ChangeServiceLifecycleAction.php`
- `app/Actions/Services/SetupRevisionV2ServicesAction.php`
- `app/Http/Controllers/AdministrativeArchive/AdministrativeArchiveController.php`
- `app/Http/Controllers/ServiceMaster/OperationalServiceSetupController.php`
- `app/Http/Controllers/ServiceMaster/ServiceTypeController.php`
- `app/Http/Controllers/Submissions/SubmissionController.php`
- `app/Http/Controllers/Submissions/SubmissionWorkflowController.php`
- `app/Http/Controllers/Users/UserManagementController.php`
- `app/Http/Requests/AdministrativeArchive/ArchiveIndexRequest.php`
- `app/Http/Requests/ServiceMaster/ServiceIndexRequest.php`
- `app/Http/Requests/ServiceMaster/SetupRevisionV2ServicesRequest.php`
- `app/Livewire/Settings/DeleteUserForm.php`
- `app/Policies/UserPolicy.php`
- `app/Services/AdministrativeArchive/AdministrativeArchiveQuery.php`
- `app/Services/Audit/AuditRecorder.php`
- `app/Services/Dashboards/AdminOverviewQuery.php`
- `app/Services/InternalTasks/InternalTaskQuery.php`
- `app/Services/PublicWebsite/ServiceIntakeAvailability.php`
- `app/Services/Reporting/ArchiveQuery.php`
- `app/Services/Users/UserManagementQuery.php`
- `resources/css/app.css`
- `resources/css/public-divisions.css`
- `resources/js/app.js`
- `resources/js/dashboard.js`
- `resources/views/administrative-archive/index.blade.php`
- `resources/views/administrative-archive/outgoing.blade.php`
- `resources/views/components/admin-workflow.blade.php`
- `resources/views/components/submission-records.blade.php`
- `resources/views/dashboard.blade.php`
- `resources/views/layouts/app/admin-navigation.blade.php`
- `resources/views/layouts/app/sidebar.blade.php`
- `resources/views/livewire/settings/delete-user-form.blade.php`
- `resources/views/public/division.blade.php`
- `resources/views/reporting/archives/index.blade.php`
- `resources/views/service-master/feedback.blade.php`
- `resources/views/service-master/index.blade.php`
- `resources/views/service-master/service-form.blade.php`
- `resources/views/submissions/show.blade.php`
- `resources/views/submissions/workflow-queue.blade.php`
- `resources/views/users/access.blade.php`
- `resources/views/users/edit.blade.php`
- `resources/views/users/index.blade.php`
- `routes/service-master.php`
- `routes/users.php`
- `tests/Feature/RevisionV2/PublicServicesTest.php`
- `tests/Feature/RevisionV2/ServiceMediaFollowupTest.php`
- `tests/Frontend/DashboardNavigationTest.mjs`
