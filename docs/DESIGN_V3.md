# Design V3 — Authenticated dashboards and administration

Branch: **design/v3**. Baseline: **4bfba63**, the committed Design V2 public-page checkpoint. Initial working tree was clean. Design V1/V2 public templates, logo bytes, business code, routes and database schema are preserved. No migration, seeder, permission change, package installation, commit, merge or push is part of this task.

**IMPLEMENTED:** shared authenticated design system, all four role dashboards, existing management screens, responsive navigation and explicit action confirmation.

**AUTOMATICALLY VERIFIED:** critical shell bugfix full suite **991 tests / 6,676 assertions**; **125 focused tests**, **23 JavaScript tests**, Pint, PHPStan and production build passed. Exact results are recorded below. Initial V3 and first mobile-refinement results remain as historical evidence; they did not prove rendered layout correctness.

**MANUAL QA PENDING:** interactive desktop/tablet/mobile visual and assistive-technology checks. Browser tooling failed before a page could be opened.

**DEFERRED:** new modules, backend dashboard aggregates, business changes, further design stages and release.

## Shared workspace

The active sidebar layout now uses the original official PNG at its intrinsic 1881 × 1881 ratio, displayed with contain sizing on a white background. Its accompanying text identifies LPKA UMTAS and the authenticated workspace. Navy navigation, restrained blue/gold current state, neutral content panels and thin borders replace the starter shell. Instrument Sans remains the application font; Georgia is used for page headings. Following the critical bugfix, authenticated main content is consistently light on **desktop and mobile**. Saved light/dark/system preferences remain available for other supporting pages and are not rewritten.

Navigation is grouped into Ruang kerja, Pengelolaan, Laporan & arsip, and Akun & sistem. Every module item retains the existing policy/gate checks. ORMAWA has a direct CMS link under its existing section gate. Existing settings/security/appearance routes are retained; a user/role CRUD interface is not invented. A persistent contextual header identifies the page, role and institution. Menu links provide aria-current for the active destination. Notifications use the existing unread count, without a new data query.

The direct named home link **Kembali ke Website** remains in the sidebar and mobile header for every role. It is not browser history and does not use Livewire navigation. Account settings and CSRF-protected logout remain available through desktop/mobile Flux menus.

Shared components:

- dashboard-brand: authentic logo and institution/workspace identity.
- dashboard-heading: semantic h1 and optional context.
- dashboard-table: labelled, focusable horizontal-scroll region with mobile guidance.
- dashboard-shortcut: authorized module links with concrete descriptions.
- dashboard-confirmation: native modal dialog, descriptive text and explicit Batal/Lanjutkan controls.
- Existing submission status, feedback, settings layout, return link and Flux controls are reused.

Secondary pages include a dashboard breadcrumb. Content uses consistent widths, spacing and a single restrained workspace surface rather than decorative KPI cards. Filters retain their existing request fields and meanings. Table headers have column scope; all original columns, links, versions and pagination remain.

## Role dashboards

The existing DashboardQuery data is used unchanged. Role precedence remains mahasiswa, kepala_bagian, super_admin, kepala_lpka for mixed assignments. Authenticated accounts without one of these roles receive the neutral label Akun terautentikasi; existing dashboard denial remains.

| Role | Presentation and scope |
| --- | --- |
| Mahasiswa | Own compact totals, service catalogue, a revision-filter link, own recent submissions, history/output access through existing detail screens and existing notifications. Administrative queues and archives remain absent. |
| Super Admin | Verification queue before operational shortcuts; actual submission totals/recent records, correspondence, assigned-task inbox, agenda, service master, public CMS and authorized reports. |
| Kepala Bagian | Actual assigned division name in the shell/dashboard, its review queue and existing scoped data, agenda/report shortcuts. One shared role/template works for PMB, KWI and KAL. |
| Kepala LPKA | Actual configured head-decision queue, institutional authorized overview, issued-task/review access, agenda and internal reports; existing monthly grouped submission trend remains. |

Queues, recent submissions, service/division grouped tables, monthly totals, workflow activity and notifications retain their original queries, filters and pagination. Confidential aggregates stay non-identifying; resource visibility continues to use existing backend checks.

The dashboard query does not supply correspondence/task/agenda summaries. These modules therefore have **authorized links**, not fabricated counters, previews or extra Blade queries. Head task document approval is performed on the existing task screen. Only configured service steps enter the head workflow queue.

## Existing screens covered

The shared system is applied to:

- Submission list, creation, detail/review, document versions/official outputs, history and workflow queue.
- Service master list, create/edit, requirements, workflow definitions and existing operational setup.
- Correspondence inbox, filters, detail, classification/disposition, documents and history.
- Agenda calendar/list, create/edit, detail/version history and administrative public-attachment review.
- Administrative archive and outgoing-document reference index.
- Internal-task list/create/detail, drafting/review/revision/approval, explicit physical handover, completion and file/history tables.
- CMS list/create/edit for registered public sections, including news and ORMAWA, existing media previews/recovery and upload fields.
- Questionnaire list/builder, questions/options/reordering and authorized result/response screens.
- Report archives list/upload/edit/detail, type management, operational aggregates and audit filters.
- Integration state/log list/detail and existing AI assistance/management/document/report/questionnaire controls.
- Notifications and Livewire profile/security/appearance settings, including existing passkey/two-factor/delete-account controls.

