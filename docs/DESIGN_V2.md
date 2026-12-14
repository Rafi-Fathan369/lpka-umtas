# LPKA UMTAS — Design V2

## Baseline and scope

Work started with a clean working tree on `design/v1` at **e3cf7551c9b26dcc3eae70d660d238179a31d6b5** (`feat: implement and refine LPKA Design V1 homepage`). The new **design/v2** branch was created from that commit. Existing Phase 1–10, Revision V1, Revision V2 and Design V1 implementations were inspected and retained.

This package redesigns secondary public pages and the existing submission forms, and adds shared dashboard navigation back to the public website. It stops before dashboard content redesign, authentication redesign, other revisions and release. No automatic commit, push or merge is performed.

**IMPLEMENTED:** public page presentation, responsive source changes and dashboard return navigation. **AUTOMATICALLY VERIFIED:** focused/full Laravel regressions, Pint, PHPStan, JavaScript tests, production build and HTTP/route checks. **MANUAL QA REQUIRED:** browser/device layout, touch, keyboard and visual approval.

## Design V1 preservation and visual system

The homepage template, its five content partials, `public-home.css`, original logo, shared public branding/header/footer markup and CMS content are unchanged. The public layout adds the `public-secondary` class only outside the named `home` route. The new script stack is empty on the homepage. Public navigation keeps its native disclosure behavior and now closes after following a link.

Design V1 supplies navy **#0B2D59**, dark navy **#082647**, blue **#164E80**, gold **#DDAF32**, soft background **#F4F7FB**, body text **#303846** and muted text **#647184**. Existing Instrument Sans remains the body family; Georgia provides editorial headings. Containers retain the existing 1,280 px maximum and responsive gutters. There is no new font download, dependency, framework, fabricated photograph or image transformation.

`public-pages.css` uses page/component selectors. Its heading/form rules are scoped to the secondary public main. The authenticated form rules target only `submission-intake`; dashboard navigation styles target only `website-return-link`. No broad dashboard font, table, color or role-layout override is added.

## Pages implemented

| Area | Implemented presentation | Existing behavior retained |
| --- | --- | --- |
| Profil | Shared breadcrumbs/title, moderate heading height and readable text column. Structure image keeps intrinsic dimensions, uncropped display and a full-size link; invalid/missing media has a truthful fallback. | Published CMS pages, escaped content, existing media validation/endpoint, no old organization tree or invented people. |
| PMB, KWI, KAL | One division template: actual code/name/description, optional duties, compact clickable service rows and related published news. | Database-driven divisions/services, active and published predicates, existing pagination. |
| Layanan | Two-column catalogue becoming one column, division/description/document summary, clear actions. Detail shows channel/applicant guidance and responsive document metadata lists rather than a wide requirements table. | `ServiceIntakeAvailability`, policy-controlled student CTA, guest eligibility, correspondence route, configured external URL/CTA and external tracking limitation. |
| Existing intake | Guest forms/receipts use the same public chrome. Shared standard/LPJ/SK form has bounded controls, consistent spacing, explicit required labels and visible upload selectors. | All field names, profile fields, hidden service ID, draft/send intents, CSRF, requirement file metadata, server validation and private storage. |
| Kirim Surat / status | Consistent headings, bounded forms, distinct status tabs and responsive receipts. Mandatory letter fields are labelled. | One PDF, contacts/origin/ORMAWA metadata, upload guard, separate receipt secret, verified ordinary tracking, private response headers and safe result projections. |
| ORMAWA | Compact proportional real logos, actual category/name/abbreviation, responsive category navigation and detail layout. Missing images have bounded fallbacks. | UKM/Lembaga Mahasiswa distinction, active predicates, Instagram URL validation, actual CMS text. |
| Berita | Editorial three/two/one-column grid, real media or fallback, dates/categories, category filter and pagination. Article has a readable column, featured media and back navigation. | Publication dates/status, soft-delete restrictions, escaping and existing media route. |
| Agenda | Existing calendar/filter engine styled for small screens; public event rows replace the horizontal list table. Detail uses labelled schedule/location metadata. | PUBLIC eligibility, UTC storage/WIB display, date/month/category navigation, pagination and attachment authorization. Internal calendar/list templates are unchanged. |
| Portal | Clickable rows with actual name/description/domain and new-tab indication. | Existing validated URLs, safe `rel` attributes, ordering/pagination. There is no category field in this master, so no fictional grouping/filter is created. |
| Unduhan | Document rows with title/category/size/date, clear “Unduh dokumen” action and empty state. | Published public documents and policy-checked download endpoint; internal report archives remain separate. |
| Kontak | Readable labelled metadata and service/guide actions. | Configured institution/address/email/phone/office hours only; missing contact fallback. |
| Kuesioner | Shared list/detail/receipt headings and consistent form controls. | Dynamic question types/options, required/optional indicators, accessible field errors, CSRF, availability/access checks and private answers. |
| Existing public information assistant | Shared page heading only. | Existing assistive behavior, sources, private-data boundaries and prompt/result partials. No AI feature or decision rule is added. |

