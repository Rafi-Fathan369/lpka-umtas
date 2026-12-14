# Public service cards, detail and managed photos — 21 October 2026

Scope: existing public service cards/detail, the photo controls within Super Admin → Kelola Layanan, and related media/backup validation. The working branch is `qa/v1`; existing dirty changes are retained. No dependency, role, permission, seeder, commit, push or merge is added. Other dashboard layouts and institutional workflows are not redesigned.

## Root causes and behavior

The detail template had `@elseMengikuti` without a separator, so Blade treated it as literal text. The rewritten view uses explicit conditional blocks and a shared `PublicServicePresentation` for audience and destinations. Catalogue, division cards and detail reuse this decision, with proposal-linked LPJ taking priority over other metadata. Internal students receive their exact service intake URL; guests receive the same authenticated destination (preserving intended login) and the existing guest path when allowed. External forms retain their validated URL/custom label/new-tab safeguards. Only actual configured correspondence uses the existing Kirim Surat route. Unready services show information; staff are not given a Dashboard button as a substitute for an unavailable student action.

Audience text comes from persisted configuration: Untuk Mahasiswa UMTAS, Terbuka untuk Umum, or Menggunakan Formulir Eksternal. Requirements remain dynamic, with actual required/optional state, formats, size and descriptions. The detail has image/illustration, restrained hero, eligibility, document list and applicant-facing steps; it does not enumerate staff workflow internals. LPJ remains accessible through the approved original proposal after activity-date verification; no free LPJ intake, deadline recalculation or historical approval edit is introduced.

## Per-service photos

The existing Kelola Layanan information tab contains a separate CSRF-protected photo form. It supports upload/replace/removal, alt description, horizontal/vertical focal position 0–100%, shade 0–70%, and Card/Hero ratio previews. Uploaded original bytes are not cropped or overwritten. The public card and detail share the stored focal/shade values with responsive `object-fit: cover` crops. No real or AI campus photo is fabricated. Without valid media, a local SVG illustration is displayed.

Only active verified Super Admins with the existing `manage-services` capability and ServiceType policy can upload/preview. Form Request and direct action validation check actual JPG/PNG/WebP image content, extension, maximum 5 MB, 6000 × 6000 dimensions, alt text and display-control bounds. Clients cannot select a storage path or another target ID. Fresh actor/policy checks and a service-row lock protect mutation. Existing model audit hooks execute within that transaction. A failed write/audit removes the new file while keeping the previous reference and bytes. Earlier image bytes are retained after replacement/removal, matching CMS retention.

Photos use randomized Laravel names under `media/` on the existing private-root `public_media` disk. A service-specific public image route resolves only a publicly available service and validates the stored media reference/MIME; hidden, inactive, archived, missing and unsafe references fail closed. Separate policy-checked admin preview works for unpublished services with private/no-store headers. Public responses retain `nosniff`. Referenced service photos are excluded from orphan-recovery choices and included conditionally in backup reference auditing, including inactive owners and compatibility with pre-photo schemas.

Photo hover, button states and card elevation are scoped. IntersectionObserver/Web Animations reveal cards, hero and sections when visible, including newly filtered results; reduced-motion changes cancel animations. Without JavaScript/observer support, content remains visible and GET filtering still works. Preview object URLs/listeners are cleaned up on replacement/navigation. The editor validates client-side size/type as a convenience; the server remains authoritative.

## Actual configuration discrepancy — resolved by owner instruction

A read-only local audit found **LPJ01 / Laporan Kegiatan** stored as **CORRESPONDENCE**, institution scope, with one PDF requirement. Therefore its existing Kirim Surat destination came from the database, not a name-based button bug. Proposal **PROP** already points to the separate **LPJ-PROP / LPJ Proposal Kegiatan** service. The active **SURAT** row uses STANDARD rather than CORRESPONDENCE and must not be silently substituted for the real letter module.

After clarification in plain language, the owner answered “hapus aja kalo ga guna”. The conservative implementation uses the existing `ChangeServiceLifecycleAction` to deactivate LPJ01 rather than delete its master configuration. Before mutation, inspection found zero submissions, zero workflow steps, zero current/historical proposal links and one document requirement. That requirement and all other service fields/configuration remain retained. LPJ01 no longer appears in public catalogue/detail or offers the misleading Kirim Surat action. PROP still points to LPJ-PROP.

The mutation ran only on guarded local MySQL `lpka_umtas`, with the existing active verified authorized Super Admin (ID 1), and appended one existing service-configuration audit event. Hash comparisons verified fourteen other business tables, all other service rows and all previous audit rows unchanged; only LPJ01's active flag/update timestamp changed. No name/profile/workflow was guessed or rewritten. No current CORRESPONDENCE service remains available after this user-authorized deactivation. The generic SURAT row is not silently repurposed; if public correspondence is needed later, an administrator must configure its intended service explicitly. Historical letter records/tracking, if present elsewhere, are not deleted.

## Schema and verification

Additive migration: `2026_10_21_000002_add_service_photos.php` adds nullable photo path/alt and display-only x/y/shade defaults (50/50/35) to `service_types`. It passed on SQLite test databases and working development MySQL. Before executing only this migration, the helper verified local environment, loopback MySQL, configured database and actual `SELECT DATABASE()` equal `lpka_umtas`. Before/after original-column hashes matched across fifteen business tables / 277 rows, including service configuration, users, role grants, submissions, histories, approvals and audits. No reset/destructive migration or seeder ran. The separate, subsequently authorized LPJ01 deactivation is described above.

