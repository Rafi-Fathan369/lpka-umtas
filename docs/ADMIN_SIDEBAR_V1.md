# Super Admin sidebar — navigation consolidation

Implemented on the existing dirty `qa/v1` tree, 20 October 2026. Earlier work is preserved. No database, business workflow, policy, permission, route or controller is changed; no dependency, commit, push or merge is added.

## Navigation

Three direct destinations: Dashboard, Pengajuan & LPJ, Manajemen Layanan. Four initially closed categories: Administrasi, Pengguna & Akses, Konten Website, Arsip & Laporan. Empty/unauthorized destinations are omitted through existing gates.

- Administrasi retains correspondence, internal assignments and the existing authorized integration/AI screens. These existing features remain accessible without adding a fifth category.
- Pengguna & Akses contains users and role permissions; account settings remain in the existing account dropdown.
- Konten Website contains CMS Website, Berita, ORMAWA, Agenda & Kalender and Kuesioner. The existing CMS section navigation continues to expose institutional pages, reference structure, FAQs, categories, portal links, downloads, identity/hero settings and public division information according to permissions.
- Arsip & Laporan contains administrative archives, uploaded report archives, operational reports, report types and audit, each independently authorized.
- Notifications have one bell link in the header at desktop/mobile widths. Super Admin's website return link is compact and placed at the sidebar bottom. Other roles retain their existing navigation destinations and website-return placement.

Pengajuan & LPJ opens the existing workflow queue. Shared route-based tabs provide Semua antrean, Pengajuan Baru (`SUBMITTED`), Menunggu Pemeriksaan (`IN_REVIEW`), Revisi Masuk (`REVISED`) and Monitoring Proposal–LPJ. Search, status validation, pagination, authorized queue counts and monitoring's stage filters use their existing controllers/queries. The monitoring tab retains its existing URL and module; no second workflow/LPJ engine is introduced. Queue counts describe only work the current actor is authorized to review, preserving confidentiality and configured-stage boundaries.

## Presentation and interaction

The existing 272px desktop shell and Flux mobile drawer remain in charge of workspace geometry, dismissal, Escape, focus trapping and background inert state. Local consistent Lucide-style outline SVG navigation icons need no CDN or icon runtime. Menu rows use consistent padding, 44px primary targets, clear active states and bounded icons with wrapping labels. The whole sidebar can scroll independently of the workspace; the mobile header reserves explicit space for the bell and account controls.

Native `details`/`summary` supports keyboard use and navigation before JavaScript loads. Named groups provide exclusive opening in supported browsers; a small scoped JavaScript enhancement also closes sibling groups and aborts listeners on Livewire navigation. No category is automatically opened or persisted between pages. Active child destinations highlight their closed parent category.

Hover/chevron and supported native content expansion use 200ms transitions. Browsers supporting intrinsic-size interpolation animate expansion/collapse; older browsers retain functional native disclosure without the height animation. Reduced-motion preference disables these transitions. Interactive browser/device QA remains pending: the browser tool inventory returned no available browsers or apps.

## Files and validation

Created: `resources/views/components/sidebar-icon.blade.php`, `resources/views/submissions/navigation.blade.php`, `resources/css/admin-navigation.css`, `resources/js/admin-navigation.js`, `tests/Feature/Design/AdminNavigationTest.php`, `tests/Frontend/AdminNavigationTest.mjs`, this document.

Modified: existing admin navigation/sidebar layouts, workflow queue and proposal monitoring views, CSS/JS entrypoints, three design-test expectations that previously required a duplicated Super Admin website-return link, and one Proposal–LPJ dashboard assertion now checking the actual monitoring card/link rather than the removed sidebar wording. No access-control assertions were removed.

New feature tests verify exactly seven top-level destinations, closed categories, retained authorized feature links, one header notification link, footer return, real status/search filtering and monitoring links, confidentiality exclusion and revoked/student authorization. New JS tests verify exclusive category opening and disposal/reinitialization across navigation. Existing dashboard shell/mobile, management, public-page return, role dashboard, service follow-up and Proposal–LPJ regressions are included in the focused run.

Final validation results are recorded below.

The first focused Laravel run hit the child PHP process's default 128MB limit while an existing upload-boundary test generated a large PDF fixture. The parent process's `php -d` setting did not propagate to that child. The same complete selection was rerun with `artisan test --compact -d memory_limit=512M`; no test was skipped or weakened and no application limit/configuration was changed.

That rerun completed 219 cases, passing 217. The two failures were additional old presentation expectations for the duplicated mobile-header return and the previous sidebar's escaped Proposal–LPJ label. They were updated for the requested placement/wording, retaining the sidebar website link check and explicitly checking the existing dashboard monitoring link. The entire same selection was then rerun.

- JavaScript: **36 tests passed**, zero failures/skips.
- Focused Laravel selection: **219 tests passed, 2,059 assertions, 129.804 seconds**, default isolated SQLite; zero failed. Includes all nine selected files and the new navigation cases.
- Production frontend build: **passed, 29 modules, 11.42 seconds**. Existing optional Fontaine notice remains nonblocking.
- Pint: passed.
- PHPStan: passed, **zero errors**.
- `git diff --check`: passed.

Manual follow-up: inspect desktop and 320/375/768px layouts, long institution/account names, full sidebar scrolling, keyboard category toggling, mobile drawer open/close/Escape/focus, active child/parent highlights, reduced motion and tab/search/pagination journeys. Automated results do not claim interactive visual QA.