No service search or portal category filter is invented: those operations are absent from the existing public query interfaces. No public or institutional content was seeded or overwritten to fill empty states.

## Responsive audit and fixes

The source audit found a separate guest-intake layout, requirements and event list tables that needed horizontal scrolling, inconsistent title/section spacing, unbounded missing-logo fallbacks and absent dashboard return navigation. These findings concern the code and rendered response structure; they are not a claim of device screenshots.

- Secondary page heading sizes use a 30–44 px clamp, with compact breadcrumb spacing and consistent top/bottom padding.
- `minmax(0, 1fr)`, bounded controls, minimum-width resets and wrapping protect service/news/organization rows from long actual labels and URLs.
- Service/division/portal lists collapse to one column below 768 px. News uses three columns, two below 768 px and one below 480 px.
- Document requirements use labelled metadata that wraps rather than requiring a wide table. Public agenda rows have a compact date column and flexible content; the existing seven-column calendar has smaller gutters and 56/68 px day cells on narrow screens.
- ORMAWA detail media stacks before text below 480 px. Logos use `object-fit: contain`; structure and article display preserve uncropped media. News thumbnails use the existing editorial crop without changing bytes.
- Public and authenticated intake inputs are bounded and use 16 px text/minimum 44 px height. Upload selectors and submit buttons are visible and can wrap. Small-screen action groups stack.
- Existing native mobile disclosures retain nested menus, keyboard semantics, outside-click/Escape dismissal and Login/Dashboard destinations. Following a link or its nested text closes menus; two new JavaScript cases verify this behavior.
- Existing Design V1 footer/header responsive rules are reused unchanged.

The remaining viewport matrix is **320, 360, 375, 390, 428, 768, 1,024 and 1,440 px**. Actual overflow, menu positioning, calendar touch behavior, long-content wrapping and footer alignment still require visual QA.

## Dashboard return navigation

`website-return-link` renders an outline arrow and the full label **Kembali ke Website**, linking directly to `route('home')`. It appears above the active sidebar navigation and in the visible mobile header, outside the account dropdown. The alternate shared header layout also uses this component.

The link is not gated by a business capability and is available to mahasiswa, super_admin, kepala_bagian and kepala_lpka. It performs ordinary page navigation; it does not depend on browser history or `wire:navigate`. The public header still offers Dashboard for an authenticated account. Four-role response tests follow dashboard → public homepage → dashboard and verify both return-link placements. They do not simulate viewport geometry or touch.

Role-specific dashboard content, permissions, confidentiality/scoping, notification access and business operations are unchanged.

## Shared components and accessibility