No action is removed, no field becomes optional/required, and no filter is repurposed. Original private download URLs and authorization remain. Upload controls are visually consistent and constrained to the viewport; the preexisting upload guard continues to run.

Consequential forms now carry explicit confirmation text for decisions, verification, sending, official-document release, task assignment/review/approval/handover/completion, correspondence disposition, operational setup, archive-index status and deletions. Existing delete confirmation wording is retained. The alternate authenticated header entry point now reuses the same shell instead of retaining starter repository/search placeholders. Dialog submission uses requestSubmit with the original submitter, preserving validation and button name/value. Ordinary save/upload/comment forms continue unchanged. Without the enhancement, inline native confirmation remains available on the annotated forms; existing lifecycle conditionals retain their original fallback behavior.

## Mobile and accessibility

The existing Flux sidebar owns viewport/state transitions. A small scoped enhancement observes its mobile attributes rather than creating another drawer state machine. Closed mobile content is inert; opening focuses the close button and makes background header/main inert. Tab/Shift-Tab cycle through visible sidebar controls. Escape, backdrop/close controls and following navigation links dismiss the drawer. Desktop mode clears mobile focus restrictions. Initialization is idempotent and listeners/observers are cleaned up after Livewire page replacement.

At narrow widths, the compact header exposes institutional context and the direct website-return action. The follow-up below introduces light surfaces, one/two-column metric cells, readable operational rows and stacked record tables. Complex tables retain labelled keyboard-focusable local scrolling. Filters/long metadata/file controls remain bounded. The calendar retains seven columns and scrolls locally. Controls have appropriate minimum touch heights. The native confirmation dialog fits within the dynamic viewport and scrolls when necessary.

Accessibility includes a skip link to main, one semantic page h1, labelled regions, column headers, visible focus outlines, escaped text, text alongside statuses, explicit close/account labels, keyboard dismissal/focus management and reduced-motion rules. Native Flux account menus and existing Livewire settings dialogs retain their behavior.

Intended QA widths: **320, 360, 375, 390, 428, 768, 1024 and 1440 px**. These are implementation breakpoints/QA targets, not a claim that browser screenshots were captured.

## Initial Design V3 verification — before mobile refinement

Initial V3 verification before the mobile refinement on **11 October 2026** used Herd PHP 8.4, the unchanged default SQLite test environment and a 512 MB child test limit. The final follow-up results are recorded in the mobile refinement section:

| Check | Result |
| --- | --- |
| Final full php artisan test --compact -d memory_limit=512M | **PASS: 979 tests, 979 passed, zero failures, 6,260 assertions, 298.357 seconds.** |
| Design + existing role-dashboard focused suite | PASS: 102 tests, 974 assertions, 48.877 seconds. |
| Final dashboard design + settings suite | PASS: 47 tests, 293 assertions, 22.932 seconds; includes the neutral label/denial check for accounts without a role. |
| php vendor/bin/pint --test | PASS. |
| php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress | PASS, **zero errors**; no ignores/baseline added. |
| node --test tests/Frontend/*.mjs | PASS: **21 tests**, zero failures/skips; 11 new dashboard cases plus the existing 10 public-navigation/upload cases. |
| npm.cmd run build | PASS: **25 modules**, **11.13 seconds**. Existing optional Fontaine fallback notice is non-blocking; no package was installed. |
| php artisan route:list --json | PASS: **201 routes**, no duplicate names, no route added/removed. |
| Management markup preservation audit | PASS: original field names, route names, method overrides, CSRF directives and gate names retained on the modified management templates. |
| Protected-source audit | PASS: no changes to app, routes, config, database, dependencies/lockfiles or tracked public assets; original logo SHA-256 unchanged. |
| git diff --check | PASS after the final documentation update. |
| Final Git review | design/v3 at 4bfba63; **56 tracked modifications, 12 new files, zero deletions and no staged changes**. No commit/push/merge. |

The new PHP file adds **36 cases**. The final suite retains the baseline 943 cases and all existing business/security regressions. The earlier full candidate run also passed 979 tests; the suite was rerun after the final neutral-account header and touch-target refinement, and the table above records that final run. JavaScript tests and the production build ran after it. PHP suites ran sequentially, without competing fake-storage processes. npm.cmd invokes the normal build script despite the PowerShell npm.ps1 restriction.

The original branding file remains byte-for-byte identical: SHA-256 **8D65E838C25717429B737FCA29B86CA18B37BE517D51D68CF9A96949F9054A97**. Generated ignored production assets under public/build were rebuilt; public-page source and official imagery were not edited. Test logs/route-inspection output remain outside Git.

The initial render check exposed that Flux main emits a div; the layout now supplies a semantic main with the same Flux grid hook. New-test fixtures were corrected for the existing security password-confirmation middleware, Livewire-managed CSRF and task-state labels; existing tests were not changed.

New tests cover four role shells/menu priorities, three division contexts, management-page headings/CSRF/table regions, student draft payload/confirmation confidentiality, and selected-recipient task form/access. Frontend tests cover mobile inert/focus/Tab/Escape/resize/link dismissal, cleanup, dialog cancel/retry/native fallback and exact original submitter preservation.

All existing security/business tests remain enabled. Tests use the default SQLite environment. No development database reset or migration is performed.

## Browser tool evidence and manual checklist

Both CUA getState and the computer-use skill's @oai/sky initialization failed with:

failed to write kernel assets: The system cannot find the path specified. (os error 3)

No browser session or screenshots were obtained. Automated render/DOM and simulated JavaScript checks do not replace visual or device QA.

Use controlled, nonconfidential QA fixtures at http://lpka-umtas.test:

1. For all four roles, open /dashboard; inspect logo proportions, page/role context, permitted navigation, current state, notification/account menus, POST logout and Kembali ke Website. At every required width, check scroll, focus, drawer open/close/backdrop/Escape/Tab and consistently light main content with saved light/dark/system preferences.
2. Mahasiswa: own submission list/create/detail/history, revision and official-output controls; test long titles/filenames, uploads, errors, pagination, cancellation/confirmation and denial of foreign/private records.
3. Each PMB/KWI/KAL head: own workflow queue, agenda and reports; verify actual division label and foreign/null-scope denial with controlled direct IDs.
4. Super Admin: service master/requirements/workflows/setup, inbox disposition, agenda publication, all CMS sections including ORMAWA/news/media, questionnaire builder/results, report types/archive/statistics/audit, integration logs and existing AI management.
5. Kepala LPKA: configured head queue and institutional overview, issued task list/create/detail; verify review/approval is separate from physical handover and completion. A different head/admin must retain access denial.
6. Detail pages: retained versions, private download links, notes/approvals/timelines, empty states and validation. Tab through labels, file controls, tables, pagination and every confirmation; ensure no accidental double action or loss of entered fields.
7. Public preservation: homepage, secondary public pages, public calendar, tracking and guest intake retain Design V1/V2. Inspect authenticated-to-public return on desktop/mobile.
8. Assistive technology: check header/menu names, status text, validation announcements, scroll-region labels, focus restoration and native settings dialogs.

### Named route checklist

Parameters denote controlled existing QA records; never substitute another user’s private data.

| Existing route | GET screen |
| --- | --- |
| dashboard | /dashboard |
| agendas.index | /dashboard/agenda |
| agendas.create | /dashboard/agenda/create |
| agendas.show | /dashboard/agenda/{agenda} |
| agendas.edit | /dashboard/agenda/{agenda}/edit |
| ai.management | /dashboard/ai |
| administrative-archive.index | /dashboard/arsip-administrasi |
| ai.assistant | /dashboard/assistant |
| audit.index | /dashboard/audit |
| integrations.index | /dashboard/integrations |
| integrations.logs.show | /dashboard/integrations/logs/{log} |
| public-content.index | /dashboard/konten/{section} |
| public-content.create | /dashboard/konten/{section}/buat |
| public-content.edit | /dashboard/konten/{section}/{record}/edit |
| questionnaires.index | /dashboard/kuesioner |
| questionnaires.create | /dashboard/kuesioner/buat |
| questionnaires.edit | /dashboard/kuesioner/{questionnaire}/edit |
| questionnaires.results | /dashboard/kuesioner/{questionnaire}/hasil |
| services.index | /dashboard/layanan |
| services.create | /dashboard/layanan/buat |
| services.operational-setup | /dashboard/layanan/operasional-v2 |
| services.edit | /dashboard/layanan/{serviceType}/edit |
| services.requirements.create | /dashboard/layanan/{serviceType}/persyaratan/buat |
| services.requirements.edit | /dashboard/layanan/{serviceType}/persyaratan/{requirement}/edit |
| services.workflow.create | /dashboard/layanan/{serviceType}/workflow/buat |
| services.workflow.edit | /dashboard/layanan/{serviceType}/workflow/{workflowStep}/edit |
| notifications.index | /dashboard/notifikasi |
| submissions.index | /dashboard/pengajuan |
| submissions.create | /dashboard/pengajuan/buat |
| submissions.show | /dashboard/pengajuan/{submission} |
| submissions.history | /dashboard/pengajuan/{submission}/riwayat |
| internal-tasks.index | /dashboard/penugasan |
| internal-tasks.create | /dashboard/penugasan/buat |
| internal-tasks.show | /dashboard/penugasan/{task} |
| correspondence.index | /dashboard/persuratan |
| correspondence.show | /dashboard/persuratan/{letter} |
| correspondence.agenda | /dashboard/persuratan/{letter}/agenda |
| reports.index | /dashboard/reports |
| report-archives.index | /dashboard/reports/archive |
| report-archives.create | /dashboard/reports/archive/create |
| report-archives.show | /dashboard/reports/archive/{archive} |
| report-archives.edit | /dashboard/reports/archive/{archive}/edit |
| report-types.index | /dashboard/reports/types |
| workflow.queue | /dashboard/workflow |
| appearance.edit | /settings/appearance |
| profile.edit | /settings/profile |
| security.edit | /settings/security |

Private attachment/output routes and the CSV export are tested through each authorized screen, using its retained links and server policy.


## First mobile refinement — historical checkpoint, 11 October 2026

The following records the first refinement. Its desktop theme boundary and shell layout were superseded by the critical bugfix below after the user reported the squeezed mobile layout. Passing tests at this checkpoint did not establish visual correctness.

The follow-up began on **design/v3 at 4bfba63** with the existing **56 tracked modifications and 12 new files**. They were preserved. This is an authenticated presentation correction, not a restart of V3. No database, controller, query, model, policy, route, workflow, permission, seed, private-file operation, dependency or public template/style was changed.

### Root causes and source findings

- The viewport meta was already correct (`width=device-width, initial-scale=1.0`); missing viewport configuration was not the cause.
- The authenticated HTML begins with the dark class and Flux appearance follows saved/system preference. Both unqualified workspace dark tokens and Tailwind `dark:` utilities consequently made mobile content navy. Changing only the panel background would have left dark text/status/form variants inconsistent.
- Queue/recent tables used the desktop column layout at every width. Their 7 rem cell minima and 12 rem first-column minimum required horizontal navigation even for a small record summary.
- Metric values were arranged as text columns, with no separate light bordered metric surfaces. A white page wrapper around all sections did not provide useful separation after dark theme inheritance.
- Repeated `text-xs`, 12 px shortcut descriptions, small sidebar group labels and nested horizontal gutters reduced practical readability. Layered utility styles also needed explicit, scoped control typography.
- The mobile header combined a long page title, profile chevron, flex spacer and a separate return row. It lacked clear institutional identity in that visible mobile header.
- Flux already controls drawer state and its 1024 px breakpoint. Existing focus/inert behavior was retained; workspace scrolling now locks only while the mobile drawer is open and releases on close, desktop resize or Livewire page replacement.

These are source/compiled-CSS findings, not observations from agent-captured screenshots. The new attachment directory contained the text brief only; no new mobile screenshot was available to inspect. The user-reported issues guided the correction.

### Components and visual changes

The mobile workspace is always light below **1024 px**: background **#F4F7FB**, white panels, text **#303846**, blue **#164E80**, restrained gold **#DDAF32**, and navy **#0B2D59** reserved for the header/drawer. CSS tokens and the shared Tailwind dark variant enforce the same boundary, including Flux/status/form utilities. Native select arrows remain dark and visible on the light controls. Saved light/dark/system settings are not rewritten; desktop appearance and public/authentication appearance remain available.

The compact mobile header uses three columns for menu, LPKA identity/current context and account access, followed by the direct **Kembali ke Website** action. The account chevron is removed to save space; account settings and the original CSRF-protected POST logout remain. Menu/return/account controls have at least 44 px practical height. The drawer fits within viewport width, scrolls independently, has a sticky brand/close area, readable group labels and the same authorized links.

Metrics use actual existing values in compact white bordered cells. Two columns apply from 360–767 px; below 360 px they use one column. Numbers are 30 px, labels 14–15 px. Dashboard sections have individual white surfaces instead of nesting another large page panel around all content. Operational links are full-width mobile list rows with 16 px titles, 14 px explanations and a decorative chevron. There is no new metric, fake content or additional backend query.

Main mobile headings are 24 px, section headings 18 px, ordinary supporting/record text 14–15 px, metadata generally 12–13 px, and form controls 16 px. Line heights, wrapping, filter stacking, upload controls, confirmation dialogs and focus outlines remain scoped to the authenticated workspace. Complex data stays inside controlled local scroll regions. No page-level horizontal clipping is used to mask overflow.

### Record/table adaptation

`submission-records` is shared by dashboard action queues, recent records, the full workflow queue and My Submissions. It uses **one DOM representation and one existing authorized collection**, with no hidden second copy of private content. Mobile rows stack identity/reference, service, permitted division/stage, status, existing submission/creation date and the same detail link. The dashboard queue now displays its already-selected submission date. Student summaries do not gain an internal workflow-stage column.

Service management, incoming correspondence, internal tasks, agenda and report archive lists use the same `dashboard-table` record mode. Visible mobile metadata labels are decorative for assistive technology; original column headings/scopes and explicit table/rowgroup/row/cell roles preserve the accessibility structure when CSS stacks the rows. All prior columns/actions, empty states and pagination remain. Desktop retains the table. Assistive-technology behavior still requires manual checks.

Small two-column division/service summaries and the real monthly trend use compact table mode without arbitrary cell minima. Document versions, audit/history, questionnaire results and other complex tables keep labelled keyboard-focusable internal horizontal scrolling. No field, download or management action is removed.

| Width | Implemented behavior to inspect |
| --- | --- |
| 320 px | Light single-column workspace, one-column metrics, stacked records/actions, compact header and bounded drawer. |
| 360 / 375 / 390 / 428 px | Two-column metrics; stacked records, full-width operational rows and single-column filters. |
| 768 px | Light tablet workspace and mobile drawer; native tables use local scrolling where needed; existing responsive forms/grids remain. |
| 1024 px | Desktop sidebar and native table presentation; the subsequent critical bugfix keeps main content light regardless of saved appearance. |
| 1440 px | Desktop overview, table columns, grouped navigation and management controls; the subsequent critical bugfix keeps main content light. |

### Four-role behavior and functional safeguards

| Role | Mobile content, using unchanged authorization |
| --- | --- |
| Mahasiswa | Own metrics/recent submissions, revisions/catalogue/history shortcuts and own notifications. No internal queue, task, service master or report archive access. |
| Super Admin | Verification queue followed by authorized correspondence, assigned-task inbox, agenda, service/CMS and report tools. |
| Kepala Bagian | Actual assigned division context, scoped review queue, agenda/report actions. Foreign division records and task access remain denied. |
| Kepala LPKA | Configured head-decision queue, issued task/review and institutional authorized reporting/agenda links. Human decision and physical handover remain separate. |

All original functional/security tests remain enabled. New tests check real four-role records and metric values, escaped titles, permitted dates/stage columns, no foreign/private/internal-comment disclosure, operational list semantics/empty states and complete service management columns. Existing tests still cover PMB/KWI/KAL isolation, private versions, workflow decisions, forms and confirmations. Drawer tests additionally cover releasing the workspace scroll lock on close, resize and page replacement.

### Final follow-up verification

Verification on **11 October 2026**, Herd PHP 8.4, unchanged default SQLite and a 512 MB child test limit:

| Check | Final follow-up result |
| --- | --- |
| Focused Design + existing dashboards | **PASS: 112 tests, 1,136 assertions, 90.612 s.** |
| Full `php artisan test --compact -d memory_limit=512M` | **PASS: 989 tests, 989 passed, zero failed/errors, 6,418 assertions, 178.279 s.** |
| `node --test tests/Frontend/*.mjs` | **PASS: 23 tests, zero failed/skipped, 285.140 ms.** Includes 13 dashboard and the 10 existing public-navigation/upload cases. |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS, **zero errors**; no ignore/baseline added. |
| Final `npm.cmd run build` | **PASS: 25 modules, 4.86 s.** Existing optional Fontaine notice only. |
| Compiled CSS inspection | PASS: dark background/text utilities exclude the mobile workspace and apply to it at 64 rem; record/compact styles emitted. No unresolved custom variant/slot. |
| Palette contrast calculation | Body/white **11.80:1**, metadata/white **4.96:1**, blue/white **8.62:1**, header context/navy **10.42:1**, gold focus/navy **6.68:1**. These are token calculations, not a rendered accessibility audit. |
| Protected sources/official logo | PASS: no app/routes/config/database/dependency/lockfile/tracked public-asset diff; logo SHA-256 unchanged. |
| `git diff --check` | PASS after the final documentation update. |
| Final branch/status | **design/v3 at 4bfba63; 56 modified tracked files, 14 new files, zero deletions or staged changes.** No commit/push/merge. |

The final full run includes all **979 existing cases plus 10 new refinement cases**. No test was weakened, disabled, skipped or moved away from SQLite. Two new JavaScript cases verify workspace scroll-lock release. PHP suites ran sequentially; no development data was seeded/reset/migrated. The final full suite includes the compact account/header changes. Build ran again after the final control-font/cascade adjustment. The existing optional Fontaine fallback notice is non-blocking; no package was installed.


### Exact manual responsive QA

**VISUAL QA PENDING. Do not treat this package as visually verified or mobile-ready.** Both CUA `getState` and the computer-use skill's direct `@oai/sky` import were retried for this follow-up and failed before a session opened:

`failed to write kernel assets: The system cannot find the path specified. (os error 3)`

No screenshots, actual viewport render, touch/device session or visual desktop regression check were obtained. HTTP/DOM tests, simulated navigation and compiled CSS inspection do not replace them.

At **http://lpka-umtas.test**, use approved nonconfidential QA accounts/data; do not create fictional live content. In browser DevTools responsive mode set **320, 360, 375, 390, 428, 768, 1024 and 1440 px** with height 800 px, repeat short-height/landscape checks at 568 px, and reload after changing width:

1. Log in as each of the four roles and open **/dashboard**. Confirm main content is light at **all widths**, including 1024/1440, even with device/saved appearance set to dark. Check readable headings/labels/metrics, zero clipping and section separation. The appearance preference remains available for other supporting pages.
2. Inspect a populated queue and empty queue. Below 768 px confirm each record is stacked with title/reference/service/status/date and only the permitted stage/division. At 768+ confirm original column headings/table layout. Follow the actual detail link and pagination. Use a long real/controlled title and filename; check all actions remain visible.
3. Open the menu by touch and keyboard. Confirm its right edge stays within the viewport, close remains reachable while scrolling, background does not scroll, Tab/Shift-Tab stay inside, Escape/backdrop/close dismiss, focus returns and following a link closes it. Resize an open drawer past 1024 and navigate repeatedly to verify no remaining lock/inert content.
4. In the visible header click **Kembali ke Website** and confirm the destination is **/**. Repeat from the drawer, then public Dashboard back to the workspace. Check account menu/settings and CSRF logout; mobile controls must not overlap.
5. Super Admin: inspect **/dashboard/layanan**, **/dashboard/persuratan**, **/dashboard/penugasan**, **/dashboard/agenda**, **/dashboard/reports/archive**. Check stacked labels/actions, actual classification/status/date fields, filter/reset and existing authorized create/edit/detail routes.
6. Mahasiswa: **/dashboard/pengajuan**, **/dashboard/pengajuan/buat**, and an own **/dashboard/pengajuan/{submission}**. Check uploads, long labels, validation, send/revision confirmation and official output links. Another student's records/private files and internal comments must remain absent/denied.
7. Division heads: verify the own division workflow/agenda/report screens and foreign/null-scope denial. Head: verify configured head queue and **/dashboard/penugasan/buat**, task review/detail, and separate physical handover state.
8. Forms/detail dialogs: Tab through controls; confirm 16 px input text and readable file selectors; cancel and confirm with keyboard; ensure the original button/action and entered fields are retained. Complex document/history/report tables must scroll inside their region, while the overall page does not scroll horizontally.
9. Browser console can assist the overflow check: `document.documentElement.scrollWidth <= document.documentElement.clientWidth` should be true with drawer both closed/open. Inspect actual geometry/computed font sizes as well; passing this expression alone is not visual approval.
10. Repeat navigation/status/table reading with a screen reader, 200% text zoom and mobile Safari/Chrome. Inspect public homepage/secondary pages to confirm Design V1/V2 are unchanged.

