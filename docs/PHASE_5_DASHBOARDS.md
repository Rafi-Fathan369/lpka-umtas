# Phase 5 — Role-Based Dashboards

Phase 5 replaces the starter dashboard placeholders with operational views for the four existing roles. It uses the Phase 1–4 models, authorization, histories, and database notifications. No new migrations, seeders, roles, permissions, dependencies, or workflow transitions are added.

## Architecture and entry point

`GET /dashboard`, still named `dashboard`, resolves through `DashboardController`, `DashboardRequest`, and `DashboardQuery`. The controller delegates data retrieval and rendering. `UserPolicy::viewDashboard` requires an active valid account, one of the four roles, and `view-submission`. Authentication, email verification, and the existing active-account middleware remain in force. Dashboard responses use the existing private/no-store response middleware.

`DashboardQuery` uses SQL status aggregates, grouped division/service counts, and a six-month aggregate trend. It does not load all submissions to count them. Recent records and workflow activity eager-load the displayed relationships. Submission lists, queue previews, notifications, activity, and aggregate breakdown tables have independent pagination names. Status and service filters apply only to the recent-submission list; totals and queues retain their complete authorized scope.

`SubmissionAccessQuery` provides policy-equivalent detail visibility and the shared current-workflow queue query. The Phase 4 queue controller now consumes the same query as dashboard counts and previews. It checks the current step's role, service ownership, actionable status, division, confidentiality, account state, and existing permissions. Approval actions and transitions remain in their existing Phase 4 actions.

## Role features

| Role | Metrics and operational information |
| --- | --- |
| mahasiswa | Own total submissions, processing, revision required, completed; recent owned submissions; recent own authorized notifications; Buat Pengajuan and Pengajuan Saya links. |
| super_admin | Institution totals, new/submitted, in review, revision required, completed, rejected, current authorized queue count; queue preview, recent authorized submissions and activity, counts by division and service. |
| kepala_bagian | Totals and status counts only for `user.division_id`; actionable review count and queue; recent authorized division submissions and activity; division service breakdown. |
| kepala_lpka | Institution totals and status counts; pending active Kepala LPKA approvals and queue; division/service breakdowns; six-month submission trend; recent authorized submissions and workflow activity. |

The sidebar follows the requested role menus. Profil links reuse the existing settings/profile route. Starter repository/documentation navigation is removed from the operational sidebar. Forms and tables use Indonesian labels, compact numeric summaries, dividers, restrained status colors, responsive grids, and horizontal overflow for tables. The trend uses six numeric rows with small comparison bars and requires no chart library.

## Authorization and confidentiality

- Mahasiswa queries filter by `submissions.user_id`. Notifications shown on this dashboard must belong to that user and reference a submission still visible to them; old reviewer notifications do not expand ownership.
- Kepala Bagian queries filter by the submission's saved `division_id`, including aggregates, previews, activity, and service breakdowns. Request parameters cannot replace that boundary. Service reassignment does not move historical submissions into another division's totals.
- Institution totals include confidential submissions only as non-identifying aggregate counts. Recent-submission lists, queue previews, filter options, and workflow activity exclude records where either the submission snapshot or the current service is confidential. Confidential titles, tracking codes, applicant identities, descriptions, files, and comments are not included in those lists.
- Workflow activity selects action and timestamp with an authorized submission reference. It never selects history notes, applicant/internal comments, or approval notes.
- Existing resource policies continue to authorize detail pages and downloads. The dashboard does not grant any additional ability.
- Multiple-role accounts use the same restrictive priority as `SubmissionPolicy::view`: mahasiswa first, then Kepala Bagian, then institution roles. Additional roles do not expand a student's or division head's dashboard scope.
- Queue counts require the active configured step. A service without a Kepala LPKA step, a future Kepala LPKA step, a revision still awaiting uploads, or a terminal submission is not counted as pending Kepala LPKA approval.

## Counting assumptions

1. Mahasiswa total includes their own drafts. Processing means SUBMITTED, IN_REVIEW, REVISED, or APPROVED. Revision and completed counts use REVISION_REQUIRED and COMPLETED.
2. Internal dashboards count requests that have been sent; DRAFT is excluded from internal totals and lists.
3. In-review metrics include IN_REVIEW and REVISED, because a fully uploaded revision is waiting for resumed review. Queue counts independently use the Phase 4 actionable statuses and current responsible role.
4. Status totals include authenticated and guest submissions within the user's scope. Division grouping always uses the submission's saved division.
5. The monthly trend includes the current month and five preceding months, uses `submitted_at`, fills empty months with zero, and uses the application's existing timezone. Confidential records contribute only to counts.
6. Lists show a bounded page of recent records; pagination exposes older authorized records. Aggregate breakdowns show categories with submitted requests rather than unused zero-count master records.

## File inventory

Created:

- `app/Http/Controllers/DashboardController.php`
- `app/Http/Requests/DashboardRequest.php`
- `app/Services/Dashboards/DashboardQuery.php`
- `app/Services/Submissions/SubmissionAccessQuery.php`
- `resources/views/dashboards/breakdown.blade.php`
- `resources/views/components/submission-status.blade.php`
- `tests/Feature/Dashboards/RoleDashboardTest.php`
- `docs/PHASE_5_DASHBOARDS.md`

Modified:

- `routes/web.php` — protected controller-based dashboard route.
- `app/Policies/UserPolicy.php` — dashboard authorization.
- `app/Http/Controllers/Submissions/SubmissionWorkflowController.php` — consume the shared queue query.
- `resources/views/dashboard.blade.php` — operational dashboard views.
- `resources/views/layouts/app/sidebar.blade.php` — role menus and one unread-count query.
- `tests/Feature/DashboardTest.php` — assign the existing mahasiswa role to the authorized-dashboard fixture.

## Verification

Verification uses Herd PHP 8.4 and the separate MySQL database `lpka_umtas_testing`. PHPStan's 512 MB limit is applied only to its CLI invocation. The existing PHP configuration and `.env` are unchanged.

The new feature tests cover ownership and notification isolation, institution aggregates including confidential and guest records, both confidentiality flags, head-of-division isolation and historical ownership, pending Kepala LPKA accuracy, authorized workflow activity, monthly boundaries, filters and pagination, role/capability rejection, multiple roles, query/policy parity, and query growth as list rows increase. The previous phase tests remain enabled.

Verified on 2026-10-07:

| Check | Result |
| --- | --- |
| `php vendor/bin/pint --test` | Passed. |
| `php vendor/bin/phpstan analyse --memory-limit=512M --no-progress` | Passed, zero errors. |
| Full MySQL `php artisan test --compact` | 201 tests passed, zero failures, 1,006 assertions; includes 14 new dashboard cases. |
| `npm run build` | Passed; the existing optional Fontaine fallback warning remains non-blocking. |
| `git diff --check` | Passed. |

The earlier dashboard-access fixture now explicitly has the seeded mahasiswa role. No previous tests are disabled or deleted. Feature tests exercise rendered pages and responsive layout markup; a separate manual browser/device review was not performed.

## Limitations

- Dashboard summaries use live database queries; no caching or report/export subsystem is introduced.
- The monthly trend is a fixed six-month operational summary. Historical report builders and PDF/Excel exports remain outside this phase.
- Confidential aggregate counts are deliberately available to institution roles; identifying content remains restricted to the applicant and responsible division head.
- No synthetic submissions or notifications are seeded into the development database.
