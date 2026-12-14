# Dashboard Mahasiswa — Fokus Prestasi

Latest service card/photo/detail refinement: see [STUDENT_SERVICE_DETAILS.md](STUDENT_SERVICE_DETAILS.md). It replaces the earlier inline card requirements/form controls with shared public media and a separate detail page inside the dashboard.

Scope: the student dashboard and its sidebar. Existing changes in the working tree are preserved. No commit, push, merge, migration, seeder, permission grant, dependency or development-data update is part of this change.

## Interface

The student dashboard now opens with **Perjalanan Prestasimu**, the authenticated student's name, **Tambah Prestasi** and **Ajukan Layanan**. The achievement list remains accessible through Prestasi Mandiri and the latest-records section. Ajukan Layanan opens the authenticated dashboard catalogue described in the latest follow-up below. Four compact metrics show Total Prestasi, Menunggu Verifikasi, Terverifikasi and Total Poin. The first three cover all academic periods, excluding archived and soft-deleted entries, labelled **Seluruh periode · entri aktif**. Corrections remain part of the pending count and have a separate visible follow-up link, rather than being counted twice.

Peringkat Saya shows the active academic year, university rank, own eligible points and the number of verified achievements in that year. The year label is shortened for display; stored period dates/names are unchanged. Points retain integer-cent precision and display meaningful decimal digits only. No GET request calculates or changes stored scores.

The latest five records show competition, level, award, activity date (certificate date/year fallback), verification/correction status, own eligible points and authorized detail/edit links. Up to three current correction items show applicant correction notes and an authorized repair link; the existing filtered list exposes any remaining items. Only NOTE/REOPEN history events from the current revision are projected into that panel. Other history metadata/snapshots and arbitrary internal notes are not projected. No empty correction panel is displayed.

The student sidebar contains Dashboard, Prestasi Mandiri, Layanan LPKA, Notifikasi, gated Bantuan AI and Pengaturan Akun; Kembali ke Website sits at the sidebar bottom. Existing mobile drawer, notification bell and account controls remain. Layanan LPKA and Ajukan Layanan open the same authenticated dashboard page.

Legacy submission statistics, lists, filters, shortcuts and submission CTAs are no longer rendered or queried by the student dashboard. Historical submissions, files, histories, notifications and their existing authorized routes remain untouched. Other roles retain their existing dashboard/query/navigation branch.

The student-only CSS uses the existing font and local Lucide outline icons, navy/gold/neutral colors, thin borders, restrained radii, responsive grids and reduced-motion support. No fictional achievements, photos or statistics are introduced.

## Data and security

`AchievementQuery::records` remains the ownership source: owner or explicitly linked group member, with no automatic access through a matching NIM. Each event is counted once without joining participant rows into totals. Pending includes corrections; verified records remain locked by the existing policy. Explicit group members can view but do not gain owner edit rights.

`AchievementLeaderboard::personalUniversity` reuses the existing public university cohort and ranking expression, including eligible historical participants. It filters to the authenticated student **after** ranking. It does not expose other participants, change public publication settings or modify existing internal/public leaderboard behavior. This avoids the old account-only rank differing from the university public rank. The dashboard shows only the student's own result even when publication is disabled. A public leaderboard link is offered only for a published active period and an active PMB page. No unavailable or zero-point rank is invented.

Scoring, effective dates, academic-year policy, verification, private evidence, soft-delete/recovery, AI, account settings and external services are reused unchanged. A mixed-role account that fails existing achievement access receives an unavailable state and no achievement data.

## Files

Created:

- `app/Services/Dashboards/StudentAchievementDashboard.php`
- `resources/views/dashboards/student-achievements.blade.php`
- `resources/views/layouts/app/student-navigation.blade.php`
- `resources/css/student-achievements.css`
- `tests/Feature/Dashboards/StudentAchievementDashboardTest.php`
- `docs/STUDENT_ACHIEVEMENT_DASHBOARD.md`

Modified for this task (some already contained earlier work):

- `app/Http/Controllers/DashboardController.php`
- `app/Services/Dashboards/DashboardQuery.php`
- `app/Services/Achievements/AchievementLeaderboard.php`
- `resources/views/dashboard.blade.php`
- `resources/views/layouts/app/navigation.blade.php`
- `resources/views/layouts/app/sidebar.blade.php`
- `resources/css/app.css`
- `tests/Feature/Dashboards/RoleDashboardTest.php`
- `tests/Feature/Design/DashboardDesignTest.php`
- `tests/Feature/Design/DashboardMobileRefinementTest.php`
- `tests/Feature/Achievements/AchievementRecoveryTest.php`

