# Dashboard Analytics — Super Admin, Kepala Bagian, Kepala LPKA

Baseline: `qa/v1`, commit `2ff57d5`, clean working tree. This revision changes the three operational dashboard overviews. The student dashboard, sidebar/navigation, service channels, workflows, historical decisions, achievement verification/scoring, soft deletion/recovery, and publication settings remain unchanged. No migration, seeder, role or permission is added. No working-database records or uploaded files are edited.

## Interface and implementation

All three roles use shared Blade analytics components: a compact heading, global filters, six summary metrics, responsive charts, and a bounded action center. Navy identifies the institution; blue denotes general counts, green completion/verification, orange waiting, red revisions/problems, purple achievements, and cyan trends. Charts have legends, tooltips, labelled canvases, expandable accessible data tables, and actual empty states. Small screens stack chart panels and use two-column metrics. Motion preference disables chart animation and hover movement.

Chart.js 4.6.1 (MIT) and its color dependency are added. The project had no existing chart library. Chart.js integrates with the existing vanilla JavaScript/Vite build; no SPA framework, CDN or remote chart service is used. The chart module is loaded only when an operational analytics dashboard exists. The existing student dashboard does not load it.

`GET /dashboard` retains its route, authentication, verified-email requirement, dashboard policy and private/no-store/noindex middleware. An `Accept: application/json` request receives authorized analytics and escaped server-rendered Blade content for AJAX updates. Students cannot use the analytics JSON projection. Their HTML dashboard continues to use the existing achievement dashboard and ignores operational analytics inputs, including forged academic-year/ownership parameters.

Filter changes update the content without reloading the surrounding layout. URLs preserve selections for reload/back/forward navigation. Pending requests are aborted; a generation check prevents older responses from replacing newer data. Invalid filters leave the last successful content visible with a concise error. Livewire navigation aborts requests, destroys chart instances, and removes listeners. Native GET filtering and chart data tables remain available if the enhancement cannot load.

## Filters and definitions

- Submission period defaults to six calendar months ending in the current WIB month. Choices are one, three, six or twelve months, anchored to the selected month/year, or an inclusive custom date range of at most 730 days.
- Submission periods use `submitted_at`, convert WIB day boundaries to the configured storage timezone, and exclude drafts. Monthly buckets use the same timezone boundaries on SQLite and MySQL. A missing submission date is not replaced by a fabricated historical date.
- Status describes the current state of that submitted cohort, not reconstructed historical status. Division uses the submission's stored division, including when a service has subsequently moved.
- Completion rate is completed submissions divided by the selected cohort total. No denominator produces an em dash. Division duration is the average elapsed days from submission to completion for completed cohort rows with valid timestamps; no sample produces an em dash. The completion trend plots those cohort rows' completion dates inside the selected period.
- Division/service/status filters apply before all relevant submission metrics, charts, recent records and workflow actions. The current-month division metric is the intersection of the selected cohort and the current WIB calendar month.
- Achievement filters are a separately labelled academic year and verification status. Submission calendar/division/service/status filters do not invent division ownership or change the academic ranking. The default achievement year is the existing active year. If none exists, year-based data is empty and labelled unconfigured.
- Recorded achievements include pending and verified records, excluding archived and soft-deleted rows through the existing query. Assigned academic years are preserved. A legacy unassigned record is counted by its activity/certificate date when that date falls within the selected existing year; this is a read-only projection, not a backfill or score assignment.
- Achievement trends use activity date with certificate-date fallback, and current verification status. They are not a timeline of verification decisions. Verified counts are status counts; they are not a promise that every verified row has eligible points.
- Top five uses the existing official internal ranking and current eligible scores for the selected academic year, independently of submission filters, achievement status or list pagination. It never sums across years, invents scores, publishes NIMs, or changes public identity/publication settings. Missing-point diagnostics link to the existing achievement screen.
- No semester selector is introduced: submissions have dates and achievements have configured academic years, but neither has an authoritative semester classification. No change percentages are invented.

Super Admin receives submission totals, own configured-step queue, revisions, completions, recorded achievements and verified achievements. Charts cover monthly intake, status, division/status comparisons (stacked), achievement levels/trends and the existing top-five ranking.

Division heads receive their own totals, configured-step queue, revisions, completions, current-month activity and average duration, plus monthly intake, status, completions and top-eight services. Only an authorized PMB head receives achievement summaries, year filters, charts and verification actions. KWI/KAL do not acquire achievement permissions.

Kepala LPKA receives institution totals/completions, own configured-step decisions, verified achievements, own accessible correspondence follow-ups and completion rate. Division comparison is grouped. Achievement levels count verified records. Correspondence charts count only currently authorized letters/dispositions; they do not imply every letter needs head approval.

## Authorization and confidentiality

Role precedence remains student, division head, Super Admin, then institution head. Mixed roles cannot widen a division boundary. Requests reject a foreign division filter, and queries independently enforce the actor's division. Foreign service IDs cannot widen the base scope.

Broad institution counts include non-identifying confidential aggregates. Neither snapshot-confidential nor currently confidential records expose titles, tracking codes, contacts, notes or links to institution viewers. A named-service filter excludes confidential records from institution aggregates. Service options expose only authorized historical services and safe active master names. An authorized division head retains access to their own confidential services.

Workflow action items reuse `SubmissionAccessQuery::workflowQueue`; recent links reuse `visibleTo`. There is no universal head-approval rule or workflow mutation. Achievement actions reuse existing role/capability access; institution heads see achievement analytics but do not receive a verification action.

