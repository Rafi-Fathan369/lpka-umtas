# Public division pages and PMB ORMAWA presentation

Implemented on 19 October 2026 on `qa/v1`. This change refines the existing public PMB, KWI and KAL pages and public navigation. It preserves the earlier uncommitted organization-reference revision. No commit, merge or push is performed.

## Presentation and data sources

- Desktop and mobile use the same navigation partial. The standalone ORMAWA dropdown is removed. Existing `/ormawa`, category filters, detail URLs, CMS, records and relationships remain available. Their navigation context is Bagian.
- All active division pages share the same editorial hero, section navigation, profile/manager area, service cards and conditional news/agenda sections. Existing navy/gold palette and typography are retained. Components are reusable across the three divisions.
- `PublicSiteQuery::division` scopes services, organization references, news and agendas by the actual division ID. Existing service availability/readiness checks, method labels, safe external URL/CTA and detail/intake routes remain authoritative. Inactive, archived and nonpublic services are omitted through the existing scope.
- Pengelola Bagian uses active Data Struktur references assigned to the division, ordered by their CMS display order. Names, official positions and photos come from those references, never user accounts. Multiple references display their actual positions; the interface does not infer a new head appointment. No manager biography field exists, so no biography is fabricated.
- PMB alone displays up to six active ORMAWA in the existing order, with category, optional description, contained logo and detail link. Lihat Semua Organisasi opens the existing directory. Checking master code `PMB` controls presentation only; it creates no ownership, workflow or permission rule. Homepage ORMAWA content remains intact.
- News retains six-row pagination and published/date/deletion scopes. Upcoming or ongoing agendas are public, active, not deleted and owned by this division, limited to three; times display in WIB. The calendar link opens the existing general LPKA calendar, whose public request intentionally prohibits division filters. Empty optional news/agenda sections are omitted.
- No separate public division contact fields exist. Hubungi LPKA links to the existing institutional contact page without inventing a division address or telephone.

## CMS and additive schema

The audit found description/duties in Informasi bagian and photo/name/position/division/active state in Data Struktur, but no per-division hero image. Migration `2026_10_19_000001_add_public_hero_to_divisions.php` adds only nullable `divisions.hero_image` and `hero_alt`. No previous migration is changed. No seeder, permission, role, workflow or business module is added.

Authorized Super Admin:

1. Open CMS → Informasi bagian, edit PMB/KWI/KAL, fill description/duties and upload the approved official hero with its alternative text.
2. Open Data struktur (referensi), edit the actual head/manager, select the correct Bagian, fill the official name/position/photo/alternative text and activate the reference. Its placement in the internal organization tree remains managed by the existing parent field.
3. Manage active ORMAWA through the existing ORMAWA CMS. Logo, category, description and ordering apply to the PMB preview and existing directory.

The division form links to Data Struktur and explains publication. Existing `managePublicContent` gates still require the administrative role and appropriate capability. Other roles cannot gain CMS access by receiving `manage-settings` directly.

Hero uploads reuse `SavePublicContentRequest`, `SavePublicContentAction`, `PublicUploadValidator` and the private `public_media` disk: real JPG/PNG/WebP, extension/MIME/dimension checks, 4 MB maximum, randomized filename, required upload alternative text, transaction/audit and failed-write cleanup. Raw paths cannot be submitted. Existing upload/remove/recovery controls work without a second media engine. Replacement/removal retains earlier bytes.

The existing `public.image` route additionally recognizes `division`. It looks up an active division by slug, validates its stored image and streams it with `nosniff` and revalidation headers; arbitrary disk paths are never accepted or returned. Deactivated divisions and missing/invalid images return 404. Media recovery recognizes referenced division heroes automatically through the registry. Backup reference auditing includes inactive division images and conditionally supports older backup schemas without these columns.