Earlier student-only submission UI expectations are updated to assert the requested retirement and preserved historical data. Other-role and authorization regressions remain.

## Initial achievement dashboard verification

Final verification on 24 October 2026, using Herd PHP 8.4 and a 512 MB test process limit:

| Check | Final result |
| --- | --- |
| Relevant SQLite `:memory:` feature suite | **PASS: 272 tests, 2,293 assertions, 69.241 seconds.** Covers Dashboards, DashboardDesign, DashboardMobileRefinement, all Achievements, Dashboard access, Authentication, public university podium, AI and ServicePortal. |
| Guarded isolated MySQL suite | **PASS: 96 tests, 966 assertions, 141.125 seconds.** Covers student overview, all role dashboards, points, achievement security/recovery and public university podium. Configured and actual database verified as `lpka_umtas_testing` before test resets; loopback/testing guards apply. |
| JavaScript regression suite | **PASS: all 84 tests**, including shared dashboard drawer/navigation interactions. |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS, level 7, zero errors. |
| `npm.cmd run build` | PASS, 36 modules, 7.38 seconds. Existing optional Fontaine/plugin timing notices are non-blocking. |
| `git diff --check` | PASS. |
| Development data preservation | All **19 checked tables** retain identical row counts and hashes, including accounts, role/permission relations, service configuration, achievements, scores, academic years and policies. Existing public identity/publication configuration is unchanged. |

The new test file adds **11 cases** (including a two-case policy-date dataset): real student login/links/empty state; status counts and event deduplication; explicit group linking and denied unlinked access; foreign/deleted/archived isolation; historical-inclusive public rank parity; active-year totals; unavailable/future policies without GET writes; fractional group points; safe correction notes and locked verified data; bounded lists/forged filter denial; private file and notification isolation; own points when publication is disabled. Initial fixture failures were corrected using the actual staff-link and unified publication-setting mechanisms; no production access, calculation or verification rule was loosened.

Tests ran sequentially across databases, and the frontend build ran afterward. These are the relevant regression suites, not a claim that every repository test or live Google OAuth/browser journey was executed. Test logs, MySQL guards and the read-only preservation snapshot remain outside Git under the local temporary directory.

## Earlier follow-up — public service access (navigation superseded below)

The follow-up restores prominent service discovery while retaining the achievement dashboard design. It replaces the secondary hero action, adds the third sidebar item and inserts **AKSES LAYANAN LPKA** after the rank panel. There are still exactly two hero actions. The redundant catalogue footer link is removed.

`PublicSiteQuery::studentServices()` reads the same `ServiceType::publiclyAvailable()` catalogue scope: active, nonarchived, explicitly public and owned by an active division or the institution. Achievement-register entries are omitted from this preview because their dedicated dashboard area remains above it. At most six records are selected in stable name/ID order with their division eager loaded; the complete catalogue remains available through **Lihat Semua Layanan**. An empty preview keeps that catalogue entry point and does not invent services.

Each compact card uses the actual name, division, short public description and existing Lucide icon geometry. Icons vary by configured form profile/division for presentation only. External actions use the existing `ServiceType::externalSubmissionUrl()` and its HTTPS-only `SafeExternalServiceUrl` guard. The existing stricter HTTPS rule is retained. Links open with `target="_blank"` and `rel="noopener noreferrer"`, use the configured URL unchanged and append no student information. Missing or unsafe legacy URLs produce only a public information/detail link. Cards never generate `submissions.create`, Proposal/LPJ upload, workflow or letter-intake actions.

The existing large public photo card is not reused because it adds document-count/intake controls and photos inappropriate for this compact dashboard preview. The dashboard reuses the catalogue model/scope, public-description helper, external-URL helper and local icons without modifying public catalogue behavior. Public service detail pages and all existing retirement/authorization boundaries remain unchanged.

Cards use three desktop columns, two tablet columns and one mobile column. Borders, colors, typography, subtle hover transitions and reduced-motion handling remain scoped to the student overview. No database, service record, scoring, year, rank, verification, authentication or other-role dashboard change is made.

Follow-up files:

- Created `resources/views/dashboards/student-services.blade.php` and `tests/Feature/Dashboards/StudentServiceAccessTest.php` (six cases).
- Modified `app/Services/PublicWebsite/PublicSiteQuery.php`, `app/Services/Dashboards/StudentAchievementDashboard.php`, `resources/views/dashboards/student-achievements.blade.php`, `resources/views/layouts/app/student-navigation.blade.php`, `resources/css/student-achievements.css` and this document.
- Updated the existing student sidebar regression and the retired-module test's obsolete student submission-metric expectation; the latter now checks achievement totals, service access and preservation of both historical submission rows. Other-role and retired-mutation denial assertions are retained.
- No migration, seeder, dependency, permission, route or controller is added or changed.

Final follow-up verification on 24 October 2026:

| Check | Result |
| --- | --- |
| Relevant SQLite `:memory:` suite | **PASS: 164 tests, 1,787 assertions, 50.131 seconds.** Dashboards, dashboard desktop/mobile design, ServicePortal, RetiredProposal, AchievementPoints and AchievementRecovery. |
| Guarded isolated MySQL | **PASS: 48 tests, 418 assertions, 107.649 seconds.** New student service access, student achievement overview, ServicePortal and RetiredProposal; actual database checked as `lpka_umtas_testing` before resets. |
| JavaScript regressions | **PASS: 84 tests.** |
| Full Pint check | PASS. |
| PHPStan | PASS, level 7, zero errors. |
| Production build | PASS, 36 modules, 7.48 seconds; optional Fontaine/plugin timing notices remain non-blocking. |
| `git diff --check` and new-file whitespace/BOM checks | PASS. |
| Development preservation | All 19 checked tables retain identical counts/hashes; no master, achievement, score, user, role, policy or publication setting is modified. |

One initial test comparison captured a newly created model before database defaults were reloaded. The preservation fixture now reads a fresh database baseline before the request and compares the same representation afterward; no application behavior or security assertion was weakened.

The guarded read-only development check returns **four** real preview services and **zero** currently usable configured external form URLs among them. These cards intentionally offer information/detail links. An administrator must supply official URLs and the appropriate existing catalogue configuration before external-form actions can appear. No URL, service, workflow or configuration was fabricated or changed to fill the preview. The complete catalogue link remains available regardless of preview contents.

No automated browser/device surface was available (`apps: []`, `browsers: []`). Interactive visual and live external-form destination QA remain manual. No commit, push or merge is performed.

## Current follow-up — catalogue inside the student dashboard

The public-catalogue destination from the earlier follow-up is superseded. The hero action is now **Ajukan Layanan**, and it shares `student-services.index` with the Layanan LPKA sidebar item and Lihat Semua Layanan preview link. Normal student service navigation stays inside the existing dashboard shell, with the navy sidebar, header, account controls and active navigation state. Only an explicitly selected external form opens a new tab. Kembali ke Website remains a deliberate separate action.

New read-only route: **GET `/dashboard/layanan-lpka`**, name **`student-services.index`**. `StudentServiceController` renders the dashboard layout with the existing catalogue data. `StudentServiceIndexRequest` validates a maximum 100-character search and positive page numbers; invalid HTML requests return to this internal page with errors. Search and 12-row pagination retain active/public/division visibility. The title is **Layanan LPKA**, with **Pilih layanan kemahasiswaan dan akses formulir yang tersedia.**

`PublicSiteQuery::catalogue(..., student: true)` and the six-record dashboard preview now share the same private catalogue query builder and the existing `ServiceType::publiclyAvailable()` scope. Achievement-register entries retain their dedicated internal form and are omitted from this service preview/page. The public catalogue's default behavior is unchanged. There is no second catalogue table, configuration store or submission engine.

The shared `student-service-card` component provides names, division, short public descriptions, category icons and validated configured form URLs in both dashboard views. The complete page also displays actual requirement names and required/optional labels; only requirements beyond the first three use a small native disclosure to keep cards compact. Requirement/workflow configuration is not modified, and internal workflow names/instructions or submission records are not projected into these cards.

Valid external form actions point **directly** to `externalSubmissionUrl()` with `_blank` and `noopener noreferrer`; no homepage/public catalogue redirect handler or student query parameters are inserted. The established HTTPS-only validation is retained. Missing or invalid URLs show **Formulir belum tersedia**, with no fabricated link or broken action on the complete page. Preview information links point to the appropriate card anchor inside `/dashboard/layanan-lpka`. No service card points to the public detail page or any legacy internal intake route.