- `public-page-heading`: breadcrumb navigation, current-page indicator, optional actual eyebrow/description and one semantic H1.
- `public-list-row`: full-row link, semantic H2/H3, metadata/description, optional action label and safe external/new-tab indication.
- `public-empty`: concise truthful empty state with consistent spacing.
- `website-return-link`: shared direct home link with decorative arrow hidden from assistive technology.
- `public.agenda-list`: responsive PUBLIC list reusing the existing calendar query data.

Existing skip link, focusable main landmark, real image alt text, native disclosure controls, forms/labels, CSRF, errors and questionnaire fieldset/legend associations remain. Focus outlines extend to public input/textarea controls; current filters/status tabs remain labelled. Gold is a restrained accent; readable navy/blue/text colors carry content. No animation is added, and Design V1 reduced-motion behavior is retained. This is not a full accessibility certification or a screen-reader/device audit.

## Functionality and data preservation

Only presentation and navigation enhancement are changed. The sole PHP application edit extends the existing read-only public navigation view composer to guest create/receipt views now using the public layout. Controllers, requests, actions, models, policies, queries, routes, middleware, configuration, schema, migration history, seeders, role grants and dependencies have no diff.

No working-database migration, seeding, service setup, content mutation, uploaded-byte replacement or `.env` edit was performed. Tests retain default SQLite `:memory:` and run sequentially; their controlled records and fake media are test fixtures, not live public content.

The official logo remains byte-identical: SHA-256 **8D65E838C25717429B737FCA29B86CA18B37BE517D51D68CF9A96949F9054A97**. The original square composition/white canvas and Design V1 hero/greeting CMS slots remain intact. Existing institutional service configuration and missing authentic content are not changed by this package.

## Verification

Date: 9 October 2026, Herd PHP 8.4. Full/focused runs use a 512 MB child-test limit and unchanged SQLite configuration. Existing tests are retained; none is deleted, weakened, disabled or moved to another database.

`PublicPagesDesignTest.php` adds **37 cases**, including route data sets and four-role round trips. It checks semantic chrome/headings, configured structure dimensions/full-size media access, escaped CMS text, actual links, complete guest and authenticated standard/LPJ/SK fields, requirements metadata, external destinations, WIB/public agenda isolation, publication/organization visibility, all six dynamic question types, verification controls/private headers and correspondence PDF/session receipt boundaries.

The first new-only run passed 33/36. Its three issues were test expectations: a nested heading selector, a decimal-cast size fixture and missing required logo alt text. They were corrected without changing application validation. A correspondence/receipt case was then added. The existing Design V1 suite separately passed 15 cases/199 assertions before the combined regression.

| Check | Final result |
| --- | --- |
| Focused Design/public website/R2/R4/service channels/profiles/correspondence/media/submission/questionnaire/dashboard regression | PASS: **546 tests, 3,715 assertions, 105.472 s**. Final letter labels and intake sizing were subsequently included in the full run. |
| Complete `php artisan test --compact -d memory_limit=512M` | PASS: **943 tests, zero failed, 6,002 assertions, 158.883 s**. |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS: **zero errors**, unchanged level 7 configuration. |
| `node --test tests/Frontend/PublicNavigationTest.mjs tests/Frontend/upload-guard.test.mjs` | PASS: **10 tests, zero failed/skipped**; nine navigation cases and the existing upload guard case. |
| `npm.cmd run build` | PASS: **24 modules transformed, 5.42 s**. Existing optional Fontaine notice is nonblocking. |
| `php artisan route:list --json` | PASS: **201 routes, zero duplicate names**; route definitions are unchanged. |
| `git diff --check` / final status | PASS; **36 modified tracked files, 8 new files, no deletions or staged changes**. Branch remains `design/v2` at baseline `e3cf755`. |
| Preserved scope / logo integrity | PASS: no diff in Design V1 homepage/partials/CSS/logo or business/configuration/database/route/dependency files. |
| Working application HTTP smoke checks | PASS: **22 public GET entries return 200**, each with one H1 and the original logo; secondary main scope is absent on `/`. This is an HTTP/HTML check, not browser visual QA. |