Correspondence reuses current recipient/role/division checks. Internal instructions reuse `InternalTaskQuery` and exact issuer/assignee access. Task notes are not included. Task items are omitted under division/service/submission-status filters, since the task domain has no such relationship. No legacy V5 workflow mutation, ADUM feature or additional task engine is enabled.

Source tables are aggregated in SQL; chart buckets and output lists are bounded. Queue items are capped at four, recent submissions at four, pending achievements at three, task instructions at three, correspondence items at three and rankings at five. Relationships are not loaded per chart row. SQLite and MySQL use equivalent duration aggregate expressions; no schema or database collation is changed.

## Verification

Verification on 24 October 2026 used Herd PHP 8.4. Test databases are isolated from working MySQL `lpka_umtas`; the MySQL launcher asserts both configured and actual target `lpka_umtas_testing` before RefreshDatabase tests. Test runs are sequential to avoid competing fake-storage roots. Logs and preservation evidence remain outside Git in the Windows temporary directory under `lpka-dashboard-analytics-*`.

| Check | Final result |
| --- | --- |
| Focused dashboard/design/achievement/legacy internal operations | PASS: 424 tests, 4,453 assertions, 103.729 seconds. |
| Full SQLite regression | PASS: 1,501 tests, 11,640 assertions, 360.707 seconds. |
| Guarded isolated MySQL regression | PASS: 565 tests, 5,374 assertions, 429.520 seconds; target `lpka_umtas_testing`. |
| JavaScript suite | PASS: 93 tests, zero failed; sequential execution. |
| Pint | PASS: `php vendor/bin/pint --test`. |
| PHPStan level 7 | PASS: zero errors using the 512 MB limit and serial `--debug` execution; no baseline/ignore changes. |
| Production frontend build | PASS: 43 modules, 8.05 seconds; analytics is a separate 65.49 kB gzip chunk. Existing optional Fontaine/plugin-timing notices are non-blocking. |
| Route uniqueness/middleware | PASS: 255 routes, zero duplicate names; dashboard retains web/auth/verified/private-response middleware. No routes added. |
| Working data preservation / diff whitespace | PASS: all 19 snapshotted business/configuration tables retain row counts and raw-row hashes; `git diff --check` clean. New/modified files also pass UTF-8/BOM/trailing-whitespace checks. |

The complete suites were followed by a final targeted check of the analytics after tightening handled-letter action visibility: an already-handled head disposition stays in authorized history/recent records but leaves that head's pending action list. The final checks passed on **SQLite: 29 tests / 188 assertions / 11.203 seconds** and **guarded MySQL: 29 tests / 188 assertions / 64.398 seconds**.

New feature tests cover role-specific six-metric HTML/JSON equivalence, WIB boundaries/buckets, presets, filters, division/extra-role isolation, confidential redaction and service slices, historical division assignment, selected academic year/current ranking, PMB-only verification actions, exact task actors, current letter recipients, invalid dates/IDs/statuses, student/inactive/revoked denial, read-only legacy academic projections and bounded query growth. JavaScript tests cover chart options, URL encoding, request races, reset/error states, browser history, reduced motion and navigation cleanup.

Earlier dashboard tests are updated for the requested chart/action layout; their authorization, isolation, XSS, student ownership, historical data and operational-route assertions remain. Obsolete table/heading expectations are replaced by actual analytics/chart/action assertions. No test is skipped or disabled, and SQLite is retained.

## Remaining checks and limitations

- Browser inventory returned no available apps or browsers. Interactive desktop/mobile visual QA is **pending**. Feature rendering and JavaScript unit tests do not replace it.
- Manual checklist: compare the three dashboard roles at 1440/1024/768/390 px; verify the unchanged sidebar/drawer, chart labels and legends, keyboard/focus/expanded data tables, calendar and academic-year filter independence, loading/error/reset/back navigation, reduced motion, action links and empty states. Confirm PMB versus KWI/KAL and two different instruction recipients with controlled test accounts.
- Native GET filtering is the fallback; charts require JavaScript/canvas. Actual responsive layout and screen-reader use need manual confirmation.
- No live business data is created for chart demonstrations. Empty working-database submission charts are expected when no internal submissions exist in the selected period. An internal overview is not a new public statistics endpoint.
- Installation audit reports ten existing toolchain advisories (four moderate, one high, five critical) affecting unchanged dependencies including Vite/Vite Plus/concurrently and their transitive packages. Neither added Chart.js package appears in that audit. Dependency upgrades require a separate scoped review; no automatic audit fix is run.
- No load/concurrency stress test or production readiness claim is made. No commit, push or merge is performed.

## Files

Git inventory: **9 new files, 16 modified files, no deletions or staged changes**. Branch remains `qa/v1`; no automatic commit, push or merge.

Created: `app/Services/Dashboards/DashboardAnalyticsQuery.php`; `resources/views/dashboards/analytics.blade.php`, `analytics-content.blade.php`; `resources/css/dashboard-analytics.css`; `resources/js/dashboard-analytics.js`, `dashboard-chart-options.js`; `tests/Feature/Dashboards/DashboardAnalyticsTest.php`; `tests/Frontend/DashboardAnalyticsTest.mjs`; this document.

Modified: `DashboardController`, `DashboardRequest`, `DashboardQuery`, the bounded `AchievementLeaderboard::dashboardTop` read projection, `resources/views/dashboard.blade.php`, frontend entrypoints, `package.json`/lock, and the relevant existing dashboard/design/achievement/legacy submission tests. No model, workflow action, migration, seeder, policy, sidebar, student dashboard view, scoring service, secret or uploaded asset is changed.