No visual width in the matrix is marked passed. Native Flux/mobile-browser integration, touch positioning, zoom/assistive-technology behavior and institutional visual approval remain pending.

### Follow-up inventory and handoff

This correction creates **two files**:

- `resources/views/components/submission-records.blade.php`.
- `tests/Feature/Design/DashboardMobileRefinementTest.php`.

It updates **17 existing V3 work files**:

- `resources/css/app.css`, `resources/css/dashboard.css`, `resources/js/dashboard.js`.
- `resources/views/layouts/app/sidebar.blade.php`.
- `resources/views/components/dashboard-table.blade.php`, `dashboard-shortcut.blade.php`.
- `resources/views/dashboard.blade.php`, `resources/views/dashboards/breakdown.blade.php`.
- `resources/views/submissions/index.blade.php`, `workflow-queue.blade.php`.
- `resources/views/service-master/index.blade.php`.
- `resources/views/correspondence/index.blade.php`.
- `resources/views/internal-tasks/index.blade.php`.
- `resources/views/agendas/list.blade.php`.
- `resources/views/reporting/archives/index.blade.php`.
- `tests/Frontend/DashboardNavigationTest.mjs`.
- `docs/DESIGN_V3.md`.

No migration, seeder or permission is added. Existing institution configuration/content limitations remain outside this task. Proposed follow-up commit: **fix: refine mobile role dashboards and authenticated workspace**. Review the complete V3 diff and perform the exact visual matrix before a separately authorized commit/release. No commit, push or merge is performed. Work stops after this refinement.