Hero photos are not populated automatically. Missing/invalid files use a typographic institutional visual; manager/organization images use neutral outline avatars. No fictional photographs, identities, statistics, news, events or organizations are inserted. Hero images have explicit dimensions and high loading priority; secondary images are lazy loaded, portraits crop proportionally and logos use contain.

## Responsive behavior and motion

Hero/profile content stacks at narrow widths. Service and ORMAWA grids use three columns on desktop, two at tablet widths and one below 600 px. Local section links wrap and keep 44 px minimum targets. Existing keyboard navigation, focus states and semantic headings are retained.

The lightweight intersection observer animates already-visible sections with a 240 ms reveal. No stylesheet hides content before initialization. Unsupported browsers and disabled JavaScript retain all content. Reduced-motion preference prevents reveals and hover transforms; changing that preference cancels active animations. Reinitialization disposes observers/listeners on Livewire page navigation. No dependency is installed.

## Verification

Herd PHP 8.4 is used. Tests run sequentially; the default SQLite `:memory:` configuration remains unchanged. The MySQL run uses a new disposable database `lpka_divisions_qa_20261019_325f828b`, with a bootstrap guard checking testing environment, configured database and actual `SELECT DATABASE()` before test schema resets. No test reset targets working data. Logs, guard result, JUnit and preservation hashes are outside Git in `%TEMP%/lpka-divisions-20261019`.

| Check | Result |
| --- | --- |
| Focused SQLite: PublicWebsite, homepage/public-page design, R2 public content, R6 backup, V2 service/media | PASS: 237 tests, 1,880 assertions, 80.963 seconds. |
| Same focused suite on guarded isolated MySQL | PASS: 237 tests, 1,880 assertions, 171.022 seconds; exit 0. |
| Full default `php artisan test --compact -d memory_limit=512M` | PASS: 1,055 tests, zero failed, 7,359 assertions, 442.504 seconds; exit 0. |
| `node --test tests/Frontend/*.mjs` | PASS: 26 tests, zero failures/skips, including three new motion/lifecycle cases. |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS: zero errors. |
| Existing route/authentication check | PASS: 201 routes, no duplicate names; division, ORMAWA list/detail and image routes retained; CMS edit/update require authentication, verified email and Super Admin middleware, plus existing capability gate. |
| Development migration | PASS: the new file only, batch 19; all 34 migrations Ran. Tested on SQLite and isolated MySQL first. |
| Live read-only HTTP smoke | PASS: PMB/KWI/KAL, `/ormawa`, an existing organization detail and its PNG logo return 200. PMB alone contains the organization preview. This is not browser visual QA. |
| `npm.cmd run build` | PASS: 26 modules transformed, 6.13 seconds. Existing optional Fontaine notice and plugin timing information are non-blocking. No package is added. |
| `git diff --check` and untracked whitespace review | PASS. No staged changes, commits, merges or pushes. |

The new PHP file adds 18 cases covering navigation/old links, all three empty division pages, scoped active managers, service readiness and exact external URL, bounded active ORMAWA, published scoped news/agenda, audited private CMS upload/preservation/removal, invalid/missing-alt/oversized/raw-path uploads, guest/revoked/other-role denial, inactive media denial, escaped text and read-only business-data preservation. The additional R6 case checks retained inactive hero references and detection of missing bytes. Existing tests only change the approved navigation expectations and the service-section selector; direct ORMAWA route checks remain.

Before the development migration, hashes of existing columns/rows were recorded for 55 tables outside Git (cache/locks/sessions and migration ledger excluded). The immediate post-migration check matched 54 tables exactly and preserved the 104-row audit prefix, with one appended LOGIN event.

The final check after regression found 53 tables matching exactly, all 104 original audit rows unchanged and both original queued jobs unchanged. During the verification window, three audit events were appended (LOGIN, AI_KNOWLEDGE_ELIGIBILITY_CHANGED and AI_KNOWLEDGE_REINDEX_REQUESTED), along with one pending `ai` queue job. Their initiating request was not independently traced; these additions are outside the division migration and were retained. No queue job was executed or deleted by this task. Knowledge-source rows and all other original business rows still match their baseline hashes. The preservation report distinguishes exact matches from retained prefixes plus appended runtime rows; it does not claim the database was idle.

