# Super Admin — Premium workspace and CRUD corrections

Implemented incrementally on the existing dirty `qa/v1` working tree, 20 October 2026. This supersedes the seven-destination sidebar presentation from `ADMIN_SIDEBAR_V1.md`; that document remains a historical record. Existing Phase 1–10, revisions, public pages, service rules and Proposal–LPJ H+7 behavior are preserved. No commit, merge, push, role, permission, seeder, frontend framework or dependency was added.

## Problems and final approach

The old overview repeated white metric cards, status summaries and shortcuts. Service management repeated LPJ/SK/correspondence profile cards alongside its table and showed both workflow nodes and a workflow table. Account creation had no administrative route/form. Service deletion treated an unused service's own configuration as a blocker. Administrative account deletion retained history only by setting `is_active=false`, so “Delete” did not remove that account from the ordinary account collection.

One shared design uses a navy priority area, a lime action surface, a flat statistic strip, a sage operations panel and compact neutral work areas. It uses real query data and local SVG document/workflow illustrations. There are no invented counts, people, photos, services or approvals.

## Navigation and pages

- Exactly five top-level destinations for a fully authorized Super Admin: **Dashboard, Pengajuan, Layanan, Pengguna, Administrasi**. Revoked capabilities still hide their destinations. The existing header bell, account menu and bottom website return remain.
- Administrasi is a gated destination directory for correspondence, internal tasks, CMS, ORMAWA, news, agenda, questionnaires, archives, reports, audit, integrations and existing AI tools. CMS's existing section navigation retains every authorized master/content screen. Features were moved, not removed.
- Pengajuan opens an **all authorized non-draft ordinary submissions** view through the existing queue route's validated `scope=all`. Its tabs retain the existing action queue, new/review/revised filters and monitoring module. Authorization is applied before the scope/filter; confidential records remain excluded where the existing policy excludes them. Correspondence keeps its own module.
- Dashboard separates priorities, compact totals, tabbed queue/recent submissions, operational configuration counts and an activity timeline. It avoids rendering the old repeated shortcuts/status-card grids for Super Admin. Other role dashboards retain their existing content.
- Layanan has a five-column list: name, division, status, readiness and actions. The duplicate profile cards are removed; a compact profile-configuration disclosure preserves their existing setup routes. Correspondence records link to the actual correspondence module when authorized, with their correct configuration still accessible.
- Kelola Layanan has four functioning progressive-enhancement tabs: **Informasi, Persyaratan, Workflow, Pengaturan**. Information includes owning division; Proposal–LPJ policy/publication settings remain under settings. The original forms/field ownership and server-side validations are retained. Invalid required fields reveal their panel.
- Workflow configuration uses clickable visual nodes with existing edit/delete actions inside node details. The duplicate workflow table is removed. Submission progress remains a read-only projection of configured steps and separately recorded decisions. Applicant/decision rules, role/division ownership, optional head steps and actual-end-date-based H+7 calculation are unchanged.
- Pengguna now supports create, list/search/filter, edit, existing role assignment, activation/deactivation, reset and actual delete. A retained-account filter distinguishes deleted identities from merely inactive accounts.

## CRUD and historical retention

`CreateUserAccountAction` reauthorizes a fresh verified actor, validates an existing official role and active head division, rejects duplicate email identities including retained users, hashes the initial password and uses the existing role-assignment transaction/guard. New email addresses remain unverified. No real account was created during implementation and no external email was sent by the agent.

`ChangeServiceLifecycleAction` keeps activate/deactivate/archive separate from delete. A service with submissions, linked Proposal–LPJ policy/history, knowledge references, or referenced requirements/approval steps is blocked with a concrete reason. An unused service can be permanently deleted, including its own unreferenced requirements/steps, in one transaction through model hooks and audits. Failed audited writes roll back. Direct model deletion with configuration remains guarded; the authorized cleanup action performs the ordered removal. Red delete controls still require confirmation.