`npm.cmd` executes the normal npm build script in PowerShell. No test reset targets development MySQL. No new PHPStan ignore or baseline is introduced.

Full verification ran after the final label/sizing changes; build ran after PHP tests. Test outputs remain outside Git. Production assets are generated under the existing ignored build directory.

## Actual browser QA status and manual checklist

**MANUAL QA REQUIRED.** Browser tooling was retried for Design V2 through both CUA and the computer-use runtime. Initialization failed with **failed to write kernel assets: The system cannot find the path specified. (os error 3)**. No screenshot, interactive browser/device test or visual approval is claimed. Rendered feature/DOM assertions and build checks do not prove pixel layout or screen-reader/touch behavior.

At **http://lpka-umtas.test**, inspect the viewport matrix above with institution-approved existing content. The following routes are taken from the repository/route listing. For variable slugs/IDs, follow actual eligible records; do not fabricate live content to populate the design.

| Exact route / entry | Manual checks |
| --- | --- |
| `/` | Approved Design V1 composition, original logo, actual hero/greeting/photo fallback, news/ORMAWA/agenda/footer remain consistent. |
| `/profil/tentang-lpka`, `/profil/visi-misi`, `/profil/tugas-fungsi`, `/profil/struktur-organisasi` | Title/breadcrumbs, long paragraphs, configured structure uncropped and full-size opening, missing-image fallback. |
| `/bagian/penalaran-minat-dan-bakat`, `/bagian/kewirausahaan-dan-inkubator-bisnis`, `/bagian/konseling-dan-alumni` | Shared layout, actual descriptions/duties, long service rows and eligible news/empty states. |
| `/layanan`, `/layanan/{slug}`, `/layanan/panduan`, `/layanan/faq` | Readiness, configured external Prestasi URL, guest/student CTA, requirement metadata, native FAQ disclosure and real content. |
| `/pengajuan/tamu?service_type_id={actual-id}`, `/dashboard/pengajuan/buat?service_type_id={actual-id}` | Standard/LPJ/SK required fields, active ORMAWA choices, file controls/errors, draft/send and keyboard focus. Use approved configured services; do not change institutional setup as visual QA. |
| `/layanan/kirim-surat`, `/layanan/tanda-terima-surat` | Available/unavailable state, one PDF, sender/contact labels, errors and session-only receipt. Receipt must follow an authorized test submission. |
| `/pengajuan/cek-status`, `/layanan/cek-surat`, `/pengajuan/bukti` | Both mode tabs, correct/incorrect credentials, account link, safe results, wrapping tracking code and receipt-only secret. |
| `/ormawa`, `/ormawa?kategori=UKM`, `/ormawa?kategori=LEMBAGA_MAHASISWA`, `/ormawa/{slug}` | Category navigation, real logo proportions/fallback, long names and validated Instagram destination. |
| `/berita`, `/berita?kategori={actual-slug}`, `/berita/{slug}` | Grid/pagination/filter, actual dates/images, readable article, unpublished/deleted URL denial. |
| `/agenda?month=10&year=2026`, `/agenda?month=10&year=2026&date=2026-10-10`, `/agenda/{agenda}`, `/agenda/{agenda}/lampiran` | Narrow calendar, day/month navigation, dates/WIB, list/empty/detail layout, PUBLIC-only content and approved attachment restriction. |
| `/portal`, `/unduhan`, `/unduhan/{slug}/file`, `/kontak` | Safe new tabs, actual domains, document action/metadata/download authorization, configured contact or missing state. |
| `/kuesioner`, `/kuesioner/{questionnaire:slug}`, `/kuesioner/terkirim` | Real available surveys, question types/labels/errors, account boundary, receipt after a permitted response. |
| `/dashboard` as each of the four roles | Desktop sidebar return and visible mobile header label; website → Dashboard → Kembali ke Website → Dashboard; existing role content/authorization. |

