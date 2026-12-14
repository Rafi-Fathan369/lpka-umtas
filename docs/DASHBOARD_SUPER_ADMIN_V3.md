# Dashboard Super Admin V3

Implemented on 19 October 2026 on `qa/v1`, HEAD `ed330b5`. The initial working tree already contained the completed structure-reference and public division/ORMAWA refinements (21 modified and 12 untracked files). Those changes are preserved. No commit, merge or push is performed.

## Audit and scope

The audit read AGENTS, PRD, ERD, implementation plan, dashboard/design documents, service and approval code, role policies/actions, account settings and R6 backup documentation. Existing foundations:

- `DashboardQuery` already provides role-scoped submission aggregates and authorized queues, recent records and activity. Role precedence and confidential resource policies remain authoritative.
- Service master already supports information, ownership, document requirements, configurable workflow, lifecycle, operational setup and availability checks. The old list lacked search/filtering and the edit page presented configuration as a long form/table sequence.
- `UserPolicy`, Spatie's four roles, `manage-users` and `AssignUserRoleAction` existed, but a complete administrative account UI did not. No duplicate identity/permission engine is added.
- The old role action had no last-administrator protection. Self-service deletion logged out before deletion, and self-service email editing could remove verification from the sole operational administrator. These paths now use the same administrator guard for Super Admin accounts.
- R6 backup/restore tools and documented recovery procedures already exist. This request requires no schema change, migration, seeder, package or permission grant. There is therefore no schema deployment or destructive database operation to rehearse. Existing migrations and uploaded files remain intact.

The implementation adds account screens around existing policies and role actions, without modifying institutional SOP, service requirements, approval transitions, historical decisions, private document authorization or public content.

## Dashboard and navigation

Super Admin sees database-derived totals for submissions, new submissions, review, revision, completed/rejected records, its actual examination queue, active services and registered users. Service/user metrics are omitted when the corresponding management capability is revoked. Existing submission totals retain their prior non-draft/confidential aggregate semantics; no applicant identities are added to confidential aggregates.

Perlu Tindakan links to the authorized examination queue, active services failing the existing readiness check, and the actor's own internal tasks requiring preparation/revision/handover/completion. Task count uses `InternalTaskQuery::visibleTo`, not a broad administrative task scan. Counts are not invented. Approval remains separate from physical delivery and completion.

Super Admin navigation groups operational work, service management, users/access, agenda/questionnaires, public website/organizations, reports/archives and settings. Existing links and gates are retained. Public website/settings groups can be expanded/collapsed through installed Flux disclosure components and start expanded. User list and role-permission information are separate destinations, without duplicate account modules. Other roles keep their prior navigation partial and dashboard behavior. The existing Flux sidebar owner, mobile focus handling, return-to-website links and account menus remain unchanged.

Functional blue, teal, amber, violet, red and neutral tones distinguish actions/statuses. Text/icon labels accompany color. Existing typography and official branding remain. New CSS is scoped to `av3-*` authenticated components and does not introduce a new shell/grid, dark-mode behavior or public stylesheet override. Native anchors/disclosures, existing confirmation dialog, 180 ms optional hover transitions and reduced-motion media queries avoid a new JavaScript dependency.

## Service management and workflow

Service list summary partitions all service definitions into ready, active-needing-configuration and inactive/archived. Readiness is calculated using `ServiceIntakeAvailability::ready`; the interface does not introduce another acceptance rule. Existing advisory `missing()` messages remain visible on edit, including editorial/publication suggestions which are not all intake blockers.

Search handles literal name/code text. Division, active/inactive/archived status and readiness filters are validated and retained during 15-row pagination. Summary counts remain global and are labelled accordingly. Readiness scans master records in batches of 100 with relationships loaded; paginated rows display cached results from that scan and actual workflow counts. No submissions or private document contents are scanned for service readiness.

Five numbered links navigate to Information, Responsible Division, Documents, Approval Flow and Publication/Readiness. All content stays available without a JavaScript wizard. Native `form="service-settings-form"` associates publication checkboxes and the final save button with the original service update form. Required fields, request names, CRUD actions, lifecycle safeguards and backend validation remain intact. New services show clear instructions to save before adding documents/workflow.