## Limitations and handoff

- Interactive visual/device/assistive-technology QA remains pending because browser automation could not initialize.
- Frontend tests simulate the DOM/Flux state contract; they do not claim an end-to-end browser integration or WCAG certification.
- Module summaries absent from the existing dashboard response remain module links. No new aggregation logic is added.
- Existing data/configuration/integration/AI readiness and institutional operational choices remain outside this design scope.
- No user/role CRUD, new workflow capability, release, migration or subsequent design stage is implemented.
- Review the diff and complete the manual checklist before a separately authorized commit/release.

Initial V3 proposed commit, before the critical correction: **feat: redesign role dashboards and authenticated management UI**. The current bugfix proposal is recorded below.

## Critical layout bugfix — 11 October 2026

This correction continued **design/v3 at 4bfba63** with **56 modified tracked files and 14 new files already present**. Those changes were preserved. It repairs the common authenticated shell and theme boundary; no broader dashboard/public redesign, business change, database operation or new dependency is included.

### Actual mobile root cause

The installed, unlayered Flux stylesheet automatically creates a three-column named grid on any parent with a direct `data-flux-main` child. It also applies this rule when a sidebar immediately precedes a header:

```css
*:has(>[data-flux-sidebar]+[data-flux-header]) {
    grid-template-areas:
        "sidebar header header"
        "sidebar main aside"
        "sidebar footer aside";
}
```