`DeleteUserAccountAction` permanently removes an unused account. When historical references or self-deletion require retention, it now performs a **real soft delete**, revokes active access/remember token/sessions/reset tokens and preserves the user row, pivots, approvals, files, audit and attribution. Ordinary queries/authentication/binding exclude deleted accounts; `canAccessApplication()` also denies a trashed instance. Historical `belongsTo(User)` relationships explicitly include retained identities so reviewer/uploader names are not lost. Last active verified capable Super Admin protection remains. Self-service historical deletion restrictions remain; unused self-service removal retains its earlier permanent-delete behavior.

The new registered audit event is `USER_SOFT_DELETED`; existing `USER_RETAINED_DEACTIVATED` log records and event registration are retained. No historical audit or approval was rewritten. No deleted-account restoration, impersonation, bulk deletion or new institutional workflow was added.

## Safe schema deployment

One additive migration: `2026_10_20_000002_add_soft_deletes_to_users.php`, adding nullable `users.deleted_at`. No destructive migration, table reset or automatic data cleanup was used.

Before applying only this migration, an operator helper checked Laravel `local`, actual MySQL `127.0.0.1`, actual `SELECT DATABASE() = lpka_umtas` and server/computer hostname agreement. Existing user columns were hashed before/after, alongside business table/schema snapshots and foreign-key validation. Result: **all existing user values and business tables unchanged; seven accounts, eleven then-current services, zero submissions, 139 retained audit rows, 36 migrations**. All old users have null deletion timestamps. Super Admin access remains allowed. Runtime cache/session tables were excluded from business snapshot claims. The guarded evidence is outside Git at `%TEMP%/lpka-premium-preservation.json`.

## Motion and responsive behavior

The existing Flux mobile drawer/focus/Escape/inert logic remains. A desktop compact-sidebar toggle changes the shell track, retains accessible navigation names and remembers preference per session; mobile keeps full labels. No browser-only storage exception can prevent the page from initializing.

`premium-admin.js` attaches actual staggered entrance, tab-panel transitions, feedback entrance, modal entrance and responsive sidebar controls. CSS adds restrained hover lift/shadow, modal exit, toast entrance, workflow progress/pulse, loading and empty-state motion. Transitions use a shared 220ms rhythm; entrance is 360ms and staggered. Reduced-motion preference disables/cancels animations. Tabs support keyboard arrows/Home/End, deep links, invalid-field revelation and navigation cleanup. Without JavaScript, form sections remain visible and functional.

## Validation and manual QA

Tests cover all five destinations and retained hub links, real submission filters/monitoring scope, account creation and head division validation, soft/hard delete distinction, deleted login/binding denial, retained approval identity, last-admin guard, configured service deletion vs deactivation, history refusal and audit-failure rollback. Existing Phase 1–10/revision/design/security tests remain included in the full regression run. JavaScript tests cover actual panel switching, keyboard focus, compact sidebar, cleanup, stagger and reduced motion.

Final results are recorded after execution below. Browser tooling has no available browser/session in this environment; no screenshot or interactive device QA is claimed.

| Final check | Result |
| --- | --- |
| Full default SQLite regression | **PASS: 1,151 tests, 8,061 assertions, 210.527 seconds**, zero failures/errors |
| Isolated MySQL CRUD/navigation/service/H+7 selection | **PASS: 109 tests, 737 assertions, 78.307 seconds**; guarded configured/actual database `lpka_premium_testing_20261020_4749bd89`, environment `testing`; working business data unchanged |
| New CRUD cases after fixture corrections | PASS: six tests / 51 assertions; also included in the passing full run |
| JavaScript | **PASS: 39 tests**, zero failures/skips |
| PHPStan | PASS, zero errors; one missing request return-value annotation corrected, no ignore/baseline added |
| Pint | PASS |
| Production frontend build | PASS, 30 modules, 6.12 seconds; existing optional Fontaine notice is nonblocking |
| Routes | 218 routes, zero duplicate names; new user-create/store and Administration routes retain auth/verification/policies, private headers and write throttling |
| Local server rendering | Eight main pages returned 200 against existing development data with an in-memory authenticated context; all business snapshots unchanged |
| Migration and preservation | Additive user column applied locally; old user values, business data, audit and foreign keys verified as preserved |
| `git diff --check` | PASS |