`ServiceConfigurationChecklist` reuses the existing profile validator and availability service. Optional zero-document standard services are not incorrectly treated as invalid. LPJ/correspondence PDF rules and SK required-document checks are reused. Step indicators are navigation aids; they do not replace server readiness.

Workflow circles reflect actual stored step order, role, required/optional flag, description and division responsibility. Clicking a circle opens a native detail panel. Missing ordinary workflow is labelled Perlu Konfirmasi. External services and correspondence explain their existing channels rather than acquiring an automatic approval sequence. Existing tables/edit controls remain available under the original restrictions on in-use definitions.

Authorized Super Admin submission details also show actual current step/status and latest recorded decision per configured step, including revision/rejection and WIB decision time. Historical approval is explicitly labelled a last recorded decision; it does not imply current-round completion. No decision mutation exists inside the visualization. Existing approval forms/policies remain authoritative, and no universal Super Admin → Bagian → LPKA flow is imposed.

## Account management and security

Seven routes reuse `UserPolicy` and `manage-users`:

| Method | Route | Purpose |
| --- | --- | --- |
| GET | `/dashboard/pengguna` | Name/email, role, division, account/verification filters; 20-row pagination. |
| GET | `/dashboard/pengguna/hak-akses` | Read-only actual permission grants for the four existing roles. |
| GET | `/dashboard/pengguna/{user}` | Explicit administrative profile fields and effective permission names. |
| GET | `/dashboard/pengguna/{user}/edit` | Account, role/division and reset request forms. |
| PUT | `/dashboard/pengguna/{user}` | Allowlisted profile fields and active state. |
| POST | `/dashboard/pengguna/{user}/role` | Existing role assignment action. |
| POST | `/dashboard/pengguna/{user}/reset-password` | Laravel password-broker reset notification. |

All routes require authentication, verified email, Super Admin role and `manage-users`. Controllers/requests/actions additionally authorize server-side. Responses use private/no-store/noindex headers. Mutations use existing write throttling; password-reset requests additionally have six-per-minute route throttling and broker throttling. CSRF and explicit accepted confirmation fields apply. Existing modal confirmation enhances the forms; server confirmation remains required.

The list projects administrative fields only, eager loads roles/division and derives last recorded login through a grouped audit subquery. It does not load passwords, remember tokens or two-factor secrets into the list. Unknown login dates say Belum tercatat; older unrecorded history is not fabricated. Detail pages do not link to private submissions/files merely because the actor can manage an account.

Account updates permit name, email, phone, NIM and active state. Credential/token/verification/role injection is rejected or excluded by allowlists. Email changes clear verification; status/email changes rotate the remember token. Existing active-account middleware and resource policies apply on subsequent requests. The interface does not manually verify an address or silently take over an account. Administrative account updates use database transactions and a safe `USER_PROFILE_ADMIN_UPDATED` audit without profile values in metadata.

Role changes use `AssignUserRoleAction`, accept only the four existing role names and require an active database division for Kepala Bagian. Other roles have no assigned division through this action. Current assignments are shown and explicitly replaced by one selected role; existing direct permission grants are preserved and shown read-only. Spatie permission cache is cleared. No role/permission catalogue is changed and no administrative permission is granted to another role. Historical submissions/approvals remain untouched.

`AdminAccountGuard` serializes administrative account/role changes on the existing `super_admin` role row, locks administrator/actor/subject records in ID order and reauthorizes a fresh actor under the lock. It prevents removal, deactivation or verification loss when no other active verified Super Admin with effective account-management access would remain. Inactive or unverified administrators do not satisfy that requirement. The self-service profile/email and delete paths share the guard for Super Admin, without requiring a management permission merely to edit one's own profile. Refusal occurs before logout/deletion and is displayed as an accessible error. Ordinary self-service account behavior is preserved.