Only the two nullable division columns and migration-ledger entry were added by the deployment. Cache/locks/sessions remain runtime state, and the migration ledger is checked separately. No seeders or live content edits were run by this task.

All automated checks above passed on the final implementation. No test was deleted, skipped or disabled. The build ran after the full regression suite. Browser/device verification remains pending below.

## Manual QA and configuration

Browser inventory returned no browser/app surfaces, and attempting the in-app browser returned `Browser is not available: iab`. Interactive visual/device QA is **pending**, not claimed by rendered feature tests.

- `/bagian/penalaran-minat-dan-bakat`: desktop/mobile hero, manager, services, six-item ORMAWA preview and directory/detail links.
- `/bagian/kewirausahaan-dan-inkubator-bisnis` and `/bagian/konseling-dan-alumni`: same layout and correct scoped content, no PMB ORMAWA section.
- `/ormawa` and an existing organization detail/category URL: old links, published logos and category filtering.
- Homepage/header at 360, 390, 768, 1024 and 1440 px: Bagian navigation, no standalone ORMAWA, keyboard/Escape/mobile menu and unchanged account destination.
- CMS division edit and Data Struktur: upload a real approved hero/portrait, check public rendering, aspect ratio and alternative text; check missing-image fallback, narrow forms and authorized preview. Verify both populated and empty sections, external CTA and news pagination.
- Disable JavaScript and enable reduced motion: readable content, visible links and no motion. Check keyboard focus and section-anchor landing.

Real official hero images and missing manager identities/photos must be supplied through CMS by the institution. No live content is fabricated or edited as part of this refinement. Public media caching follows the existing route behavior; deactivation is rechecked on the next request. No interactive browser, concurrent load or production release readiness claim is made.

## File inventory

New files:

- `database/migrations/2026_10_19_000001_add_public_hero_to_divisions.php`
- `resources/css/public-divisions.css`
- `resources/js/public-divisions.js`
- `resources/views/components/public-division-icon.blade.php`
- `resources/views/components/public-division-media.blade.php`
- `resources/views/components/public-division-service.blade.php`
- `resources/views/components/public-division-organization.blade.php`
- `tests/Feature/PublicWebsite/DivisionPagesTest.php`
- `tests/Frontend/PublicDivisionsTest.mjs`
- `docs/PUBLIC_DIVISION_PAGES.md`

Modified for this request:

- `app/Http/Controllers/PublicWebsite/PublicWebsiteController.php` (division action only; earlier structure fallback preserved)
- `app/Http/Controllers/PublicWebsite/PublicAssetController.php`
- `app/Http/Requests/PublicWebsite/SavePublicContentRequest.php`
- `app/Models/Division.php`
- `app/Services/PublicWebsite/PublicContentRegistry.php`
- `app/Services/PublicWebsite/PublicSiteQuery.php`
- `app/Services/Backup/BackupFileReferences.php`
- `resources/css/app.css`
- `resources/js/app.js`
- `resources/views/public-content/form.blade.php`
- `resources/views/public/division.blade.php`
- `resources/views/public/navigation.blade.php`
- `routes/public-website.php`
- `tests/Feature/Design/HomepageDesignTest.php` (approved navigation count/destinations; direct ORMAWA route checks retained)
- `tests/Feature/Design/PublicPagesDesignTest.php` (service-section selector after the semantic layout change)
- `tests/Feature/RevisionV1/BackupTest.php` (retained inactive hero references)

Pre-existing modified files `PublicContentController`, `PublicWebsiteSeeder`, public-content index, public page, PublicWebsiteTest, plus untracked `OrganizationStructureTest` and `FINAL_QA_V1.md`, belong to the preceding structure-reference work and are preserved. No existing file is deleted.