The old body contained the sidebar, header and native main as siblings. The main retained `data-flux-main`, but lacked the component's `grid-area: main` placement. The previous mobile `.dashboard-app` override had specificity **0,1,0**; the Flux adjacency selector has **0,2,0** and retained its three-column area definition. A one-column track declaration did not remove the other named columns: CSS grid created implicit tracks, while the unplaced main was auto-positioned and the header retained its right-column placement. This source conflict explains the reported squeezed-left-content/right-header geometry. It was not fixed by the earlier font/table adjustments.

### Structural repair and all-width light content

- `layouts/app/sidebar.blade.php` now owns a `dashboard-shell` with the sidebar and a separate `dashboard-workspace`. The workspace contains the header and main. Neither Flux auto-grid selector matches this hierarchy.
- `layouts/app.blade.php` retains the semantic, focusable main and removes its obsolete `data-flux-main` grid trigger. Breadcrumbs/content remain intact.
- On desktop the shell explicitly uses **17rem + minmax(0, 1fr)**. The sidebar occupies the left track; the workspace/main have `min-width: 0` and fill the remaining width. CSS owns sticky sidebar geometry; the Flux `sticky` prop was removed to prevent its inline positioning from competing with the shell.
- Below **1024 px**, the shell becomes a block. The sidebar is fixed outside normal flow, translated left and hidden by default, including before Flux initializes. Only Flux's open-mobile attributes make it visible. Opening/closing does not change workspace/header/main width. The inherited translate utility is neutralized so the app uses one transform.
- The drawer is bounded by `min(20rem, 100vw - 1.5rem)`, scrolls independently and keeps its close area reachable. Sidebar layer **20** is above backdrop **19** and header **10**. No page-level horizontal clipping conceals overflow.
- The existing Flux state owner and production `dashboard.js` remain unchanged. Close/backdrop continue through Flux; the enhancement retains Escape, focus trapping/restoration, background inertness and the body scroll lock, releasing them on close, desktop resize or Livewire replacement. The JS fixture now reflects the actual nested shell.

Desktop navy content had a separate cause: the previous implementation deliberately retained desktop `.dark .dashboard-app` tokens and enabled Tailwind/Flux dark utilities at 64rem. Both are removed from the authenticated workspace boundary. The shared dark variant now excludes `.dashboard-app` and its descendants **at every width**. Workspace background **#F4F7FB**, white surfaces **#FFFFFF**, body text **#303846** and headings **#0B2D59** stay light regardless of saved/system preference. Sidebar **#0B2D59**, functional blue and restrained gold **#DDAF32** remain.