Password reset uses Laravel's existing broker and notification. Admin does not choose a replacement password, see a token or receive an impersonation link. The original password stays unchanged until the recipient completes the normal reset flow. `USER_PASSWORD_RESET_REQUESTED` records the authorized intent before broker delivery; it does not claim successful inbox delivery. Broker throttling and mail failures return controlled messages, and unexpected delivery logs contain only an exception class. Tests fake notifications; no real user's password/email/role/status is changed by this task.

## Verification and data preservation

Herd PHP 8.4 is used. Default SQLite `:memory:` remains unchanged. MySQL tests use new isolated `lpka_admin_v3_qa_20261019_a753888c`; a bootstrap guard checks testing environment, configured and actual selected database before test resets. Suites run sequentially to avoid competing fake-storage fixtures. Logs/JUnit, guard and hashes remain outside Git under `%TEMP%/lpka-admin-v3-20261019` (default regression log also in `%TEMP%`).

| Check | Result |
| --- | --- |
| Full default `php artisan test --compact -d memory_limit=512M` | PASS: 1,081 tests, zero failed, 7,539 assertions, 156.055 seconds, exit 0. |
| Focused isolated MySQL: new V3 cases, foundation, service master, dashboard/design and settings | PASS: 187 tests, 1,399 assertions, 51.000 seconds, exit 0. |
| `node --test tests/Frontend/*.mjs` | PASS: 26 tests, zero failures/skips. Existing drawer/confirmation/public-navigation tests retained. |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS: zero errors, no baseline/ignores added. |
| Route/auth check | PASS: 208 routes, zero duplicate names, seven account routes with required middleware and write/reset throttles. |
| `npm.cmd run build` | PASS: 26 modules, 4.91 seconds. Existing optional Fontaine notice and plugin timing information are non-blocking. |
| `git diff --check` / untracked whitespace | PASS. No staged changes, deletions or automatic Git actions. |

All final checks passed. The last default SQLite regression and isolated MySQL run include the unverified-administrator name-edit regression, visible self-service errors and final sidebar/workflow rendering. Build ran after tests. No test is skipped, disabled or deleted; existing policy assertions remain intact.

`AdminV3Test` adds 26 cases covering real dashboard/readiness counts, literal filters, form associations, configured circles/current status and revision decisions, account projections/pagination/login time, audited edits and role/division changes, historical preservation, last eligible administrator, self-service bypass protection/visible errors, invalid roles/divisions, guest/other-role/revoked/stale-actor denial, broker-only password reset/throttle, secret injection, confidential file denial and failed-audit transactional rollback. Existing tests are retained without skips or weakened policy assertions. Two initial presentation regressions (mixed inline/block Blade compilation and lost guest-access label) were corrected. New fixture snapshots were normalized after database reload, and filtered-account assertions were scoped to the list instead of the authenticated header.

A read-only working-database snapshot covers 55 tables with raw original-column row hashes; runtime cache/locks/sessions and migration ledger are handled separately. Existing audit/job prefixes are checked explicitly and any runtime appends are reported instead of overwritten. Both post-implementation and final post-test checks matched all original rows with zero appended audit/job rows and all 34 working migrations unchanged. No migration, seed, live account mutation, password-reset notification or upload is executed on the working database.

## Manual QA and limitations

Browser inventory returned no browser/app surfaces. **Interactive browser/device QA is pending.** Feature-rendered HTML and JavaScript tests do not prove visual layout, keyboard behavior in the actual installed browser or email delivery.

Use controlled QA data in an isolated environment:

- Super Admin `/dashboard`: accurate cards, permission-revoked metric omission, priorities, queue, private aggregates and return-to-website links.
- `/dashboard/layanan`: search and combined filters, pagination, ready/incomplete/inactive/external states; desktop table and mobile records.
- Service create/edit: all five anchor targets, original metadata/publication save, document add/edit/delete, optional versus required documents, actual configurable flow, external/correspondence explanations and in-use workflow restrictions.
- Authorized submission detail: circle disclosure, current/revision/rejection/approved decisions, no decision change from visualization; confidential foreign resource denial.
- `/dashboard/pengguna`: every filter and pagination, names/email wrapping, active/verified states and last recorded login. Inspect detail/access matrix without secret fields.
- Controlled account edit: profile, email re-verification, activation/deactivation, four-role changes and active division selection. Verify confirmation/error messages, audits and unchanged historical approvals.
- With one eligible admin: reject demotion, deactivation, email change and self-deletion while keeping the session/data intact. With two: permit the first authorized change, then protect the survivor.
- Password reset: configure real deployment SMTP, request to a controlled account, verify delivery and complete the existing recipient flow; test throttling and delivery failure. Broker success alone is not proof of inbox delivery.
- Desktop/tablet/mobile at 360/390/768/1024/1440 px: Flux sidebar disclosure/drawer/focus/Escape, readable cards, horizontal/record tables, section anchors, dialogs, no overflow and reduced-motion preference.
- Other three dashboards, public division/ORMAWA pages, service intake, approval, correspondence, tasks/ADUM handover, private files and archives retain their existing behavior.

Role-permission display is read-only; a new raw permission-grant editor, impersonation, account deletion by an administrator, bulk account actions and new account provisioning UI are outside the requested operations. Existing registration remains. Institutional workflow/profile choices remain administrator configuration and are not fabricated. Last-admin safety applies to the normal guarded interfaces/actions; privileged SQL or unguarded custom code can bypass application guards. Sequential MySQL tests pass, but no concurrent load/stress test is claimed. Mail delivery and interactive visual QA remain deployment/manual checks. No production readiness, release, next design phase or automatic Git action is claimed.

Proposed commit message after review: `feat: refine super admin dashboard services and secure user management`.

## File inventory

Created (25):

- `app/Actions/Users/RequestUserPasswordResetAction.php`
- `app/Actions/Users/SaveUserAccountAction.php`
- `app/Http/Controllers/Users/UserManagementController.php`
- `app/Http/Requests/ServiceMaster/ServiceIndexRequest.php`
- `app/Http/Requests/Users/ManageUserRequest.php`
- `app/Http/Requests/Users/UserIndexRequest.php`
- `app/Services/Dashboards/AdminOverviewQuery.php`
- `app/Services/ServiceMaster/ServiceConfigurationChecklist.php`
- `app/Services/ServiceMaster/ServiceManagementQuery.php`
- `app/Services/Users/AdminAccountGuard.php`
- `app/Services/Users/UserManagementQuery.php`
- `resources/css/admin-v3.css`
- `resources/views/components/admin-metric.blade.php`
- `resources/views/components/admin-workflow.blade.php`
- `resources/views/dashboards/admin-priorities.blade.php`
- `resources/views/layouts/app/admin-navigation.blade.php`
- `resources/views/service-master/stepper.blade.php`
- `resources/views/users/access.blade.php`
- `resources/views/users/edit.blade.php`
- `resources/views/users/index.blade.php`
- `resources/views/users/navigation.blade.php`
- `resources/views/users/show.blade.php`
- `routes/users.php`
- `tests/Feature/Design/AdminV3Test.php`
- `docs/DASHBOARD_SUPER_ADMIN_V3.md`

Modified for this request (16):

- `app/Actions/Users/AssignUserRoleAction.php`
- `app/Http/Controllers/ServiceMaster/ServiceTypeController.php`
- `app/Http/Controllers/Submissions/SubmissionController.php`
- `app/Livewire/Settings/DeleteUserForm.php`
- `app/Livewire/Settings/Profile.php`
- `app/Services/Audit/AuditRecorder.php`
- `app/Services/Dashboards/DashboardQuery.php`
- `resources/css/app.css` (prior public imports preserved)
- `resources/views/dashboard.blade.php`
- `resources/views/layouts/app/navigation.blade.php`
- `resources/views/livewire/settings/delete-user-form.blade.php`
- `resources/views/livewire/settings/profile.blade.php`
- `resources/views/service-master/index.blade.php`
- `resources/views/service-master/service-form.blade.php`
- `resources/views/submissions/show.blade.php`
- `routes/web.php`

No existing file is deleted. Prior uncommitted structure/public work remains separate and preserved.