Authentication, verified email, private/no-store/noindex response headers and `UserPolicy::viewStudentServices` protect the new page. That ability reuses existing dashboard access and requires exactly one mahasiswa role; staff, inactive accounts, mixed roles and revoked dashboard capability are denied. Hero/sidebar visibility uses the same ability. No Spatie permission or role grant is added.

Created:

- `app/Http/Controllers/StudentServiceController.php`
- `app/Http/Requests/StudentServiceIndexRequest.php`
- `resources/views/dashboards/student-service-catalogue.blade.php`
- `resources/views/components/student-service-card.blade.php`

Modified for this follow-up:

- `app/Policies/UserPolicy.php`: one narrowly scoped read ability; existing abilities unchanged.
- `app/Services/PublicWebsite/PublicSiteQuery.php`: shared read query and student projection.
- `routes/web.php`: one authenticated/verified read-only route.
- `resources/views/layouts/app/student-navigation.blade.php`: internal target and active state.
- `resources/views/dashboards/student-achievements.blade.php`: hero destination/label.
- `resources/views/dashboards/student-services.blade.php`: internal preview navigation/shared cards.
- `resources/css/student-achievements.css`: scoped catalogue/search/requirements styling.
- `tests/Feature/Dashboards/StudentServiceAccessTest.php`: updated destinations plus 13 new cases covering the dashboard shell, direct URLs, requirements, unavailable URLs, search/pagination, validation, authentication and role denial.
- `tests/Feature/Dashboards/StudentAchievementDashboardTest.php`: updated sidebar/link expectations.
- This document.

No migration, seeder, dependency, database/configuration edit, Prestasi rule or historical approval change is made. Proposal/LPJ legacy mutation endpoints remain disabled. No commit, push or merge is performed.

Final verification for this follow-up on 24 October 2026:

| Check | Result |
| --- | --- |
| Relevant SQLite `:memory:` suite | **PASS: 177 tests, 1,866 assertions, 142.351 seconds.** Dashboards, desktop/mobile dashboard design, ServicePortal, RetiredProposal, AchievementPoints and AchievementRecovery. |
| Guarded isolated MySQL suite | **PASS: 61 tests, 497 assertions, 132.081 seconds.** Student service access, achievement dashboard, ServicePortal and RetiredProposal. Configured and actual database checked as `lpka_umtas_testing` before resets. |
| JavaScript regression suite | **PASS: 84 tests.** |
| `php vendor/bin/pint --test` | PASS. |
| PHPStan | PASS, level 7, zero errors. |
| Production frontend build | PASS: 36 modules, 9.35 seconds. Existing optional Fontaine/plugin timing notices are non-blocking. |
| Routes | Exactly one `student-services.index`, GET/HEAD, auth + verified + PrivateSubmissionResponse; zero duplicate route names. |
| `git diff --check` / new-file BOM and whitespace checks | PASS. |
| Development preservation | All 19 checked tables retain identical counts and hashes. No existing account, role, service, requirement, workflow, achievement, point, policy or publication configuration is altered. |

The live read-only check still finds four catalogue-preview services with zero currently usable external form URLs. The new internal page correctly displays their information and **Formulir belum tersedia**. Supplying official external-form URLs through authorized existing service configuration remains an administrative task; this implementation neither fabricates URLs nor re-enables internal intake to compensate.

Browser automation still exposes no apps/browsers, so interactive visual/device QA and actual external form submissions are not claimed. Final checks ran before handoff; no commit, push or merge was made.

## Manual QA and limits

The computer-use browser inventory returned no apps or browsers. Interactive visual/device QA is pending; rendered-response and responsive source checks do not replace browser QA.

- At 360/390 px, tablet and desktop widths, verify hero wrapping, four metrics, long competition/student names, rank and correction links without horizontal overflow.
- Open/close the mobile drawer with keyboard and touch; verify focus, active navigation, website return, notifications, AI and account links.
- With a real authorized student, inspect points and rank against the same published academic year; verify private evidence and editing through existing achievement screens.
- Check no-year/no-score/empty/correction/group-member cases and reduced-motion preference.
- Check Ajukan Layanan, the third sidebar item and Lihat Semua Layanan all keep the dashboard shell visible and highlight Layanan LPKA. Verify the six-card preview, paginated full list, search, requirement disclosure, three/two/one-column layout and direct external form new tabs. Retired Proposal/LPJ intake must stay unavailable.

No live student/user/profile, scoring rule, publication consent or academic-year configuration is changed. Institutionally approved configuration continues to govern whether scores/ranks/public links are available. The next step is manual student UI review with authorized accounts.