Across routes, use keyboard Tab/Enter/Space/Escape, mobile nested menu/outside-click/link dismissal, actual long content, image loading, 200% text zoom, focus contrast and form validation. Check that controls, headings, footer and calendar do not overflow or overlap. Confirm unauthorized internal agenda/report/file IDs still fail. Real mobile Safari/Chrome and screen-reader checks remain pending.

## Assumptions, remaining issues and deferred work

- Existing CMS and public-query interfaces are the source of content. Absent portal categories/service search are not implemented, and no institutional data or official asset is invented.
- Missing/unconfigured hero, greeting, structure, contact, ORMAWA or published news remains an honest empty state. The design does not claim every live slot is populated.
- All business functionality is preserved by source scope and automated regression. Manual visual/device usability and institutional approval remain pending because browser initialization failed.
- No schema/migration, seeder, permission, dependency or route is added. Existing live LPJ/SK/correspondence configuration requirements remain the administrator's responsibility.
- Complete dashboard content/role-layout redesign, authentication screens, new workflows, integrations, AI features, release and deployment are deferred.

Recommended next step: inspect the documented routes/viewports with actual approved content and review the complete diff. Proposed commit after separate authorization: **feat: redesign public pages and improve dashboard website navigation**. No automatic commit, push or merge is performed.

## File inventory

Design V2 adds **8 files** and modifies **36 existing files**. No file is deleted. `docs/DESIGN_V1.md` remains a historical record.

Created:

- `resources/css/public-pages.css`.
- `resources/views/components/public-page-heading.blade.php`.
- `resources/views/components/public-list-row.blade.php`.
- `resources/views/components/public-empty.blade.php`.
- `resources/views/components/website-return-link.blade.php`.
- `resources/views/public/agenda-list.blade.php`.
- `tests/Feature/Design/PublicPagesDesignTest.php`.
- `docs/DESIGN_V2.md`.

Modified:

- `app/Providers/AppServiceProvider.php`.
- `resources/css/app.css`.
- `resources/js/public-navigation.js`.
- `resources/views/ai/public.blade.php`.
- `resources/views/layouts/app/header.blade.php`.
- `resources/views/layouts/app/sidebar.blade.php`.
- `resources/views/public/agenda.blade.php`.
- `resources/views/public/agendas.blade.php`.
- `resources/views/public/article.blade.php`.
- `resources/views/public/contact.blade.php`.
- `resources/views/public/division.blade.php`.
- `resources/views/public/downloads.blade.php`.
- `resources/views/public/faq.blade.php`.
- `resources/views/public/layout.blade.php`.
- `resources/views/public/letter-form.blade.php`.
- `resources/views/public/letter-receipt.blade.php`.
- `resources/views/public/letter-tracking.blade.php`.
- `resources/views/public/news-list.blade.php`.
- `resources/views/public/news.blade.php`.
- `resources/views/public/ormawa-list.blade.php`.
- `resources/views/public/ormawa.blade.php`.
- `resources/views/public/ormawas.blade.php`.
- `resources/views/public/page.blade.php`.
- `resources/views/public/portal.blade.php`.
- `resources/views/public/questionnaire-form.blade.php`.
- `resources/views/public/questionnaire-receipt.blade.php`.
- `resources/views/public/questionnaires.blade.php`.
- `resources/views/public/service.blade.php`.
- `resources/views/public/services.blade.php`.
- `resources/views/public/tracking-navigation.blade.php`.
- `resources/views/submissions/form.blade.php`.
- `resources/views/submissions/guest-create.blade.php`.
- `resources/views/submissions/guest-layout.blade.php`.
- `resources/views/submissions/guest-receipt.blade.php`.
- `resources/views/submissions/guest-tracking.blade.php`.
- `tests/Frontend/PublicNavigationTest.mjs`.