The first full run completed all 1,151 cases with 1,137 passed, 13 failures and one error. Old expectations still required the previous menu locations, six service columns, duplicated profile/workflow presentations, and permanent model deletion where user deletion now defaults to retention. Those expectations were aligned with the explicitly requested interface/soft-delete semantics. The FK test now explicitly exercises `forceDelete()` to retain its original database `SET NULL` check, while new API tests prove historical administrative deletions retain identities. The new fixture's missing division and fresh-vs-created attribute-order comparison were corrected. No test was deleted, skipped or disabled. The entire suite then passed as above.

The MySQL selection ran after SQLite tests finished to avoid competing fake-storage processes. It used a new isolated database, an explicit pre-RefreshDatabase connection/`SELECT DATABASE()` guard, process-local credentials that were not printed or saved, and 512MB child PHP memory. No reset targeted `lpka_umtas`. Protected logs/guard evidence remain at `%TEMP%/lpka-premium-qa-20261020`; full-run XML/logs remain outside Git. The isolated schema is retained for operator inspection. Local render evidence is `%TEMP%/lpka-premium-render.json`. Browser inventory returned `apps: []`, `browsers: []`; no screenshots were fabricated.

Manual checklist: desktop/full/compact sidebar; 320/375/768px drawer and header; queue/recent and service tabs including hidden invalid inputs; real nonconfidential create/edit/role/deactivate/delete flows in an isolated QA environment; retained-account view and login rejection; service deletion reasons and distinct archive/deactivate; workflow node details/editing; Proposal→activity confirmation→verification→LPJ→configured reviews; keyboard focus, reduced motion, messages and loading. Verify mail delivery for newly created users' normal email-verification flow before institutional use.

## File inventory

Created: `AdministrationController`, `CreateUserAccountAction`, `CreateUserAccountRequest`, the additive user migration, Administration hub view, premium dashboard view, user-create view, `premium-admin.css`, `premium-admin.js`, `PremiumAdminTest.php`, `PremiumAdminTest.mjs`, this document.

Modified: shared admin navigation/layout and entrypoints; dashboard, submission tabs/queue, service list/editor/workflow/lifecycle views and user views; user/service CRUD controllers/actions/requests/query and routes; `User` soft-delete/access behavior and historical user relationships; self-service unused-user removal; registered audit events; affected design/retention expectations and navigation tests. These changes preserve existing dirty work rather than resetting the repository.

## Follow-up — simple service creation (20 October 2026)

The create route previously reused the full saved-service editor. Its tab initializer also compared an empty URL hash with an anonymous panel's empty ID, incorrectly selecting Pengaturan. Creation now uses a dedicated view containing only name, code, description, owning division, Simpan and Batal. The server generates a slug when omitted, forces new services inactive and leaves Proposal–LPJ disabled on creation. Saving redirects to the exact newly created service's editor.

Saved services retain Informasi, Persyaratan, Workflow and Pengaturan. The Proposal Kegiatan → LPJ section is rendered only for a saved STANDARD service with code PROP; attempted policy changes on other services are rejected. Existing configurations and verified-actual-end-date H+7 calculations remain unchanged. Without a valid explicit panel hash or validation error, the editor opens Informasi; tab state is not carried between services.

Changed files for this follow-up: `ServiceTypeController.php`, `ServiceTypeRequest.php`, `service-master/service-form.blade.php`, `premium-admin.js`, `AdminV3Test.php`, `ServiceMediaFollowupTest.php`, `PremiumAdminTest.mjs` and this document. Created: `service-master/create.blade.php` and `ServiceCreateTest.php`. No migration, seeder, permission, dependency or working-database data change was made.

| Follow-up verification | Result |
| --- | --- |
| Service master, Admin V3, service/media and Proposal–LPJ feature tests | PASS: **138 tests, 853 assertions, 93.468 seconds**, isolated SQLite |
| Premium admin, management and Proposal–LPJ JavaScript tests | PASS: **12 tests**, zero failures/skips |
| Pint | PASS |
| PHPStan | PASS, zero errors |
| Production build (`npm.cmd run build`) | PASS: 30 modules, 15.40 seconds; existing optional Fontaine notice |
| `git diff --check` | PASS |

The full regression/MySQL results above belong to the preceding premium-admin task; this follow-up ran the relevant selection listed here. Interactive browser/mobile QA remains pending. No commit, push or merge was performed.