The appearance preference, its Light/Dark/System controls and global Flux appearance initialization remain. Public/authentication theme selectors retain their existing behavior outside this scope. Dependency inspection found two direct presentation dependencies: the native Flux select's hardcoded dark arrow now receives the scoped charcoal arrow at all widths, and security's real QR code no longer receives a dark-preference inversion filter on its white surface. No QR generation, two-factor action or authentication rule changed. Appearance settings explain the fixed light workspace.

All four roles reuse this shell. Existing role precedence, gates, division restrictions, applicant/internal data boundaries, account menus, CSRF logout, fields/actions and both **Kembali ke Website** links are preserved.

### Final automated verification

Herd PHP **8.4.26**, unchanged default SQLite tests, 512 MB child test limit; feature suites ran sequentially.

| Check | Final result |
| --- | --- |
| Focused Design + existing dashboards + settings | **PASS: 125 tests, 1,429 assertions, 23.782 s.** |
| Full `php artisan test --compact -d memory_limit=512M` | **PASS: 991 tests, 991 passed, zero failures/errors, 6,676 assertions, 144.482 s.** |
| `node --test tests/Frontend/*.mjs` | **PASS: 23 tests, zero failed/skipped, 167.651 ms.** Includes 13 dashboard cases and 10 public-navigation/upload cases. |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS, **zero errors**; no ignore/baseline added. |
| `npm.cmd run build` | **PASS: 25 modules, 4.36 s.** Existing optional Fontaine notice remains non-blocking. |
| Production CSS/manifest inspection | PASS: explicit shell/workspace tracks, mobile block shell, light tokens and all-width workspace exclusion from dark utilities are emitted; no unresolved custom variant or desktop dark token block. |
| Active development asset inspection | PASS: existing `public/hot` points to Vite at `http://[::1]:5173`; its app.css response contains the new shell, workspace, light tokens and scoped variant, with no old desktop dark block. The server/hot file were retained. |
| Protected sources/official logo | PASS: app, routes, config, database, dependencies/lockfiles and tracked public assets have no diff; official logo SHA-256 remains **8D65E838C25717429B737FCA29B86CA18B37BE517D51D68CF9A96949F9054A97**. |
| `git diff --check` | PASS after the final documentation update. |
| Final Git review | **design/v3 at 4bfba63; 56 modified tracked files, 14 new files, zero deletions or staged changes.** No commit/push/merge. |

The existing design tests now check the actual rendered hierarchy for four role dashboards and 27 management GET cases, including the native menu button and the absence of both Flux auto-grid triggers. Two additional cases retain appearance choices and exercise the existing real two-factor setup/QR action without inversion. A candidate test initially used a nonexistent `enableTwoFactor` method; it was corrected to the installed component's `enable` action. Existing assertions/tests were retained. The final full suite includes all **989 previous cases plus these two cases**.

Production build assets were refreshed after regression tests. The hot-server check matters because the active development page uses Vite rather than those production files. HTTP asset freshness and compiled selector checks are not rendered visual evidence.

### Actual browser status and responsive QA

**VISUAL QA REMAINS PENDING.** Fresh CUA initialization and the computer-use runtime's direct `@oai/sky` initialization both failed before a browser/page could open:

`failed to write kernel assets: The system cannot find the path specified. (os error 3)`

The attachment directory contained the request text only; no new screenshot file was available. No rendered viewport, screenshot, computed style or bounding rectangle was captured. Source rules and automated DOM/state checks cover the intended boundary for **320, 360, 375, 390, 768, 1024 and 1440 px**; none of these widths is marked visually passed.

Use the existing route checklist above, approved nonconfidential QA accounts/data and **http://lpka-umtas.test**:

1. For each role, reload /dashboard at 320, 360, 375, 390 and 768 px. With the drawer closed, header/workspace/main must span usable viewport width, sidebar must consume no flow width, headings must wrap by words and the page must not scroll horizontally.
2. Record main/header bounding rectangles; open the menu and record them again. Their widths and horizontal positions must remain unchanged while the fixed drawer overlays the page. Compare main width with `document.documentElement.clientWidth`. Inspect the sidebar's computed fixed position, transform, visibility and stacking. Close/backdrop/Escape must restore focus, scrolling and usable content.
3. At 1024 and 1440 px, confirm the sidebar starts at the left edge and owns the 17rem track; header/main begin to its right and use the remaining width. Main stays **#F4F7FB** and panels white with saved Light, Dark and System, including a dark OS preference. Resize an open mobile drawer into desktop and back.
4. Inspect populated and empty Antrian Pemeriksaan (/dashboard/workflow), Pengajuan, Surat Masuk, Manajemen Layanan, Agenda, Laporan/Arsip, Penugasan, and their permitted forms/details. Retain every column/action/download/field; complex tables must scroll locally. Test long headings/filenames, labels, pagination, validation, account/confirmation dialogs and short-height screens.
5. Exercise Tab/Shift-Tab, backdrop, close, Escape, repeated Livewire navigation and both Kembali ke Website links for every role. Inspect account menus, settings and an approved QA two-factor setup: the real QR must remain readable with a dark saved preference.
6. Verify `document.documentElement.scrollWidth <= document.documentElement.clientWidth` with drawer closed/open, then inspect actual geometry visually. Repeat text zoom, keyboard/screen-reader checks and mobile Safari/Chrome. Confirm public/home/authentication appearance remains intact.

