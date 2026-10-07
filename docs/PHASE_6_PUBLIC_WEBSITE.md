# Phase 6 — Public Website

Phase 6 builds the public LPKA UMTAS website separately from the authenticated application. It reuses database divisions, service types, requirements, submission entry points, and identity-verified guest tracking. It adds only the public content domains and their minimum Super Admin editor. No questionnaire engine, report archives, exports, integrations, or AI are introduced.

## Content architecture and schema

Migration `2026_10_07_000009_create_public_website_tables` adds eight tables and a nullable public `duties` field to existing divisions:

| Table | Purpose |
| --- | --- |
| pages | Five fixed institutional/guidance slots: slug, title, plain-text content, meta description, active flag. |
| public_site_settings | One institution record for name, short description, hero image/alt text, and contact information. |
| organization_members | Nullable verified name, position, optional parent and division, photo/alt text, order, active flag. Parent references support the institutional hierarchy. |
| faqs | Question, answer, order, active flag. |
| post_categories | Unique category slug and name. |
| posts | Category, author, optional related division, title/slug, excerpt/content, thumbnail/alt text, DRAFT/PUBLISHED state and publication date; soft deletes. |
| quick_links | Name, configured HTTP(S) URL, description/icon, order, active flag. Unconfigured seed links are inactive. |
| downloads | Public-only document metadata, unique slug, uploader, category, active/publication fields; soft deletes. |

Posts belong to categories, authors, and optionally divisions. Categories have posts. Organization members have parent/children and division relationships; downloads belong to uploaders. Foreign keys preserve referenced master/history records. Unique slugs and publication/order indexes support public queries. Service or division information is queried from its existing domain rather than copied into separate public tables.

Content is stored as plain text and escaped when rendered. This deliberately keeps the institutional editor small and avoids adding a general CMS, HTML sanitizer dependency, or rich-text engine.

## Routes and controllers

`PublicWebsiteController` handles page retrieval; `PublicSiteQuery` provides bounded homepage queries and shared institutional/navigation data. Public collection pages use pagination and eager-loaded relationships. No public content query reads submissions, approvals, internal comments, files, or report archives.

| Public route | Surface |
| --- | --- |
| `/` | Beranda (`home`, preserving the existing route name). |
| `/profil/{slug}` | Tentang LPKA, Visi & Misi, Struktur Organisasi, Tugas & Fungsi. Only these predefined profile slugs resolve. |
| `/bagian/{slug}` | Active division's public description/duties, active related services, and published related news. |
| `/layanan` and `/layanan/{slug}` | Available service list/detail, document requirements, account/guest CTAs. |
| `/layanan/panduan` and `/layanan/faq` | Database-maintained guidance and active FAQs. |
| `/berita` and `/berita/{slug}` | Published news with category filtering and slug detail. |
| `/portal` | Active ordered external links. |
| `/unduhan` and `/unduhan/{slug}/file` | Published public documents and controlled downloads. |
| `/media/{kind}/{identifier}` | Published/active hero, news, or organization image only. |
| `/kontak` | Configurable institutional contact information; no message-submission form. |
| `/kuesioner` | Honest availability state only, with no questionnaire tables or responses. |

The public Cek Status navigation goes directly to the existing `/pengajuan/cek-status` GET/POST flow. Its code-plus-email/NIM verification, redaction, POST validation, and rate limits remain unchanged. Service CTAs use the existing mahasiswa/guest submission routes; this phase does not rebuild submission behavior.

## Homepage and design

Beranda includes institutional identity and description, Ajukan Layanan and Cek Status Pengajuan links, a real-photo slot, available services, active divisions, latest published news, portal links, and public downloads. No submission statistics are displayed, avoiding unnecessary public access to that domain.

Public pages use a separate light Blade layout and scoped Tailwind styles. Typography, whitespace, thin borders, editorial lists/grids, and restrained charcoal actions provide hierarchy. There are no gradients, glass effects, large decorative cards, fabricated photographs, or fake metrics. The existing internal font and application styling remain in place.

The desktop navbar and collapsible mobile menu contain Beranda, Profil and its four children, database-driven Bagian, Layanan with four children, Berita, Kuesioner, Portal, Unduhan, Kontak, and Login (Dashboard when already signed in). Mobile and submenu interactions use native details/summary controls with keyboard support. A skip link, focus-visible outlines, semantic landmarks, image alt text, responsive grids, overflow-safe requirement tables, page titles, descriptions, and canonical URLs are included. Public styling is scoped to `.public-site`.

## Minimum Super Admin management

Entry point: `/dashboard/konten/news`, linked as Website Publik. `PublicContentController`, `SavePublicContentRequest`, `SavePublicContentAction`, and a fixed `PublicContentRegistry` implement only these known sections:

- Institutional pages, organization, FAQs, contact/identity, and division public descriptions: `manage-settings`.
- News and categories: `manage-news`.
- Portal links: `manage-quick-links`.
- Public downloads: `manage-downloads`.

Every editor request requires authentication, verification, active account state, the existing Super Admin role, and `UserPolicy::managePublicContent` for the requested section. Direct permissions do not grant access to other roles. Institutional page/settings slots and divisions are edited rather than created through this editor. The editor cannot alter division identity, activation, roles, or submission data. News supports draft/publish/unpublish and soft deletion. Other public records can be deactivated; public downloads also support soft deletion.

Validation covers slugs, parent/category/division references, organization cycles, publication dates, active HTTP(S) links, booleans, sizes, extensions, actual byte-detected MIME types, and required image descriptions. File metadata and author/uploader IDs are assigned by the server. Saves use transactions with cleanup of newly written files when database persistence fails. Administrative saves/deletions write actor/subject application log events; a queryable audit subsystem remains a later phase.