| Verification | Result |
| --- | --- |
| Relevant SQLite regression | PASS: 463 tests, 3,260 assertions, 250.760 seconds; no failures/skips. |
| Isolated MySQL regression | PASS: 149 tests, 931 assertions, 293.841 seconds; zero failures/skips. Service photos, existing service-media behavior, Proposal/LPJ H+7 and backup references. |
| JavaScript suite | PASS: 48 tests, zero failures/skips. Includes actual photo editor and intersection/reduced-motion behavior. |
| Pint | PASS: `php vendor/bin/pint --test`. |
| PHPStan | PASS: zero errors; full configured paths, 512 MB, no new baseline/ignores. |
| Production frontend build | PASS: `npm.cmd run build`, 16.10 seconds. Existing non-blocking font/plugin timing notices do not prevent output generation. |
| Working-site HTTP | PASS: catalogue plus six currently public service details return 200 without raw conditional Blade directives. Deactivated LPJ01 detail returns 404. No working fixture was created. |
| Git whitespace / final status | `git diff --check` PASS after documentation changes. Branch remains `qa/v1`; existing unrelated dirty changes retained, no staging/commit/push/merge. `.env` remains ignored. |

The initial regression passed 460/463 cases. Its three failures identified Symfony's default public cache marker on the administrative preview, a new inactive-account test expecting redirect instead of the existing secure 403, and an institution-scope label removed by the rewritten view. Explicit private preview caching, the correct inactive authorization expectation and restoration of the original label fixed them. The complete final 463-case rerun above passed; no test was disabled. Tests used isolated SQLite `:memory:` with a separate compiled-view directory; they did not create working-database submissions, accounts or photo fixtures.

The additional MySQL run used the existing isolated `lpka_umtas_testing` database. A parent connection check and a separate child bootstrap guard both verified testing environment, loopback host, configured database and actual `SELECT DATABASE()` before RefreshDatabase tests. Credentials were passed in memory without printing or writing their values. Both database suites ran sequentially with separate compiled-view directories and no competing fake-storage runs. PHP 8.4 used a 512 MB limit and disabled CLI OPcache to avoid the existing Windows shared-file-mapping issue.

## File inventory

Created for this task (15 files):

- `database/migrations/2026_10_21_000002_add_service_photos.php`.
- `app/Actions/Services/SaveServicePhotoAction.php`.
- `app/Http/Requests/ServiceMaster/SaveServicePhotoRequest.php`.
- `app/Http/Controllers/ServiceMaster/ServicePhotoController.php`.
- `app/Services/PublicWebsite/PublicServicePresentation.php`.
- `resources/views/components/service-visual-art.blade.php`, `service-media.blade.php`, `public-service-card.blade.php`, `public-service-actions.blade.php`.
- `resources/views/service-master/photo-form.blade.php`.
- `resources/css/service-records.css`, `resources/js/service-media.js`.
- `tests/Feature/PublicWebsite/ServicePhotosTest.php`, `tests/Frontend/ServiceMediaTest.mjs`.
- `docs/PUBLIC_SERVICE_PHOTOS.md`.

Modified for this task (21 existing files, including pre-existing untracked work):

- `app/Models/ServiceType.php`: photo annotations; no general mass-assignment of uploaded paths.
- `routes/service-master.php`, `routes/public-website.php`: protected photo actions and public service image kind.
- `app/Http/Controllers/PublicWebsite/PublicAssetController.php`: current publicly available service photo resolution.
- `app/Services/PublicWebsite/PublicSiteQuery.php`, `PublicMedia.php`: linked LPJ payload and reference-aware recovery.
- `app/Services/Backup/BackupFileReferences.php`: conditional service photo references.
- `resources/views/public/services.blade.php`, `service.blade.php`, `division.blade.php`: shared cards, detail and payload.
- `resources/views/components/public-division-service.blade.php`: matching media and destinations.
- `resources/views/service-master/service-form.blade.php`: separate existing-service photo form.
- `resources/css/app.css`, `resources/js/app.js`, `resources/js/service-portal.js`: scoped assets and reveal initialization after filtering.
- `tests/Feature/RevisionV1/BackupTest.php`: photo-reference backup regression.
- `tests/Feature/PublicWebsite/PublicWebsiteTest.php`, `ServicePortalTest.php`; `tests/Feature/RevisionV1/CorrespondenceTest.php`, `ServiceChannelsTest.php`; `tests/Feature/RevisionV2/PublicServicesTest.php`: requested CTA wording with destination/authorization assertions retained.

One additive migration; zero new seeders, dependencies or permissions. Existing service lifecycle and audit mechanisms perform the separately authorized local deactivation; no cleanup command or production fixture is committed.

## Manual QA and limitations

Browser inventory returned no available apps/browsers. Interactive visual/mobile QA remains pending. Use approved real photos to check Card/Hero preview, saved crop at desktop/mobile widths, shade 0/35/70, photo replacement/removal, keyboard focus, large service names, empty results, GET/AJAX filters, reduced motion and button destinations for each role. Test real login return-to-service and an approved proposal-to-LPJ journey without creating dummy working records automatically.

Application checks are not malware scanning. Local PHP reports `file_uploads=1`, `upload_max_filesize=20M` and `post_max_size=20M`, permitting the 5 MB photo limit plus form overhead. Deployment web-server/proxy limits require their own verification; original limits were not changed. Filesystem writes are not crash-atomic, and abrupt termination can leave an orphan. Old image retention is intentional; no bulk cleanup is added. Photo publication follows the service's existing public/active state; no second publication workflow is introduced. Full-project regression, interactive browser/device review and deployment/load testing are not claimed by this scoped change.