These checks are required before institutional visual acceptance. Passing PHPUnit/Pest, HTTP, compiled CSS or simulated navigation alone does not establish mobile usability.

### Exact bugfix inventory and handoff

This task creates **no additional file**. It edits ten files that were already modified/new in the V3 working tree:

- `resources/views/layouts/app/sidebar.blade.php`, `resources/views/layouts/app.blade.php`: app-owned nested shell and removal of Flux layout/inline-sticky triggers.
- `resources/css/dashboard.css`, `resources/css/app.css`: shell tracks, fixed mobile geometry, drawer layering, all-width light scope, heading color/wrapping and native select arrow.
- `resources/views/livewire/settings/appearance.blade.php`, `resources/views/livewire/settings/security.blade.php`: preference explanation and QR presentation dependency.
- `tests/Feature/Design/DashboardDesignTest.php`, `tests/Feature/Design/DashboardMobileRefinementTest.php`: shared hierarchy/selector regressions and two theme/settings cases.
- `tests/Frontend/DashboardNavigationTest.mjs`: fixture mirrors the nested shell; production JS behavior is retained.
- `docs/DESIGN_V3.md`: current causes, superseded theme boundary, final verification and actual pending visual QA.

No migration, seeder, permission, backend business code, data, route or dependency is changed. Proposed current commit: **fix: repair dashboard shell width and light content theme**. Review the preserved V3 diff and complete the visual matrix before any separately authorized commit/release. No commit, push or merge is performed; work stops at this bugfix.

## File inventory

V3 including both the mobile refinement and critical shell bugfix adds **14 files** and modifies **56 tracked files**. No file is deleted. All changes are confined to resources, tests and this documentation; app, routes, config, database, lockfiles and tracked public assets are untouched. Ignored generated build assets were rebuilt.

Created:

- docs/DESIGN_V3.md
- resources/css/dashboard.css
- resources/js/dashboard.js
- resources/views/components/dashboard-brand.blade.php
- resources/views/components/dashboard-confirmation.blade.php
- resources/views/components/dashboard-heading.blade.php
- resources/views/components/dashboard-shortcut.blade.php
- resources/views/components/dashboard-table.blade.php
- resources/views/components/submission-records.blade.php
- resources/views/dashboards/shortcuts.blade.php
- resources/views/layouts/app/navigation.blade.php
- tests/Feature/Design/DashboardDesignTest.php
- tests/Feature/Design/DashboardMobileRefinementTest.php
- tests/Frontend/DashboardNavigationTest.mjs

Modified:

- resources/css/app.css
- resources/js/app.js
- resources/views/administrative-archive/index.blade.php
- resources/views/administrative-archive/outgoing.blade.php
- resources/views/agendas/form.blade.php
- resources/views/agendas/index.blade.php
- resources/views/agendas/list.blade.php
- resources/views/agendas/show.blade.php
- resources/views/ai/assistant.blade.php
- resources/views/ai/documents.blade.php
- resources/views/ai/management.blade.php
- resources/views/ai/questionnaire-form.blade.php
- resources/views/ai/report-form.blade.php
- resources/views/components/desktop-user-menu.blade.php
- resources/views/components/settings/layout.blade.php
- resources/views/correspondence/index.blade.php
- resources/views/correspondence/show.blade.php
- resources/views/dashboard.blade.php
- resources/views/dashboards/breakdown.blade.php
- resources/views/integrations/index.blade.php
- resources/views/integrations/show.blade.php
- resources/views/internal-tasks/create.blade.php
- resources/views/internal-tasks/index.blade.php
- resources/views/internal-tasks/show.blade.php
- resources/views/layouts/app.blade.php
- resources/views/layouts/app/header.blade.php
- resources/views/layouts/app/sidebar.blade.php
- resources/views/livewire/settings/appearance.blade.php
- resources/views/livewire/settings/profile.blade.php
- resources/views/livewire/settings/security.blade.php
- resources/views/notifications/index.blade.php
- resources/views/partials/settings-heading.blade.php
- resources/views/public-content/form.blade.php
- resources/views/public-content/index.blade.php
- resources/views/public-content/navigation.blade.php
- resources/views/questionnaires/manage/form.blade.php
- resources/views/questionnaires/manage/index.blade.php
- resources/views/questionnaires/manage/results.blade.php
- resources/views/reporting/archives/form.blade.php
- resources/views/reporting/archives/index.blade.php
- resources/views/reporting/archives/show.blade.php
- resources/views/reporting/audit.blade.php
- resources/views/reporting/navigation.blade.php
- resources/views/reporting/statistics.blade.php
- resources/views/reporting/types.blade.php
- resources/views/service-master/index.blade.php
- resources/views/service-master/operational-setup.blade.php
- resources/views/service-master/requirement-form.blade.php
- resources/views/service-master/service-form.blade.php
- resources/views/service-master/workflow-form.blade.php
- resources/views/submissions/create.blade.php
- resources/views/submissions/history.blade.php
- resources/views/submissions/index.blade.php
- resources/views/submissions/outputs.blade.php
- resources/views/submissions/show.blade.php
- resources/views/submissions/workflow-queue.blade.php