## File isolation and publication

- `public_downloads`: separate non-web-served root `storage/app/public-downloads`; supported PDF/DOCX/XLSX up to 20 MB.
- `public_media`: separate non-web-served root `storage/app/public-media`; supported JPG/JPEG/PNG/WebP up to 4 MB. SVG is rejected.
- Files receive randomized names and original upload extensions only after validation. Document originals/MIME/size are preserved as metadata.
- Public file routes resolve an eligible record and accept only the generated `downloads/filename.ext` or `media/filename.ext` namespace. They never accept arbitrary path input, switch disks, or resolve submission/report records.
- News must be PUBLISHED with a non-null publication date at or before now. Downloads must be active with a reached date. Draft/future/deleted news images and inactive documents are unavailable by direct URL.
- Download responses use attachment disposition, octet-stream, nosniff, and no-store caching. Image responses revalidate rather than relying on a long public cache.
- The existing submission disk and download authorization remain unchanged. No sensitive files are copied into `public/`, and no new storage symlink is required.

## Seed content and assumptions

`PublicWebsiteSeeder` is repeatable and uses first-or-create semantics, preserving administrator edits. It seeds the known institutional identity, five page slots, five positions (Wakil Rektor III → Kepala LPKA → three division heads), seven categories, four procedural FAQs, and five inactive portal placeholders. No demo posts/downloads, real personnel names, contact numbers, external endpoints, or synthetic photos are invented.

Visi & Misi and Tugas & Fungsi need official institutional wording. Names/photos, contact information, and portal URLs also need approved data. Until configured, the public site shows a clear institutional availability state. Activating a portal requires a valid URL. The organization hierarchy is a display structure, separate from application accounts and role authorization.

The official brand palette/logo was not supplied, so the public site uses the existing neutral institutional typography and restrained charcoal. Publication dates follow the existing application timezone. Category filters use slugs; public submission tracking never uses numeric IDs. Numeric organization image IDs describe already-public personnel records, not submissions.

## File inventory

Created:

- `app/Models/{Page,PublicSiteSetting,OrganizationMember,Faq,PostCategory,Post,QuickLink,Download}.php`
- `app/Services/PublicWebsite/{PublicSiteQuery,PublicContentRegistry,PublicUploadValidator}.php`
- `app/Actions/PublicWebsite/SavePublicContentAction.php`
- `app/Http/Controllers/PublicWebsite/{PublicWebsiteController,PublicAssetController,PublicContentController}.php`
- `app/Http/Requests/PublicWebsite/SavePublicContentRequest.php`
- `database/migrations/2026_10_07_000009_create_public_website_tables.php`
- `database/seeders/PublicWebsiteSeeder.php`
- `routes/{public-website,public-content}.php`
- `resources/views/public/{layout,navigation,home,page,organization-tree,division,services,service,faq,news,news-list,article,portal,downloads,contact,questionnaires}.blade.php`
- `resources/views/public-content/{navigation,index,form}.blade.php`
- `tests/Feature/PublicWebsite/PublicWebsiteTest.php`
- `docs/PHASE_6_PUBLIC_WEBSITE.md`

Modified:

- `app/Models/Division.php` — public duties field is fillable.
- `app/Policies/UserPolicy.php` — public-content section authorization.
- `app/Providers/AppServiceProvider.php` — public page context composer.
- `config/filesystems.php` — isolated file disks.
- `database/seeders/DatabaseSeeder.php` — public master seeder registration.
- `resources/css/app.css` — scoped public styling.
- `resources/views/layouts/app/sidebar.blade.php` — content-management entry point.
- `routes/web.php` — public and editor route registration.

## Verification and limitations

The Phase 6 migration and PublicWebsiteSeeder succeeded on the existing development MySQL database. The public-site feature suite contains 36 cases covering navigation, unauthenticated pages, active service/department rules, news publication/filtering/deletion, link ordering/schemes, download isolation, confidential non-disclosure, existing tracking, escaped editable content, internal protection, section permissions, uploads/MIME/size, image publication, organization cycles, and repeatable seed data.

Verification on 7 October 2026 used Herd PHP 8.4 and the existing separate MySQL `lpka_umtas_testing` database for the full test suite:

| Check | Result |
| --- | --- |
| Development migration | Succeeded; all migrations are marked Ran, including Phase 6 in batch 6. |
| PublicWebsiteSeeder | Succeeded; repeatability and preservation of administrator edits also pass feature tests. |
| Formatter (`php vendor/bin/pint --test`) | Passed. |
| PHPStan (`php vendor/bin/phpstan analyse --memory-limit=512M --no-progress`) | Passed, zero errors; no global PHP memory change. |
| Full suite (`php artisan test --compact`) | 237 tests passed, zero failed; 1,262 assertions, 51.12 seconds. Includes all Phase 1–5 regressions and 36 Phase 6 cases. |
| Production frontend (`npm run build`) | Passed. The existing optional fontaine font-fallback notice is non-blocking; no dependency was added. |
| `git diff --check` | Passed. |

Browser visual QA could not start because the browser tool returned `failed to write kernel assets: The system cannot find the path specified. (os error 3)`. Desktop/tablet/mobile grids and navigation markup are implemented and rendered in feature tests, but browser screenshots and device interaction are unverified.

Additional limitations: official text/media/contact/URLs still require institution-approved content; replacement files are retained without an orphan-file cleanup utility; MIME/container checks are not malware scanning; content is plain text rather than rich HTML; no questionnaire functionality is available yet. Internal reports remain entirely outside this public domain.
