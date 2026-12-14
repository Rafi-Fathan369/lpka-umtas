# Revision V1 — LPKA UMTAS

## Purpose

R0 records an architecture audit, dependency analysis, safe migration plan, and implementation specification for Revision V1. It does not implement revision features, change application behavior, or authorize starting R1. Each later revision step requires its own instruction and verification.

Audit date: 8 October 2026, Asia/Jakarta. The revision request supersedes the earlier homepage/navigation/display requirements only for the planned revision; existing Phase 1–10 behavior remains the baseline until the corresponding step is implemented.

## Current Baseline

- Confirmed branch: `revision/v1`. Initial working tree: clean.
- Baseline commit: `358117f` (`feat: complete phase 10 ai integration`). Phase 1–10 are implemented. `main` is the stable baseline and must not be checked out, merged, pushed to, or rewritten by this work.
- Runtime inspected: Herd PHP 8.4.26. `composer.lock` records Laravel 13.34.0, Fortify 1.40.0, Livewire 4.4.7, Flux 2.20.1, and Spatie Laravel Permission 8.3.0. Blade/Tailwind/Vite provide the current interface.
- The application is a modular Laravel monolith: thin controllers, Form Requests, transactional Actions, Services/query objects, resource Policies, registered Gates, middleware, notifications, and queued jobs. No application repository layer was found. Livewire classes under `app/Livewire` cover account/settings/logout; operational modules primarily use Blade controllers and forms.
- Exactly four initial roles and eighteen capability names are defined in `RolePermissionSeeder`: `mahasiswa`, `super_admin`, `kepala_bagian`, `kepala_lpka`. PMB/KWI/KAL are database divisions. One `kepala_bagian` role uses `division_id`; organization display records are not accounts or authorization assignments.
- `php artisan migrate:status` reports all nineteen migrations Ran, including the portable Phase 9 identity correction and Phase 10 tables. R0 ran no migration, seeder, database reset, or backup.
- `config/app.php` currently uses UTC. Agenda input/display must explicitly convert institution times in Asia/Jakarta to/from UTC; do not reinterpret historical submission/report timestamps by changing the global timezone casually.
- Last recorded Phase 10 verification: 447 tests passed, zero failed, 2,532 assertions on unchanged SQLite `:memory:`; an additional MySQL Phase 10 run passed 72 cases/287 assertions. Pint, PHPStan (zero errors), and frontend build passed. These are baseline results recorded in [PHASE_10_AI.md](PHASE_10_AI.md), not a new R0 test run.

Source review covered `AGENTS.md`, [PRD.md](PRD.md), [ERD.md](ERD.md), [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md), Phase 1–10 documents, and the affected migrations, models, controllers, requests, actions, policies, queries, gates, middleware, routes, views, storage, seeders, dependencies, and tests. Older phase documents describe the state at their completion; current source and later phase changes resolve historical descriptions such as the absence of audit tables or notification email. The original implementation plan's pre-foundation dependency/runtime warnings are historical, not current missing dependencies.

## Revision Scope

| Requirement | Recommended architecture | Delivery |
| --- | --- | --- |
| Homepage | Reuse settings, public queries/layout, published news and quick links. Ordered sections: hero, Sambutan, ORMAWA highlights, public Agenda, latest news, portal, footer. Services remain in navigation/CTAs. | R2; Agenda section completed in R4 |
| Sambutan Kepala LPKA | Nullable fields on the existing institution settings record; explicit visibility default false. Independent editorial content, not an account/role lookup. | R2 |
| ORMAWA | One new master entity; UKM / LEMBAGA_MAHASISWA categories, public active list/filter/detail, Super Admin management. | R2 |
| Struktur Organisasi | One official image on the existing settings record and existing profile page. Stop rendering/querying the tree; retain members, relationships, images, and management data. | R2 |
| LPJ | Generic submission with activity metadata, nullable ORMAWA association, exactly one required PDF document category, existing configurable workflow/revisions. | R3 |
| SK Kepengurusan | Generic submission with required ORMAWA association, configured input requirements/workflow, separate authorized official output file/version. | R3 |
| INTERNAL / EXTERNAL_LINK | Configuration on `service_types`; new internal intake enforced server-side; historical submission channel/profile snapshots preserved. | R1 |
| Administrative archive | Private index entries referencing authoritative submission input/output versions. Keep Phase 8 uploaded reports separate. | R3, extended to letters in R5 |
| Agenda | New dated event entity, public/internal scope, list/detail/bounded month grid, optional versioned attachment. | R4 |
| Kirim Surat / tracking / classification / disposition | One correspondence intake profile within generic `submissions`; one-to-one letter details and disposition records. One public form/PDF; internal lifecycle and privacy projections. | R5 |
| Letter to Agenda | Reviewed manual form, optional source submission reference, no PDF copy or compulsory AI extraction. | R5 |
| Backup | Protected CLI/Artisan operation, database/files manifest, restore verification, optional deployment scheduler; off-site infrastructure separate. | R6; manual backup prerequisite before R1 |
| Navigation | Add ORMAWA and Agenda when their routes exist; Kirim Surat under Layanan. Preserve Login/Dashboard and all existing destinations. | Incrementally R2/R4/R5; final integration R6 |
| Final design | Functional usability only; global UI/UX polish remains a separate future instruction. | Outside Revision V1 |

No new service-specific submission root, permission-bypass role, public administrative download, external provider, paid AI requirement, rich-text CMS, or autonomous extraction is proposed.

## R1 — Foundation & Service Configuration

The numbered items below retain the R0 proposal. The R1 delivery record immediately following them refines its shared-schema scope under the subsequent R1 instruction: form profiles and submission snapshots wait for their consuming features in R3/R5.

1. Require a recoverable database/file backup before the first schema change. Automated backup tooling is R6; a verified operator-managed backup is the prerequisite for R1.
2. Add `submission_method` (`INTERNAL`, `EXTERNAL_LINK`, default `INTERNAL`), nullable `external_url`, and `form_profile` (`STANDARD`, `LPJ`, `ORMAWA_SK`, `CORRESPONDENCE`, default `STANDARD`) to service configuration. These are technical profiles, not hard-coded service names/divisions or a universal approval sequence.
3. Snapshot `form_profile` and `submission_method` on newly created submissions using trusted server configuration; defaults preserve legacy records. Do not infer old LPJ/SK/letter records from their names/titles. The specialized profiles remain unavailable until R3/R5 validation and policies exist.
4. INTERNAL retains the current application flow. EXTERNAL_LINK requires an administrator-approved HTTPS URL; reject unsafe schemes, embedded credentials, control characters, and malformed URLs. Show a clear external-form notice/link. Do not fetch the URL, auto-submit data, append applicant identifiers, or claim local tracking/approval for external form responses.
5. Validate intake method at requests and Actions, including forged service IDs and direct uploads/submission URLs. Switching a service to EXTERNAL_LINK affects new intake; it must not delete old submissions or interrupt existing INTERNAL drafts/revisions/workflows merely because the current channel changed. Keep existing availability/confidentiality rules and document their distinction from channel rules.
6. Freeze a service's form profile once submissions reference it; create another configured service if its intake purpose changes. Continue the current workflow-configuration freeze while active submissions exist and referenced-step deletion restrictions. Channel changes remain separately auditable.
7. Extend service editor/policies, public CTAs, applicant/guest selectors, and Phase 10 service knowledge facts/checksums so recommendations point to the correct current public service flow. New revision entities are not automatically AI-indexable.

Acceptance: legacy defaults/flows unchanged; invalid external configuration and direct INTERNAL bypass denied; history retained across channel changes; one role per division boundary; existing in-progress workflows continue; repeatable forward migration on populated SQLite and MySQL. No ORMAWA, LPJ, Agenda, or letter functionality starts here.

### R1 delivery — 8 October 2026

R1 extends the existing service master and generic intake only. No future module/table, dependency, seeder, role, permission, route, or final visual redesign is introduced. The Phase 1–10 migrations, `.env`, `phpunit.xml`, earlier tests, and private storage configuration are unchanged.

**Schema and domain.** New migration: `database/migrations/2026_10_08_000001_add_submission_channel_to_service_types.php`. It adds only two fields to `service_types`:

| Field | Definition | Purpose |
| --- | --- | --- |
| `submission_method` | varchar(20), non-null, default `INTERNAL` | Current new-intake channel, centrally represented by the string-backed `ServiceSubmissionMethod` enum (`INTERNAL`, `EXTERNAL_LINK`). |
| `external_url` | varchar(2048), nullable | Administrator-configured external form destination; required and validated for EXTERNAL_LINK. |

Portable Laravel schema APIs use the selected connection explicitly. Column existence checks allow a forward retry after partially committed DDL. No old table/row is dropped or reclassified. The normal `down()` removes only these new configuration columns; it is not a deployment recovery instruction. Once configuration is used, prefer a corrective forward migration.

No `submissions` fields or snapshots are added in R1. Every existing/new locally stored submission currently originates from INTERNAL intake; external responses are never stored here. A channel snapshot adds no distinction at this stage, and profile metadata has no implemented consumer. R3/R5 can introduce server-owned profiles/snapshots with legacy INTERNAL/STANDARD defaults alongside actual profile validation and authorization. The original R0 profile-freeze proposal applies when profiles exist; it is not claimed as implemented in R1. Activity/ORMAWA/output/letter metadata and all seven proposed future tables remain deferred.

**Management and authorization.** `ServiceType` casts the enum, supplies the legacy default, exposes the internal query scope/channel predicate/safe destination, and validates channel/URL on ordinary model saves. `ServiceTypeRequest` validates the same configuration and rejects premature `form_profile` input. Existing clients omitting the new fields get INTERNAL on creation and retain the persisted channel/URL on updates. The current Super Admin + `manage-services`, active-account policies and authenticated/verified management routes remain authoritative. Existing controllers continue saving configuration and its administrative audit atomically; no new management system or blanket role bypass is added.

The editor adds labelled channel/URL fields. INTERNAL allows a null URL; switching channels retains requirements/workflow definitions and historical records. EXTERNAL_LINK requires a complete HTTPS destination, following the stricter R0 rule. HTTP, script/data/file/relative schemes, credentials, raw/encoded control characters, backslashes, malformed or overlong URLs are rejected. `SafeExternalServiceUrl` is reused by requests, model validation, and public link resolution. Nothing fetches a destination or appends applicant identity. External URLs are excluded from application-log attributes/changes, and the existing administrative audit retains its safe allowlist without URL/query data.

**Public and intake behavior.** The public service list identifies external forms and still links to the existing service detail page. External detail shows an escaped persisted “Isi formulir” link with `target="_blank"` and `rel="noopener noreferrer"`, accessible new-tab text, and an explicit notice that responses have no local tracking/approval. Its internal/login/guest intake CTAs and local requirements table are omitted. Existing INTERNAL CTAs/layouts remain available. Query parameters cannot supply/replace a destination; an invalid URL injected directly through the database produces an unavailable-form message. Existing active-service/division publication checks still apply.

Student/guest selectors include INTERNAL services only; requesting an unavailable/external service explicitly returns 404. A forged POST fails validation with 422. `CreateSubmissionAction` independently reloads and locks the service before checking its current channel, so a stale model or direct Action call cannot create a local root, history, or file for EXTERNAL_LINK. Client-supplied channel/URL/profile fields are prohibited in intake and never mass-assigned. Existing draft send/upload, revision, approval, historical queries/tracking and resource/file policies remain channel-independent. Service/division availability, ownership and confidentiality rules continue to apply; channel changes do not grant historical access or override deactivation.

**Existing service knowledge.** `KnowledgeCatalog` places controlled channel facts before bounded service content, so a channel change invalidates the old checksum. External knowledge directs users to the current public service page and omits local requirement instructions and destination URL/query data. Stale service indexes are excluded until an authorized explicit reindex; existing service sources require reindex after deployment because the service content format changed. No live provider, paid call, automatic indexing or new AI capability is introduced.

**Preflight and migration verification.** Starting branch was `revision/v1`, working tree clean, with R0 at `e54fff1` and Phase 1–10 at `358117f`. `backups/lpka_umtas_before_revision_v1.sql` was 91,590 bytes, contained 48 table definitions and a dump-completion marker, and restored into the separately named `lpka_umtas_r1_backup_20261008_012815` database. All 48 tables/225 rows matched development exactly before DDL, including 19 migration rows. Five configured application storage roots contained zero files excluding `.gitignore`; there were no authoritative bytes to copy. The existing `/backups/` ignore rule covers the dump; no SQL file is tracked. No backup tooling/schedule/off-site integration was built.

The initial verification helper copied the original connection's `name` into its alias. Laravel's migrator consequently applied the additive columns to development while recording the migration in the restore database. The helper was corrected to remove that inherited name and verify the selected database. Forward reconciliation completed the restored schema and development ledger without dropping columns or resetting data. Comparing all original columns confirmed 47 data tables/206 historical rows unchanged; both ledgers contain 20 applied migrations, and all eight legacy services are INTERNAL with null URLs. Repeated forward application also succeeded. The isolated restore database is retained for operator review; no destructive cleanup was run.

**Files created (4):**

- `app/Enums/ServiceSubmissionMethod.php`.
- `app/Rules/SafeExternalServiceUrl.php`.
- `database/migrations/2026_10_08_000001_add_submission_channel_to_service_types.php`.
- `tests/Feature/RevisionV1/ServiceChannelsTest.php`.

**Files modified (13):**

- `app/Models/ServiceType.php`, `app/Models/Concerns/LogsServiceConfigurationChanges.php`.
- `app/Http/Requests/ServiceMaster/ServiceTypeRequest.php`, `app/Http/Requests/Submissions/StoreSubmissionRequest.php`.
- `app/Actions/Submissions/CreateSubmissionAction.php`.
- `app/Http/Controllers/Submissions/SubmissionController.php`, `GuestSubmissionController.php`.
- `app/Services/Ai/KnowledgeCatalog.php`.
- `resources/views/service-master/service-form.blade.php`, `index.blade.php`.
- `resources/views/public/service.blade.php`, `services.blade.php`.
- `docs/REVISION_V1.md`.

**Tests.** The new file contains 38 cases covering model/database/legacy defaults, populated SQLite migration and repeat application, administrator creation/updates and older clients, unsafe destinations, invalid channels/profiles, direct model validation, guest/non-admin denial even with a direct capability, persisted/escaped CTA attributes and URL tampering, invalid direct-database destinations, unchanged internal CTAs, guest/student forged intake, stale Action inputs with no writes, both channel flips, historical drafts/files/approvals/revisions, confidential division isolation, service knowledge invalidation/reindex, and URL-free audit/application logs. Existing tests are preserved.

**Final verification (Herd PHP 8.4, 8 October 2026):**

| Check | Final result |
| --- | --- |
| Focused SQLite service/submission/workflow/AI/R1 tests | Passed: 214 cases, 1,159 assertions, zero failures; 91.492 seconds. |
| Supplemental MySQL R1 tests | Passed: 38 cases, 244 assertions, zero failures; 32.167 seconds. Only the separate `lpka_umtas_testing` database was used. |
| `php artisan test` | Passed on unchanged SQLite `:memory:` configuration: 485 tests, 2,776 assertions, zero failed/skipped; 89.681 seconds. Includes all 447 baseline cases and 38 new R1 cases. |
| `php vendor/bin/pint --test` | Passed. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | Passed, zero errors. |
| `npm.cmd run build` | Passed: 22 modules, 9.68 seconds. Existing optional Fontaine and plugin timing notices are non-blocking; no dependency was added. |
| `php artisan route:list` | Succeeded: 158 total routes (102 excluding vendor); R1 adds no route. |
| `php artisan migrate:status` | All 20 migrations Ran; R1 is batch 12. |
| `git diff --check`, including separate checks of new files | Passed. Final diff/status reviewed: 4 new source/test/migration files, 13 modified files, no deletion. |
| Backup and tracked-sensitive-file checks | Dump checksum unchanged; backup ignored/untracked; no SQL dump, `.env`, or private upload tracked. |

Database-dependent test runs were sequential. No test was skipped/weakened, no analysis rule relaxed, and no external HTTP/provider request sent. R0 and R1 are COMPLETE; R2–R6 are PENDING. No commit, push, merge, or next-step implementation was performed. Proposed commit: `feat: add revision v1 service channel foundation`.

Limitations: external response retrieval/synchronization and destination availability checks are outside R1. Privileged query-builder/database writes can bypass model validation, although public URL resolution fails closed. Interactive browser/device QA has not been performed; rendered operational/public views are feature-tested. R2–R6 remain PENDING and require separate instructions.

## R2 — Public Content

Reuse `PublicSiteSetting` with key `institution`, `PublicContentRegistry`, `SavePublicContentRequest`, `SavePublicContentAction`, `PublicSiteQuery`, `PublicWebsiteController`, `PublicAssetController`, and existing public layouts. Add greeting name, position, plain-text content, photo/alt and visibility fields; add structure image/alt fields. The hero already has `hero_image`, `hero_alt`, and `short_description`; keep them and render the requested heading “Selamat Datang di LPKA UMTAS.” A new hero table or duplicate image field is unnecessary.

Extend every relevant upload whitelist, validation rule, fillable field, public image kind, route allowlist, and publication check. Adding a registry field alone cannot store/serve it: the current save action explicitly loops over existing image fields, and the media controller explicitly resolves known kinds. Keep text escaped, accepted images JPG/JPEG/PNG/WebP, current 4 MB ceiling, meaningful alt text, randomized names, and storage failure cleanup. New image URLs resolve the eligible owning record, never a supplied filesystem path.

Create the ORMAWA master with name, abbreviation, stable unique slug, category, optional logo/alt, description, optional Instagram URL, active state, order, and timestamps. Categories are `UKM` and `LEMBAGA_MAHASISWA`; use labelled filters and one active-only public detail route. Validate an approved Instagram HTTPS destination, not arbitrary script/credential URLs. Deactivation preserves associations. No membership/leadership pivot or new application roles are required by this request; selecting an ORMAWA is not proof of membership or permission to view its private documents.

The structure page displays the single uploaded official image with explanatory accessible text. Do not include `public.organization-tree`, fetch members for that public view, delete `organization_members`, clear parent IDs, repurpose member photos, or seed over official data. Retain the old management records for historical/reference use. Missing images/greeting/ORMAWA records produce honest empty states, not invented institutional people or organizations.

Restructure the homepage to the requested sequence. Reuse news/portal/footer data; remove the large service catalogue and redundant homepage division/download blocks while retaining their dedicated pages/navigation. Add an Agenda availability state until R4 supplies the actual bounded public query. Do not create a fake Agenda model/query before R4 or present news categories as scheduled events. Add ORMAWA navigation when its real routes exist.

Acceptance: homepage order, active/category filters, escaped content, administrator-only edits, unauthorized direct IDs, logo/image publication rules and replacement failure cleanup, hidden greeting, one structure image with all old member rows unchanged, existing hero/contact/news/portal/downloads preserved.

### R2 delivery and verification — 8 October 2026

**Baseline and scope.** R2 began on `revision/v1` with a clean working tree at `fe3f6df` (`feat: add revision v1 service channel foundation`). R0 and R1 were COMPLETE and R2 was PENDING. Existing Phase 1–10 modules and R1 INTERNAL / EXTERNAL_LINK configuration, intake restrictions and historical behavior are preserved. R2 adds no dependency, role, permission or production seeder. No R3–R6 feature or final UI/UX redesign is implemented. No commit, push or merge was performed.

**Homepage and settings.** The existing `institution` row in `public_site_settings` now holds nine additive columns: nullable `hero_title`, `greeting_name`, `greeting_position`, `greeting_content`, `greeting_photo`, `greeting_photo_alt`, `structure_image`, `structure_image_alt`, and `greeting_is_active` defaulting to false. Existing `short_description`, `hero_image`, `hero_alt` and institution/contact fields are retained. The existing CMS settings form manages all these fields; there is no second hero/greeting/structure configuration system. The requested headline is the empty-safe fallback and can be changed by an authorized administrator.

The homepage sequence is hero, configured enabled Sambutan, six ordered active ORMAWA, a hidden Blade-comment insertion point for future R4 Agenda, three latest published news items, six published portal links and the existing footer. Sambutan needs a nonempty name, position and plain-text content to publish; its photo is optional, and any supplied photo requires alt text. Model validation also enforces publication requirements for action calls and partial updates. Missing/disabled/incomplete content hides the greeting and denies its media endpoint. Existing service/tracking CTAs, dedicated division/service/download routes, news and portal behavior remain available. Large service, division and download blocks and their redundant homepage queries are removed.

**ORMAWA.** One new `ormawas` table stores `id`, name, nullable abbreviation, unique stable slug, category, nullable logo/alt, nullable description, nullable Instagram URL, inactive-by-default state, display order and timestamps. Category/active/order and active/order indexes support browsing. `OrmawaCategory` defines `UKM` and `LEMBAGA_MAHASISWA` with Indonesian labels. No fake institutional organization is seeded; `OrmawaFactory` is used by tests.

The existing CMS registry adds the `ormawas` section at `/dashboard/konten/ormawas`, using the normal create/edit/activate/deactivate/upload/replace/remove operations and 20-row administration pagination. Ordinary model deletion and the CMS delete endpoint are denied so future associations can retain their reference. New slugs are generated from the name with deterministic numeric collision suffixes; ordinary name edits preserve the slug. An administrator can explicitly change the slug, subject to validation and database uniqueness.

Public routes are `GET /ormawa` (`public.ormawas`) and `GET /ormawa/{slug}` (`public.ormawa`). The directory paginates 12 active records, filters `kategori` against the enum and orders by display order, name and ID. Both enum categories appear in the existing desktop/mobile ORMAWA dropdown. Inactive or unknown details return 404. Details display optional logo, name, abbreviation, category, escaped description and an optional safe Instagram link. Invalid category values/arrays return 404. No Agenda navigation or dead route is exposed.

`SafeInstagramUrl` reuses R1's `SafeExternalServiceUrl`, then restricts the host to `instagram.com` or `www.instagram.com` and the port to the default or 443. HTTPS, no credentials and no control/backslash characters are required. The model validates URLs and the view rechecks them before rendering a link with `target="_blank" rel="noopener noreferrer"`; a privileged unsafe database write therefore cannot produce a script link.

**Structure.** The existing `/profil/struktur-organisasi` page displays one official settings image with alt text/caption, or an honest missing-image message. It does not query members or include `public.organization-tree`. The old partial, `organization_members` rows, parent/division relationships, photos and management screens are retained. The CMS labels those records as reference data. The existing organization-photo route is preserved; it is not used by the new structure page. The new structure media endpoint also checks that the profile page is currently published.

**Authorization, audit and media.** Existing routes require authenticated verified Super Admin access. `UserPolicy::managePublicContent`, the Form Request and mutation Action recheck active-account and existing `manage-settings` capability; direct grants do not make another role a manager. No blanket administrative bypass or new resource permission was introduced. ORMAWA writes use existing `PUBLIC_CONTENT_SAVED` auditing; `ormawas` is added to the safe section allowlist without logging content, names, URLs, files or paths.

All images use the existing unserved `public_media` disk, `storage/app/public-media`, and randomized `media/{40-hex-characters}.{extension}` paths. JPG/JPEG/PNG/WebP are allowed up to 4 MB, with detected MIME, original extension, positive size and readable positive image dimensions checked. SVG, executable/disguised content and raw request/action paths are rejected. Views expose only owner-resolved controller URLs. Image responses retain `nosniff` and revalidate publication on each request. Concurrent updates lock the current record inside the existing transaction; audit/database failures roll back metadata and remove newly written files. Replacement/removal never deletes prior bytes, following the R0 preservation rule. Removal detaches the current image and makes its owner URL unavailable. Upload-plus-remove requests are rejected. Registry-driven upload handling and removal controls also work for existing CMS image fields; documents remain under their existing handling.

**Recovery and migrations.** A comparison with the older R1 restore found current development changes in cache, notifications, submissions, comments, histories and sessions, so that old copy was not used as the R2 recovery baseline. A fresh one-time manual snapshot was taken before R2 DDL with the installed MySQL client, using a temporary credential file restricted to the current Windows identity and removed afterward. No `.env` was modified or credentials printed. The snapshot is outside the repository and served roots at `C:/Users/lenovo/.codex/backups/lpka-umtas-r2-20261008_022245`; its 93,332-byte dump and manifest are retained. It restored into the separately named `lpka_umtas_r2_backup_20261008_022245`. All 48 tables/231 rows matched exactly before migration. Five configured authoritative storage roots were checked; all contained zero files excluding `.gitignore`.

Both new migrations were rehearsed on that populated restore and then run against development `lpka_umtas`, without reset, truncation or rollback. Before/after checks confirmed every original column across 47 data tables/211 rows unchanged; only the migration ledger advanced from 20 to 22 rows and the new schema appeared. Greeting defaults false, other new settings null and the ORMAWA table empty. Both databases record R2 in batch 13. The settings migration checks each added column so a partial run can resume; the ORMAWA migration is repeat-safe after table creation. Populated SQLite legacy-schema tests also apply both migrations twice and verify preserved settings and parent references. Prefer forward corrections after real content exists; their `down` methods are not a data-preserving deployment recovery procedure. No R6 backup command, scheduler or off-site integration was added.

**Files created — 10.**

- `app/Enums/OrmawaCategory.php`.
- `app/Models/Ormawa.php`.
- `app/Rules/SafeInstagramUrl.php`.
- `database/factories/OrmawaFactory.php`.
- `database/migrations/2026_10_08_000002_add_homepage_content_fields_to_public_site_settings.php`.
- `database/migrations/2026_10_08_000003_create_ormawas_table.php`.
- `resources/views/public/ormawa-list.blade.php`, `ormawas.blade.php`, `ormawa.blade.php`.
- `tests/Feature/RevisionV1/PublicContentTest.php`.

**Files modified — 18.**

- `app/Actions/PublicWebsite/SavePublicContentAction.php`: registry upload/removal handling, action path validation, row locking and existing transactional cleanup.
- `app/Http/Controllers/PublicWebsite/PublicAssetController.php`: new owner-resolved publication-checked images.
- `app/Http/Controllers/PublicWebsite/PublicContentController.php`: enum category choices.
- `app/Http/Controllers/PublicWebsite/PublicWebsiteController.php`: active ORMAWA routes and no public hierarchy query.
- `app/Http/Requests/PublicWebsite/SavePublicContentRequest.php`: ORMAWA/settings rules, slug handling and image/removal validation.
- `app/Models/PublicSiteSetting.php`: new attributes, publication validation and greeting predicate.
- `app/Providers/AppServiceProvider.php`: existing public view composer registration for ORMAWA views.
- `app/Services/Audit/AuditRecorder.php`: safe ORMAWA section allowlist.
- `app/Services/PublicWebsite/PublicContentRegistry.php`: existing CMS sections, choices, fields and derived upload list.
- `app/Services/PublicWebsite/PublicSiteQuery.php`: bounded homepage selection.
- `app/Services/PublicWebsite/PublicUploadValidator.php`: positive size and readable image dimensions.
- `resources/views/public-content/form.blade.php`: enum selections and image removal controls.
- `resources/views/public/home.blade.php`, `navigation.blade.php`, `page.blade.php`: functional homepage, ORMAWA dropdown and single structure image.
- `routes/public-website.php`: two new public routes and three image kinds.
- `tests/Feature/PublicWebsite/PublicWebsiteTest.php`: replace the explicitly superseded homepage-catalogue/tree assertions with service-directory checks, homepage CTA/catalogue omission and exact hierarchy preservation. No test was disabled or skipped.
- `docs/REVISION_V1.md`: actual R2 delivery, verification and status.

**Tests.** The new R2 file adds 39 cases covering populated portable migrations/retry, authorized master create/edit/deactivation, enum/slug/URL validation, direct action and unauthorized/revoked/inactive/unverified access, active category filtering/detail/order/pagination, escaped output, accepted image formats, invalid MIME/extension/size/alt, randomized storage, publication/path checks, replacement/removal conflict, failed-audit rollback/new-file cleanup, original bytes/metadata/member preservation, greeting configuration/visibility/optional photo, structure publication/removal, bounded homepage news/portal/ORMAWA selection, retained service/tracking CTAs and absent future Agenda.

| Final check | Result |
| --- | --- |
| Focused SQLite R2 + public website + R1 tests | Passed: 113 tests, 799 assertions; 16.610 seconds. |
| `php artisan test` on unchanged SQLite `:memory:` | Passed: 524 tests, 3,070 assertions, zero failures; 58.899 seconds. All Phase 1–10 and R1 regressions included. |
| Supplemental R2 MySQL tests | Passed: 39 cases, 290 assertions, zero failures; 19.188 seconds. Only `lpka_umtas_testing` used; database test runs were sequential. |
| `php vendor/bin/pint --test` | Passed. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | Passed: zero errors. No analysis rule relaxed. |
| `npm.cmd run build` | Passed: 22 modules transformed; 3.76 seconds. Existing optional Fontaine/plugin timing notices are non-blocking. No dependency added. |
| `php artisan route:list` | Succeeded: 160 total routes, 104 excluding vendor. CMS auth/verified/Super Admin middleware retained. |
| `php artisan migrate:status` | All 22 migrations Ran; both R2 migrations in batch 13. |
| Live Herd HTTP checks | HTTP 200 for home, all/UKM/Lembaga ORMAWA, structure, services and status tracker. No production fixture was created. |
| `git diff --check`, including new files | Passed; scoped status/inventory reviewed, no deleted file or tracked secret/dump/upload. |
| Browser/device usability review | Attempted through the computer-use skill; `iab` unavailable and enabled browser/app inventories empty. Interactive visual/device/keyboard QA could not run. Rendered views are feature-tested; HTTP checks are not a substitute for that review. |

**Assumptions and limitations.** Institution staff must supply/approve real greeting, hero, structure and ORMAWA data through the CMS; no person/organization was fabricated. Text is escaped plain text, not rich HTML. Media replacement retains old objects; no orphan reconciliation, retention purge, malware scan or crash-atomic filesystem transaction is implemented. A successful rename retains its slug unless an administrator explicitly changes it; explicit changes have no redirect history. The default database collation controls name tie ordering, with IDs breaking remaining ties; results are deterministic per database and requests. Two simultaneous new names can encounter slug uniqueness validation and need a retry; existing rows are never overwritten. Image-only structure has alt text/caption but no separately authored accessible personnel directory; complete official descriptive text can be maintained in the existing page content. Interactive browser/device review remains an operator follow-up because no UI surface was available. No Agenda, LPJ, SK output/archive, correspondence, R6 backup tooling, new AI source indexing or final design work was started.

R0, R1 and R2 are COMPLETE for their implemented scope; R3–R6 remain PENDING. Review the R2 diff, perform browser/device review when available and supply institution-approved content before public rollout. Proposed commit: `feat: add revision v1 public content and ormawa`. Stop after R2.

## R3 — Submission & Archive

### LPJ

Use `Submission`, `ServiceType`, `ServiceRequirement`, and `ServiceWorkflowStep`; reuse the existing create/send, private upload, decision, revision, notification, policy, and history machinery. The human-facing activity name maps to `submissions.title`; add `activity_date`, nullable `ormawa_id`, and a submitter type/label snapshot where required. The submitting account remains the owner responsible for the record, even when acting for a committee/ORMAWA. Initial LPJ access uses authenticated mahasiswa; guest LPJ intake is not assumed without an approved identity/eligibility rule.

The LPJ profile enforces exactly one required requirement, with a PDF-only extension/MIME/signature check and a bounded size. The applicant form has ONE PDF input. Do not add financial-report, documentation, or appendix file fields; those contents belong inside that PDF. Validate this invariant in service configuration, requests, and mutation Actions so extra requirement IDs or optional document uploads cannot bypass it. Multiple retained revisions are versions of the same PDF category, not additional requested documents. Activity date and submitter label/type are required when a new LPJ is sent; ORMAWA is optional. Preserve the normal ability to save an incomplete draft.

Existing users/service requirements/workflows remain database-driven. No `lpj_submissions`, LPJ-only status enum, ORMAWA-only eligibility requirement, or hard-coded approval sequence is needed.

### SK Kepengurusan ORMAWA

Use the ORMAWA_SK form profile and require a currently eligible ORMAWA for new intake. Reuse configured request letter, management roster, meeting/minutes, and supporting-document requirements; actual mandatory requirements and reviewer sequence must be approved/configured rather than assumed universally. Association is relational data, not a role/membership grant. Deactivated ORMAWA and historical service definitions remain readable through authorized historical records.

The final official SK is an administrative output, distinct from applicant requirement files. `SubmissionFile` requires a service requirement and its upload action only accepts applicant drafts/revisions; using it for staff-issued SK would distort requirements and uploader permissions. Plan `submission_output_files` with a restrictive submission FK, output category, official document number/date, uploader, original/randomized names, private path, MIME/size, retained version, and current flag. A Super Admin may attach the institution-approved PDF to an ordinary authorized completed submission; this does not grant signing authority, fabricate an SK, or change an approval decision. Release to the applicant, if enabled, is through an explicit own-submission output policy, never public ORMAWA downloads.

### Administrative archive

Create reference/index entries only after a relevant record has been sent or an official output exists. Pin a specific authoritative `submission_file_id` or `submission_output_file_id`, with exactly one target. Archive classification is allowlisted (`LPJ`, `SK_KEPENGURUSAN`, `PROPOSAL`, `SURAT_MASUK`, `LAINNYA`); ORMAWA, activity, submitter, current status, and source ownership come from related records. Do not create a new editable type master unless an institution requirement for one is established.

Replacement adds an entry/version reference and retains earlier references; do not silently redirect a historical archive entry to a later file. The same byte object is downloaded through its owning file policy. A new SK upload creates new authoritative bytes; indexing an existing file does not copy them. Metadata/index deactivation does not delete historical files.

Keep this archive separately labelled from `ReportArchive`, which stores uploaded institutional reports and period/type metadata. Do not rewrite Phase 8 tables, convert submission PDFs into report-file uploads, expose the index through Unduhan, or bulk-import records based on title guesses. ORMAWA public pages may display an internal archive navigation action only to authorized internal viewers; public/student pages must not disclose archive rows, filenames, submitters, document numbers, or private links.

Acceptance: individual/committee LPJ without ORMAWA; required ORMAWA for SK; single PDF invariant; configurable workflow and revisions; source/version retention; authorized staff output upload; archive scope intersecting source confidentiality; filters/pagination; no physical duplication; no public/student archive disclosure.

### R3 delivery — profiles, issued SK and administrative references (8 October 2026)

**Baseline and resumption.** Work remains on `revision/v1`, based on committed R2 `03a3bad` (`feat: add revision v1 public content and ormawa`). The original working tree was clean. The interrupted R3 work had already introduced profile/activity enums, three additive migrations, profile/metadata validation, separate output/index models, policies, actions, requests, controllers and routes. Resumption preserved those changes, completed the operational forms/pages/navigation, corrected SQLite date normalization, added pagination and bounded relationship loading, completed regression/security coverage, and performed protected migration verification. Phase 1–10 and R0–R2 remain intact. No dependency, role, permission or production seeder is added; no fabricated production submission, organization, SK or archive row is created.

**Profiles and schema.** `ServiceFormProfile` implements only STANDARD, LPJ and ORMAWA_SK. STANDARD preserves the generic form. LPJ/SK require INTERNAL and an authenticated mahasiswa; EXTERNAL_LINK and guest configuration are rejected for these profiles. An existing service's profile freezes once any submission, including a draft, exists. Profile and requirement configuration actions serialize on the service row alongside intake. `CreateSubmissionAction` derives immutable profile/channel snapshots from the locked service, ignoring client-owned configuration. Legacy rows receive STANDARD/INTERNAL defaults, and activity/organization/submitter fields remain null; nothing is inferred from old names or titles. Draft metadata can be repaired through an owned, authorized Form Request/action; special metadata becomes immutable after first sending.

| New migration | Additive schema |
| --- | --- |
| `2026_10_08_000004_add_submission_profiles_and_activity_metadata.php` | `service_types.form_profile`; `submissions.form_profile`, `submission_method`, nullable `activity_date`, `ormawa_id` (restrictive FK), `submitter_type`, `submitter_label`; activity-date index and unique submission-file owner/ID pair for composite references. |
| `2026_10_08_000005_create_submission_output_files_table.php` | Separate private output versions: submission/uploader, output code, official number/date, original/randomized names, path, detected MIME/size, version/current, explicit applicant-release flag and timestamps. Unique path, owner/version and owner/ID; nullable CASE-derived unique current owner enforces at most one current version on SQLite/MySQL. |
| `2026_10_08_000006_create_administrative_document_entries_table.php` | Immutable owner and exact input/output version reference, allowlisted LPJ/SK kind, document date, active flag, creator and timestamps. Each version can be indexed once. Composite restrictive FKs enforce source ownership; a SQL-standard XOR CHECK requires exactly one source. Kind/date and active/date indexes support discovery. |

New output/index tables are empty after deployment; existing submissions/files/history/audits/reports/CMS/ORMAWA/identity keys are not rewritten. Nullable uploader/creator references retain records if an account is removed. Ordinary output update/delete and archive identity/delete mutations are rejected; active index state and current/release transitions use narrowly scoped authorized actions. Privileged query-builder/database access can bypass model guards.

**LPJ.** Activity name uses `submissions.title`; activity date and submitter type/label are required before sending. Individual mahasiswa labels come from their account, while ORMAWA/committee/other student-activity contexts supply a label. The submitting account remains the owner; these labels do not grant organization membership or access. ORMAWA is optional for every LPJ context. New selections must be active; authorized historical display resolves a subsequently inactive organization. Sending validates the normalized `Y-m-d` date on both databases.

LPJ has exactly ONE mandatory PDF category and ONE applicant upload field. Financial details, photos and appendices belong inside that PDF. A newly configured LPJ can temporarily have zero requirements while being set up, but intake is denied until one valid requirement exists. Configuration, Form Requests and upload actions enforce PDF-only extension, detected MIME/signature and the configured positive size bound, capped at 20 MB. Foreign/extra requirement IDs, optional or split categories and invalid content are rejected. Existing private storage, randomized paths and retained revisions remain authoritative. Incomplete drafts are permitted; sending requires metadata and the PDF. Completed LPJ indexes its current PDF version with the activity date, and repeat synchronization preserves the same reference and deactivation state.

**SK Kepengurusan.** Initial sending requires an active ORMAWA; incomplete drafts can be saved before selection. Administrative applicant requirements and reviewer roles/orders stay database-configured. Both LPJ and SK reuse the existing submission lifecycle, verification/decision/revision actions, approvals, comments, histories and completion notifications. No status, hard-coded service name/ID or universal reviewer sequence is introduced. Later ORMAWA deactivation does not prevent authorized review, file revision or historical reads.

Only an active Super Admin with `verify-submission` and source read access can attach an institution-approved PDF to a COMPLETED ORMAWA_SK submission; student/head mixed roles cannot inherit this management access. This does not create or sign an SK. Staff supplies the official number/date. Outputs use the existing private `submissions` disk under `outputs/{submission-id}/{40-random-hex}.pdf`, separate from applicant requirement paths. Filename metadata is normalized; downloads validate the generated namespace and owner prefix, authorize the source on every request, and stream an attachment with private/no-store, noindex/no-referrer and nosniff headers.

Replacement locks the submission, retains previous bytes, increments the version and creates a new current row. The normal form defaults release to false; a checkbox or authorized current-version release action explicitly makes that version available to its own applicant. Students can download only their own current released output. Replacement immediately removes applicant access to the previous version; internal authorized readers retain version history. Output history uses 20-row pagination; student queries fetch only current released rows, so unreleased version counts/numbers/names are not exposed. Storage/database/audit failures roll back current markers, rows and histories and remove newly written bytes.

**Administrative archive.** `/dashboard/arsip-administrasi` is a separate, private discovery index for completed LPJ and issued SK, linked from the authorized internal sidebar. It does not replace Phase 8 uploaded `ReportArchive` records or operational statistics. Completion/output upload synchronizes exact source-version references idempotently within the existing transaction. No file path or PDF byte is copied into an archive store. Replacements retain earlier indexed output references; download redirects to the source's independently authorized attachment route. Deactivating an index hides it from the default active list and retains historical bytes/references; otherwise authorized direct historical reads remain available.

Filters cover document kind, document year/date, ORMAWA, activity/title, submitter, completed status and active state. Search treats `%`, `_` and `!` literally using an explicit portable LIKE escape. Entries paginate at 20 rows with relationship eager loading and source-parent reuse; a 21-version rendered archive case verifies a bounded query count. ORMAWA choices derive only from visible source records, including historical inactive associations.

| Actor | Internal index / indexed file | Output upload/release / index state |
| --- | --- | --- |
| Guest | Login required. | Denied. |
| Mahasiswa, including mixed roles/direct archive grants | Denied. Separately retains own input access and current released output access. | Denied. |
| Kepala Bagian | `view-own-report-archive` intersected with `view-submission` and historical own division/source file policy. | Read-only. |
| Kepala LPKA | `view-all-report-archive` intersected with ordinary nonconfidential submission/source access. | Read-only. |
| Super Admin | `view-all-report-archive` intersected with ordinary nonconfidential submission/source access. | Output management additionally needs `verify-submission`; index activation needs `manage-settings`. |

Inactive users/divisions and revoked capabilities fail server-side authorization. A mixed kepala_bagian role retains the division boundary. Both confidentiality snapshot and current service confidentiality constrain institution-wide reads; the responsible head retains authorized own-division confidential reads. Filters, IDs, version URLs and pagination cannot widen scope. Selecting ORMAWA never grants permission. Public pages/navigation/Unduhan never expose this index, private filenames, official numbers or submitters. No new R3 model enters Phase 10 AI indexing/extraction, and human workflow decisions remain authoritative.

**Audit and history.** Existing service-configuration auditing covers profile changes. Five registered safe events cover output upload/replacement/release and index creation/active state: `SUBMISSION_OUTPUT_UPLOADED`, `SUBMISSION_OUTPUT_REPLACED`, `SUBMISSION_OUTPUT_RELEASE_CHANGED`, `ADMINISTRATIVE_DOCUMENT_INDEXED`, `ADMINISTRATIVE_DOCUMENT_STATE_CHANGED`. Metadata contains only the existing integer version/boolean state allowlist. File contents, filenames, paths, official numbers and applicant payloads are omitted. Output changes also append generic completed-state submission histories; draft metadata changes append `DRAFT_METADATA_UPDATED`. No second log framework, automatic decision or new notification campaign is added.

**Migration safety.** An initial fresh restore matched 49 tables/259 rows and one authoritative file, but subsequent development activity changed ORMAWA, audit and session rows. Pre-DDL comparison stopped safely. A second snapshot attempt also observed concurrent activity and did not apply development DDL. A brief reversible maintenance window then produced the consistent final recovery baseline at `C:/Users/lenovo/.codex/backups/20261008_073005`: a 97,601-byte dump, checksum/column/row/file manifest and copied authoritative file, outside Git and served roots. Temporary MySQL credentials and backup directories were restricted to the current Windows identity; the credential file was removed. No `.env` secret was changed or printed.

The final dump restored to the separately named `lpka_umtas_r3_backup_20261008_073005`, with all 49 tables/254 rows exactly matching development before DDL. Five configured authoritative file roots were checked, including every retained version; their one file matched its copied size/hash. All three migrations were rehearsed on that populated restore, including repeated forward application at migration boundaries, then applied to development. Before/after hashes of every original column across 48 data tables/232 rows and original byte hashes matched exactly. Only the ledger advanced from 22 to 25 applied migrations and new schema appeared; R3 is development batch 14. No reset, truncation, rollback, old migration edit or destructive restore occurred. The temporary operator helper is outside the repository and does not implement R6 backup tooling. The application was returned to live state in `finally`; recovery copies are retained.

**File inventory.** R3 adds 28 files and modifies 21 existing files, including this document; none is deleted.

Added:

- `app/Enums/ServiceFormProfile.php`, `ActivitySubmitterType.php`, `AdministrativeDocumentKind.php`.
- `app/Models/SubmissionOutputFile.php`, `AdministrativeDocumentEntry.php`.
- `app/Policies/SubmissionOutputFilePolicy.php`, `AdministrativeDocumentEntryPolicy.php`.
- `app/Actions/Submissions/SaveDraftSubmissionMetadataAction.php`, `UploadSubmissionOutputAction.php`, `ReleaseSubmissionOutputAction.php`, `SyncAdministrativeDocumentsAction.php`, `SetAdministrativeEntryActiveAction.php`.
- `app/Services/Submissions/SubmissionProfileRules.php`, `app/Services/AdministrativeArchive/AdministrativeArchiveQuery.php`.
- `app/Http/Requests/Submissions/SaveDraftSubmissionMetadataRequest.php`, `UploadSubmissionOutputRequest.php`, `ReleaseSubmissionOutputRequest.php`.
- `app/Http/Requests/AdministrativeArchive/ArchiveIndexRequest.php`, `SaveArchiveEntryRequest.php`.
- `app/Http/Controllers/Submissions/SubmissionOutputController.php`, `app/Http/Controllers/AdministrativeArchive/AdministrativeArchiveController.php`.
- The three migrations listed above.
- `resources/views/submissions/profile-fields.blade.php`, `outputs.blade.php`, `resources/views/administrative-archive/index.blade.php`.
- `tests/Feature/RevisionV1/SubmissionProfilesTest.php`.

Modified:

- `app/Actions/Submissions/CreateSubmissionAction.php`, `SubmitSubmissionAction.php`, `CompleteSubmissionAction.php`.
- `app/Http/Controllers/ServiceMaster/ServiceTypeController.php`, `ServiceRequirementController.php`, `app/Http/Controllers/Submissions/SubmissionController.php`.
- `app/Http/Requests/ServiceMaster/ServiceTypeRequest.php`, `app/Http/Requests/Submissions/StoreSubmissionRequest.php`.
- `app/Models/ServiceType.php`, `ServiceRequirement.php`, `Submission.php`.
- `app/Services/Submissions/RequirementUploadValidator.php`, `app/Services/Audit/AuditRecorder.php`.
- `resources/views/service-master/service-form.blade.php`, `resources/views/submissions/form.blade.php`, `show.blade.php`, `timeline.blade.php`, `resources/views/layouts/app/sidebar.blade.php`.
- `routes/submissions.php`, `tests/Feature/RevisionV1/ServiceChannelsTest.php`, `docs/REVISION_V1.md`.

The earlier R1 assertion that LPJ configuration was unavailable now rejects the still-unimplemented CORRESPONDENCE profile. Its forged LPJ intake assertion remains intact, and R3 separately tests authorized LPJ/SK configuration. No test was skipped or weakened, and analysis/test database configuration remains unchanged.

**Final verification.** All results below are from the final implementation on Herd PHP 8.4.26. SQLite `:memory:` remains the full-suite default; the supplemental MySQL override was process-local and targeted only the existing separate `lpka_umtas_testing` database. Database-dependent runs were sequential because fake storage roots are shared. No external provider request was sent.

| Check | Final result |
| --- | --- |
| Focused R3 `SubmissionProfilesTest.php` | Passed: 56 cases, 341 assertions, zero failed; 13.944 seconds. |
| Supplemental MySQL `tests/Feature/RevisionV1` | Passed: all 133 R1–R3 cases, 875 assertions, zero failed; 55.982 seconds. |
| `php artisan test` | Passed: all 580 Phase 1–10 / R1–R3 tests, 3,411 assertions, zero failed; 98.831 seconds. |
| `php vendor/bin/pint --test` | Passed. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | Passed at unchanged level 7; zero errors. |
| `npm.cmd run build` | Passed: 22 modules transformed. Existing optional Fontaine notice is non-blocking; no package was installed. |
| `php artisan migrate:status` | All 25 migrations Ran; the three new R3 migrations are development batch 14. |
| Route review | Seven new authenticated/verified/private routes: draft metadata, output upload/download/release, archive list/download/state. Submission writes retain existing throttling and policies/actions reauthorize server-side. No public archive route. |
| `git diff --check` / new-file checks | Passed, including `git diff --no-index --check -- NUL <new-file>` for every new file and final documentation. |
| Git/security review | `revision/v1`; 28 new and 21 modified files, none deleted. No secret/dump/upload tracked; dependency, test configuration, seeder, AI and later-step files unchanged. No commit, push or merge. |
| Historical preservation / recovery | Fresh restored 49-table/254-row baseline; all original columns in 48 data tables/232 rows and one 1,781,708-byte authoritative file preserved; dump checksum verified. App live, temporary credential file removed. |

The 56 new R3 cases cover legacy populated-schema preservation/repeat application, profile defaults/freeze/configuration restrictions, title/date/organization/submitter validation, one-PDF MIME/signature/size/ownership, LPJ/SK configurable workflow/revisions and inactive organization history, separate outputs/release/version retention, audit failure cleanup, current/source DB constraints, index idempotency/deactivation/filtering/query bounds/pagination, confidential/division/mixed-role/inactive/revoked access, and public non-disclosure. The oversized PDF fixture has actual 21 MB sparse bytes without allocating a whole large string; the unchanged full-suite PHP memory setting passes. Final runs supersede intermediate failures and verification-in-progress notes.

**Assumptions and limitations.** Institution staff must configure actual LPJ/SK service requirements/workflows and supply institution-approved SK PDFs; no production data is guessed or seeded. Output issue/release is limited to ordinary completed SK submissions under existing source policies, and current-version release is explicit. No signing authority, document generator, public SK publication, historical LPJ/SK backfill, archive export or additional document kind is introduced. PDF signature/MIME/size checks are not a malware scan or full PDF parser. Process termination can leave orphan bytes; no retention/purge/orphan reconciliation utility is implemented. MySQL DDL is not transaction-atomic; forward reconciliation is needed for a process failure within a multi-statement migration, and populated revision schema must not be dropped as recovery. Interactive browser/device QA could not run because the computer-use inventory exposed no apps or browsers; rendered forms and security behavior are feature-tested. R4–R6 and Final UI/UX Polish remain unstarted. Proposed commit: `feat: add revision v1 lpj sk and administrative archive`. No commit/push/merge is performed. Stop after R3.

## R4 — Agenda

The paragraphs below retain the R0 proposal and its pre-R4 assessment. The R4 delivery record that follows describes the completed implementation.

The repository has published `Post`/`PostCategory` content and questionnaire date windows, but no event/calendar model, dated event schema, Agenda routes, or calendar dependency. A post publication timestamp does not represent a scheduled event, and categories do not supply private visibility, end times, or attachment authorization. Create a dedicated `agendas` entity.

Fields: title, category, plain-text description, required start datetime, optional end datetime and location, visibility, active state, optional owning division, creator/updater, timestamps. Categories: `RAPAT`, `UNDANGAN`, `KEGIATAN`, `SEMINAR`, `PELATIHAN`, `DEADLINE`, `MONITORING`, `LAINNYA`. Visibility: `PUBLIC`, `INTERNAL`. Default new records to inactive INTERNAL. A null division denotes institution-level internal content, not permission for every division head.

Use separate explicit public and authorized internal query scopes. Public records must be active and PUBLIC; students initially receive the public view only. Internal division heads see their own active division records, not institution-level or other-division internal events. Super Admin manages events; Kepala LPKA reads institution/authorized internal scope. Broader internal student audiences or division-head editing require a separate approved rule.

Implement a bounded monthly grid using existing Blade/Tailwind and optionally existing Livewire for month navigation, plus paginated list/detail. Query events overlapping the requested month, validate month/year bounds, order upcoming items, and handle cross-month/date boundaries. Do not install a calendar package merely for a month grid. Store times in UTC and display/input Asia/Jakarta without rewriting old dates. No recurrence, invitation attendee system, or notification campaign is required.

Optional attachments use an isolated private disk and a version table. PUBLIC Agenda attachments require explicit approval as public material through `attachment_is_public` (default false); anonymous downloads resolve only the approved current version. Replacing an attachment resets approval until the new current version is deliberately approved. Publication of an event must not automatically publish a linked letter/document. Turning an event inactive/internal immediately denies anonymous access. Initially allow only bounded validated PDF attachments; additional formats require a defined purpose. R4 completes the homepage Agenda query and Agenda navigation.

Acceptance: visibility and division isolation on lists/calendar/detail/files; URL/filter tampering; inactive/institution-level records; month overlap and timezone conversion; end-before-start rejection; file versions/rollback; public homepage non-disclosure of internal details; accessible list fallback.

### R4 delivery — 8 October 2026

R4 adds the dedicated Agenda module specified above, starting from the clean committed R3 baseline on `revision/v1`: `0a1cac6` (`feat: add revision v1 lpj sk and administrative archive`). Phase 1–10 and R0–R3 remain intact. The R4 enum/model/policy/validator/migration files written earlier in this work were preserved and finished with Actions, requests, queries, controllers, views, navigation, and tests. No old migration, dependency, `.env` secret, test database configuration, seeder, role, or permission is changed. R5/R6 and Final UI/UX Polish are outside this delivery.

**Schema.** Two new forward migrations, using portable Laravel schema APIs and the selected connection explicitly:

- `database/migrations/2026_10_08_000007_create_agendas_table.php`.
- `database/migrations/2026_10_08_000008_create_agenda_file_versions_table.php`.

| Table | Fields and constraints |
| --- | --- |
| `agendas` | Title, centralized category, optional plain-text description/location, required `start_at`, optional `end_at`, PUBLIC/INTERNAL visibility, active state, explicit attachment-publication flag, optional division, creator/updater, timestamps, soft deletion. Defaults: INTERNAL, inactive, attachment private. Division deletion is restrictive; removed actors become null. Visibility/active/start, division/start, category/start and end indexes support the calendars. |
| `agenda_file_versions` | Agenda, optional uploader, original/randomized filenames, unique private path, detected PDF MIME, size, version, current flag and timestamps. Unique agenda/version and generated nullable `current_agenda_id` enforce one current upper bound on MySQL and SQLite. Referenced agenda deletion is restricted. Removed uploader becomes null. Ordinary model changes/deletions of versions throw. |

`Agenda` relates to division, creator, updater, all versions and current version; `AgendaFileVersion` relates to agenda/uploader. No columns or rows are added to the historical domains. No agenda is fabricated or seeded in development. `AgendaFactory` supplies test fixtures only. `start_at`/`end_at` refine the R0 scheduling names without changing their meaning; category and visibility use string-backed enums, rather than database-specific enum types.

**Management and boundaries.** Existing authenticated/verified dashboard routes provide list/calendar, create/edit/detail, activation/deactivation, visibility/category/division configuration, optional first PDF, replacement, explicit publication/withdrawal, and safe deletion. Requests validate metadata and forbid server-owned IDs, timestamps, actors, paths, versions, publication bypass and premature source-submission input. Thin controllers call Actions; Actions authorize again after locking the current agenda. `SaveAgendaAction` validates metadata independently, associates trusted actors, and saves metadata/files/audit within a transaction. File-only replacement preserves metadata and the original creator. `PublishAgendaAttachmentAction` requires the actual current file ID, preventing approval from a stale form after replacement. `DeleteAgendaAction` soft-deletes only inactive agendas with no file history, with transactional audit; active or versioned agendas must be retained/deactivated. There is no hard-delete or restore UI.

| Actor | Public calendar/detail/approved current PDF | Internal calendar/detail/files | Management |
| --- | --- | --- | --- |
| Guest / Mahasiswa | Active PUBLIC agendas only. | Denied. | Denied, including directly granted administrative capabilities. |
| Kepala Bagian | Same published public content. | Active INTERNAL agendas in the account's active `division_id`; institution-level and foreign internal events denied. A foreign/institution-level public event exposes only its deliberately public current attachment, never private filenames or history. | Denied. |
| Kepala LPKA | Same published public content. | All active internal events, including institution-level events, with existing `view-submission`. | Read-only. |
| Super Admin | Same published public content. | Existing `view-submission`; authorized managers also see inactive records and retained files. | Super Admin plus `manage-settings`, active account, and no restrictive student/head role. |

`AgendaPolicy`, `AgendaFileVersionPolicy`, request authorization, query scopes and Actions enforce these rules server-side. `viewAny` additionally requires an existing internal role and an active application account. A mixed mahasiswa role denies internal access; a mixed kepala_bagian role keeps its own-division restriction and cannot manage agendas. Missing/inactive head divisions and revoked capabilities fail closed. Scopes are applied before filters/counts/pagination; division heads cannot request a foreign division filter to widen access. Public requests prohibit private visibility/division/active-state filters. Public resource routes query published rows explicitly; unpublished IDs return 404. Internal routes use private/no-store, no-referrer and noindex response middleware.

**Dates and calendar.** Inputs use separately labelled date/time fields in Asia/Jakarta; Actions convert to UTC, and model setters preserve timezone-aware date instants. The global UTC application configuration and all old timestamps are unchanged. Optional end date/time must be supplied together and cannot precede start. A missing end, or end equal to start, denotes a point event. Durations use `[start,end)`; an event ending exactly at midnight does not appear on the following day. The supported selection/input years are 1900–2100.

`AgendaCalendarQuery` uses an explicit published scope for public requests and a policy-equivalent staff scope internally. It defaults to the current WIB month and offers previous/next/current month, category, year and day selection; the internal view adds authorized division/visibility/state filters. Inclusive starting boundaries and exclusive end boundaries are converted to UTC and compared with bound SQL values. SQL uses a constant predicate and fixed allowlisted day aliases; no client input becomes a raw SQL identifier. One grouped aggregate query computes up to 31 daily counts without fetching every source row or making one query per day. The accessible native monthly table starts Monday, aligns dates, handles leap years and year/month transitions, and links each day to its overlapping events. A 20-row paginated chronological list and separate detail page supply the list fallback and honest empty states. Division relations are eager-loaded; version history is also paginated at 20 rows and reuses the authorized parent relation.

**Attachments.** The isolated `agenda_attachments` private disk is rooted at `storage/app/agenda-private`, with `serve => false` and throwing writes, outside public roots and the local disk's served private-submission root. Files use `agendas/{id}/{40 random hex characters}.pdf`. Original names are normalized to a basename without control characters and retained as metadata. `AgendaAttachmentValidator` reuses `ReportFileValidator` and narrows it to positive-size PDF files up to 20 MB, checking extension, detected byte MIME, signature, upload validity and filename length. Requests additionally validate file type/size. Other formats are deferred.

Replacement locks the agenda, assigns the next version, writes new bytes without overwriting earlier files, changes the former current marker internally, creates a new current version, and resets public approval. A successful Action leaves exactly one current version; generated uniqueness protects the database upper bound. Ordinary failed storage/database/audit operations restore metadata/current markers and remove newly written bytes. Earlier bytes remain intact. Attachment publication is a separate deliberate manager action for an active PUBLIC agenda's current version. Visibility changes, deactivation, withdrawal and replacement revoke anonymous access immediately on the next request. Re-publishing an event does not automatically approve a PDF again.

Public downloads resolve by agenda ID to the current approved file, never a publicly selectable historical version. Every internal version download checks its policy. Both download paths validate the generated namespace/agenda prefix and private file existence, stream an attachment with octet-stream/nosniff/private-no-store headers, and disclose no raw storage path. Generic signed storage endpoints do not serve this separate root. Reassigning a division changes retained private-version authorization to the agenda's current division; it does not copy or delete files.

**Homepage and navigation.** The R2 placeholder is now the bounded chronological query for four active PUBLIC upcoming/ongoing events, after ORMAWA and before latest news. A past-ended/point event, inactive event or internal event is excluded. Empty data displays “Belum ada agenda publik yang akan datang.” and the working “Lihat Semua Agenda” link. Existing hero, greeting, ORMAWA, published-news query, portals and footer remain in order. Desktop/mobile public navigation links to Agenda before Berita; the internal sidebar shows Agenda & Kalender only with `viewAny`. No public archive, private upload link or institution metric is introduced.

Separate Berita observation: the development application-kernel smoke checks returned 200 for `/`, `/agenda` and `/berita`. At that check `Post::published()->count()` was zero, so Berita displayed its existing honest empty state. No pre-existing rendering defect was confirmed by these checks; interactive visual investigation is unavailable. Published-news list/detail behavior is covered by the unchanged regressions and a new R4 preservation case. News controllers/routes/views/publication rules were not changed to accommodate Agenda.

**Routes.** `routes/agendas.php` is included by `routes/web.php`; route review found three public and ten authenticated/verified/private internal routes:

| Method / path | Name / operation |
| --- | --- |
| GET `/agenda` | `public.agendas`: public month/calendar/list/filters. |
| GET `/agenda/{agenda}` | `public.agenda`: active PUBLIC detail. |
| GET `/agenda/{agenda}/lampiran` | `public.agenda-attachment`: approved current PDF only. |
| GET / POST `/dashboard/agenda` | `agendas.index` / `agendas.store`. |
| GET `/dashboard/agenda/create` | `agendas.create`. |
| GET `/dashboard/agenda/{agenda}` | `agendas.show`. |
| GET `/dashboard/agenda/{agenda}/edit` | `agendas.edit`. |
| PUT / DELETE `/dashboard/agenda/{agenda}` | `agendas.update` / `agendas.destroy`. |
| GET `/dashboard/agenda/lampiran/{file}` | `agendas.files.download`: policy-checked retained version. |
| POST `/dashboard/agenda/{agenda}/lampiran` | `agendas.files.store`: first upload/replacement. |
| PUT `/dashboard/agenda/{agenda}/lampiran/publikasi` | `agendas.attachment.publish`: explicit current-version approval/withdrawal. |

**Audit.** Eight registered events extend the existing recorder: `AGENDA_CREATED`, `AGENDA_UPDATED`, `AGENDA_STATE_CHANGED`, `AGENDA_VISIBILITY_CHANGED`, `AGENDA_DELETED`, `AGENDA_FILE_UPLOADED`, `AGENDA_FILE_REPLACED`, `AGENDA_ATTACHMENT_PUBLICATION_CHANGED`. Writes share the mutation transaction. File-only replacement has a file event rather than inventing a metadata event. Metadata uses existing integer version/size/from-to-division IDs and boolean state; visibility adds only the two registered enum values. Publication `is_active` describes the attachment grant, separately from an agenda-state event. Titles, descriptions, locations, original filenames, paths, file bodies and payloads are excluded. Existing logs remain retained; no separate audit framework or notification campaign is added.

**Backup and MySQL rollout.** The fresh protected backup is outside Git/served roots at `C:/Users/lenovo/.codex/backups/r4_20261008_083154`. Its 103,839-byte dump, SHA-256 manifest and copied authoritative bytes were created during a brief reversible maintenance window. Temporary client credentials used current-user ACLs, never command-line passwords or printed secrets; the credential file and one-time external helper were removed. `.env` is unchanged. This operator rehearsal does not add R6 application tooling or schedules.

The dump restored to the separately named `lpka_umtas_r4_backup_20261008_083154`. All 51 tables/257 rows, including 25 ledger rows, matched the live baseline before DDL. Six distinct configured authoritative roots were checked, including the new initially empty agenda root; their one 1,781,708-byte file matched copied size/hash. Both additive migrations were rehearsed and repeated at completed migration boundaries in that populated restore before development DDL. All original columns across 50 data tables/232 rows and all original file bytes remained identical after both rehearsal and development migration. Only two empty new tables and two ledger entries appeared; development now has 27 applied migrations and R4 is batch 15. There was no reset, truncation, rollback, old migration edit or destructive restore. Dump checksum was independently rechecked, temporary credentials were absent, and the application was returned to live state.

**File inventory.** R4 adds 34 files and modifies ten existing files, including this document; no existing file is deleted.

Added:

- `app/Enums/AgendaCategory.php`, `AgendaVisibility.php`.
- `app/Models/Agenda.php`, `AgendaFileVersion.php`.
- `app/Policies/AgendaPolicy.php`, `AgendaFileVersionPolicy.php`.
- `app/Actions/Agendas/SaveAgendaAction.php`, `PublishAgendaAttachmentAction.php`, `DeleteAgendaAction.php`.
- `app/Services/Agendas/AgendaInput.php`, `AgendaAttachmentValidator.php`, `AgendaCalendarQuery.php`.
- `app/Http/Requests/Agendas/SaveAgendaRequest.php`, `StoreAgendaAttachmentRequest.php`, `PublishAgendaAttachmentRequest.php`, `PublicAgendaIndexRequest.php`, `AgendaIndexRequest.php`.
- `app/Http/Controllers/Agendas/AgendaController.php`, `PublicAgendaController.php`, `AgendaFileController.php`.
- `database/factories/AgendaFactory.php` and the two migrations listed above.
- `routes/agendas.php`.
- `resources/views/agendas/calendar.blade.php`, `filters.blade.php`, `schedule.blade.php`, `list.blade.php`, `index.blade.php`, `form.blade.php`, `show.blade.php`.
- `resources/views/public/agendas.blade.php`, `agenda.blade.php`.
- `tests/Feature/RevisionV1/AgendaTest.php`.

Modified:

- `app/Providers/AppServiceProvider.php`: public-view navigation composer registration.
- `app/Services/Audit/AuditRecorder.php`: registered Agenda events and visibility metadata allowlist.
- `app/Services/PublicWebsite/PublicSiteQuery.php`: bounded public homepage agenda query.
- `config/filesystems.php`: isolated private agenda disk.
- `resources/views/layouts/app/sidebar.blade.php`: authorized Agenda entry.
- `resources/views/public/home.blade.php`, `navigation.blade.php`: live agenda section and desktop/mobile link.
- `routes/web.php`: module registration.
- `tests/Feature/RevisionV1/PublicContentTest.php`: replace the historical R2 “no Agenda table/route yet” assumption with the actual public route and preserved absence of internal navigation/archives.
- `docs/REVISION_V1.md`: delivery record, checks and status.

No existing test is skipped or weakened; the one superseded R2 timing assertion now checks the implemented R4 boundary. The new 87 R4 cases cover defaults/CRUD/state/audit, independent metadata validation, forbidden client fields, role/mixed-role/revocation/division isolation, public/internal detail and counts, leap/midnight/month/year/category/day selection, bounded SQL and both paginations, detected PDF types and actual oversized bytes, private/current/history/version uniqueness, explicit/stale publication, revoked URLs and division reassignment, download namespace/path denial, database foreign keys and null actors, ordinary failure rollback/cleanup, homepage/news/navigation/empty states, and repeated populated SQLite migration preservation.

**Final verification.** Herd PHP 8.4.26; full-suite default SQLite `:memory:` unchanged. Supplemental MySQL used a process-local override to `lpka_umtas_testing`, never development, and database-dependent suites ran sequentially because fake roots are shared.

| Check | Final result |
| --- | --- |
| Focused R4 `AgendaTest.php` | Passed: 87 cases, 459 assertions, zero failed; 17.447 seconds. |
| Supplemental MySQL `tests/Feature/RevisionV1` | Passed: all 220 R1–R4 cases, 1,335 assertions, zero failed; 80.966 seconds. |
| `php artisan test` | Passed: all 667 Phase 1–10 / R1–R4 tests, 3,871 assertions, zero failed; 124.481 seconds. |
| `php vendor/bin/pint --test` | Passed. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | Passed at unchanged level 7; zero errors. |
| `npm.cmd run build` | Passed: 22 modules transformed; 6.26 seconds. Existing optional Fontaine notice is non-blocking; no dependency installed. |
| `php artisan route:list` | Reviewed full JSON inventory and all 13 Agenda routes; ten internal routes are authenticated/verified/private. |
| `php artisan migrate:status` | All 27 migrations Ran; two new R4 migrations in development batch 15. |
| Migration/recovery preservation | Restored baseline and both forward repetitions passed; all original data columns and authoritative bytes preserved. |
| Public application-kernel smoke | `/`, `/agenda`, `/berita` returned 200 on development; zero Agenda rows were fabricated and published-news count was zero. |
| Git whitespace/security review | Passed: `git diff --check` and new-file whitespace checks (all 34 files). `revision/v1`, 34 new/ten modified files, none deleted; no secret/dump/upload tracked, no role/seeder/dependency/test-configuration or R5/R6 change. No commit/push/merge. |

**Assumptions, limits and R5 extension point.** Null division denotes an institution-level internal event, which a division head cannot read. Authorized public event access does not confer access to foreign/private historical files. Retained versions follow the event's current division, and every publication request refers to a reviewed current version. Deletion is conservative soft deletion of inactive attachment-free events only. PDF validation is MIME/signature/size checking, not a full parser or malware scan; deployment upload limits must permit 20 MB. Database transactions cannot make writes crash-atomic, so abrupt process termination can leave orphan bytes; no cleanup/retention tool is included. Privileged query-builder/database operations can bypass ordinary model guards. MySQL multi-statement DDL is not transaction-atomic; whole-migration retries are verified after completed-table boundaries, while interruption within table/index creation requires operator inspection and a corrective forward migration. Existing populated schema must never be dropped for recovery.

The native calendar has no recurrence, attendee/invitation management, calendar-provider API, notification campaign, PDF-to-calendar extraction, or export. Content uses plain text and existing components with responsive classes, native keyboard links, table labels and list fallback. Rendered views and their behavior are feature-tested; browser/device visual QA could not run because the computer-use inventory exposed no apps or browsers. No Agenda or attachment enters AI indexing. Institution administrators supply real agenda content and explicitly review public PDFs before use.

R5 may reuse the validated `SaveAgendaAction` and manual form under the same policy. A future separately reviewed migration can add a unique, restrictive, nullable source correspondence FK with profile validation; it is not present in R4. Source letter access must remain independently authorized, and its PDF/private notes/reference must never inherit event publication. No correspondence root, tracking, classification, disposition, conversion action or source-copy/extraction is implemented here. R6 backup integration remains unstarted. Proposed commit: `feat: add revision v1 agenda and calendar module`. No commit/push/merge is performed. Stop after R4.

## R5 — Persuratan

### One inbox on the generic submission root

The source-of-truth rules require one generic submission domain for service requests, including letters. Keep correspondence rooted in `submissions`; do not create separate invitation, borrowing, request, LPJ, or SK submission tables. Add `letter_details` (one-to-one with a CORRESPONDENCE submission) and `letter_dispositions` for new relational data not present in that domain.

The current guest request requires name/NIM/study program/faculty/email/phone, the root requires a non-null division, and sending currently requires a configured approval step. Those constraints do not fit a simple external correspondence inbox unchanged. A dedicated correspondence Form Request/action adapter must enforce its approved profile and short field allowlist without relaxing the STANDARD guest form. Reuse transactional root creation, private requirement-file storage, version constraints, `SubmissionHistory`, and safe audit patterns. The profile's receipt/handling lifecycle is separate from service approval decisions; do not run `AdvanceSubmissionWorkflowAction` or invent `SubmissionApproval` rows just to record classification/disposition.

Configure one INTERNAL, guest-enabled correspondence intake service with one PDF requirement and an institution-approved existing intake division. The service/route is resolved from approved configuration, not a sender-supplied service ID or hard-coded PMB/KWI/KAL name. No arbitrary new division or nullable conversion of every submission's division is proposed. Until an intake division/profile is approved, correspondence intake stays disabled. Its initial `division_id` remains the historical intake snapshot for existing aggregates.

One public form accepts sender name, optional NIM, sender origin, sender organization/unit/faculty/institution label, email and/or phone, subject, ONE PDF letter, and optional description. Existing title/description and guest name/NIM/email/phone columns cover most fields. New details hold origin/unit, internal classification, handling timestamps, current routed division, and tracking-secret hash. Origin values are `MAHASISWA`, `ORMAWA`, `FAKULTAS_PRODI`, `UNIT`, `INSTANSI_LUAR`, `LAINNYA`. Category, status, recipient, private note, ownership, and file metadata cannot be set by public clients. Authenticated visitors can use this public form without acquiring staff mutation privileges; optional account association must be server-derived.

### Tracking and lifecycle

Extend the existing random tracking generator through a controlled prefix for correspondence, e.g. `SURAT-LPKA-{year}-{24 random uppercase hex characters}`. Keep at least the existing 96-bit entropy, unique index, collision handling, and 48-character column. Preserve all existing LPKA codes. The current guest tracking request accepts only the old prefix and exposes applicant comments/history for ordinary submissions; provide a correspondence-specific POST verifier/projection and exclude correspondence from legacy richer tracking responses.

Code alone is insufficient. Plan a separately generated high-entropy receipt secret, storing only its hash and showing it once on the safe receipt. This supports phone-only senders without assuming SMS/WhatsApp verification infrastructure. Never place the secret/code in a GET URL, log, or publicly cacheable page. Lost-secret recovery is a documented operational limitation until an approved verified recovery mechanism exists.

Use existing generic states internally: received `SUBMITTED`; verified/processing `IN_REVIEW` distinguished by letter handling timestamps/events; complete `COMPLETED`. Public projection is only `DITERIMA`, `DIVERIFIKASI`, `DIPROSES`, `SELESAI` plus code/receipt time. No public notes, raw history, classifications, dispositions, recipients, identities, filenames, PDF access, or internal statuses. Any future rejection/return/correction outcome needs explicit institutional wording rather than being mislabelled SELESAI. Receipt/verification/disposition/completion are explicit human actions with row locks and history; they must not impersonate the existing service approval pipeline.

### Classification and disposition

Super Admin classifies after receipt: `UNDANGAN`, `PERMOHONAN`, `PEMINJAMAN`, `PEMBERITAHUAN`, `REKOMENDASI`, `LAINNYA`. Store the classification on letter details and record the administrative event; notes stay in protected business records, not audit metadata or public comments.

Disposition targets an active verified `kepala_lpka` account or an active verified `kepala_bagian` with an active database division. Resolve actual user/division IDs; there are no division-specific roles. Plan one active target per letter initially, with retained earlier dispositions, rather than silently granting multiple divisions simultaneous access. Recipient role/division snapshots, issuer, private note, timestamps, completion/revocation state form a separate relational record. If multiple heads exist for a division, the administrator explicitly selects the intended active account.

The correspondence policy/query branch must be explicit and scoped only to CORRESPONDENCE roots with valid details. A division head needs the current authorized disposition and matching `letter_details.assigned_division_id`; changing account division or revoking/rerouting the disposition removes access. The original submission intake division must not itself grant a head all inbox letters. Ordinary LPJ/SK/other service access continues using the existing submission division snapshot. This requires policy/query/file/history/comment/notification parity tests before enabling correspondence; a new screen alone cannot grant download access. Confidential snapshots/current-service rules still win, and this public inbox is not a replacement for confidential counseling intake.

### Letter to Agenda and archive

“Tambahkan ke Agenda” opens a reviewed form for an authorized Super Admin. Prefill only appropriate title/schedule hints; the administrator supplies/edits category, dates, location, description, division, and visibility. Default to inactive INTERNAL. Save an optional unique `agendas.source_submission_id` pointing to the correspondence root, with restrictive deletion and profile checks. Repeated conversion opens the existing linked Agenda rather than creating duplicates. No AI extraction or external provider is required.

Keep the source PDF in `submission_files`; no agenda copy is written. Public Agenda views omit the source link/reference/private notes/PDF. Internal source links/downloads require source policy independently of Agenda policy; publishing an event does not widen correspondence access. A separately uploaded deliberately public Agenda attachment is distinct material and needs its own approval.

Extend the R3 administrative index with SURAT_MASUK references to the authoritative submission file. Public service categories and existing borrowing/proposal workflows remain available separately: receiving an invitation/request letter is not automatic service approval or a room reservation.

Acceptance: one form regardless of subject; optional NIM and valid contact alternatives; one PDF; forbidden category/role/status/path inputs; entropy/secret verification/uniform errors/rate limiting; no richer legacy tracker bypass; internal classification/notes; current recipient/division scope and revocation; immutable history; workflow non-interference; manual/idempotent Agenda linkage; no PDF copying or public source leakage.

### R5 delivery — 8 October 2026

R5 continues the committed R4 baseline on `revision/v1`: `5fb65ac` (`feat: add revision v1 agenda and calendar module`). The preflight tree was clean; R0–R4 were COMPLETE and R5 was PENDING. The partially written correspondence enums, metadata/disposition models, additive migrations and intake/routing Actions were retained and completed with requests, controllers, policies, query integration, views, archive/Agenda integration and tests. Phase 1–10 and R0–R4 remain intact. No old migration, existing test, test database configuration, `.env` secret, dependency, role, permission or seeder is changed. This delivery implements R5 only.

**Schema and authoritative lifecycle.** `submissions` remains the sole submission root. No `letter_submissions`, letter workflow/approval engine, authentication system or letter archive table is created. Three new migrations use the selected connection and portable Laravel schema operations:

- `database/migrations/2026_10_08_000009_create_letter_details_table.php`.
- `database/migrations/2026_10_08_000010_create_letter_dispositions_table.php`.
- `database/migrations/2026_10_08_000011_add_source_submission_to_agendas.php`.

| Table / addition | Fields and constraints |
| --- | --- |
| `letter_details` | Unique restrictive submission FK; centralized sender origin; organization-name snapshot; nullable internal category, verification/processing timestamps and restrictive assigned-division FK; SHA-256 receipt-secret hash; timestamps. Category and division/verification indexes. Existing submissions receive no detail rows. |
| `letter_dispositions` | Restrictive letter-detail FK; nullable issuer, recipient and revoker user FKs that retain history after account deletion; recipient-role/division snapshots; private original/handling notes; active flag; handled/revoked timestamps; timestamps. Recipient/active/time and division/active indexes. A portable generated nullable `current_letter_id` and unique index enforce at most one active disposition per letter. |
| `agendas.source_submission_id` | New nullable, unique, restrictive submission FK. Existing agendas remain unlinked. Link validation requires a correspondence root with details; established source references cannot be replaced through ordinary model operations. Soft deletion of an agenda retains its source. |

Existing guest-name/NIM/email/phone, title/description, `ormawa_id`, `submitter_label`, service/division snapshots, files and histories hold the other sender data without duplicating the root. Letter sender identity, organization, tracking code and receipt hash are preserved after receipt. Original disposition assignments/notes cannot be edited or deleted through ordinary Eloquent operations; handled/revoked records cannot be rewritten/reactivated. Privileged database/query-builder edits remain outside these application guards.

**Configuration and intake.** `ServiceFormProfile::CORRESPONDENCE` extends STANDARD/LPJ/ORMAWA_SK. An administrator configures one active service with an existing active intake division, INTERNAL channel, guest access enabled, confidentiality disabled, no ordinary service workflow steps and exactly one required PDF requirement, with a positive size limit no greater than 20 MB. The existing service/requirement management validates these combinations and the service form explains them. The model rejects a second active correspondence profile; the resolver independently fails closed if zero or multiple eligible services exist, or if requirements/workflow configuration is invalid. No fixed service ID, division-name rule, arbitrary selection or production placeholder seeder is used. Institution staff must choose/configure the real intake service before enabling receipt.

`ReceiveLetterAction` is a guest-compatible adapter: it locks/resolves that service, revalidates sender metadata and PDF content, creates a DRAFT generic root/history, reuses the existing private version-file upload Action, creates letter details and commits SUBMITTED with a received timestamp/history/audit event and database notifications in one transaction. Ordinary failure removes its newly written file. The existing generic create/send forms cannot bypass this adapter. Correspondence has no `SubmissionApproval` rows and never runs the ordinary configured approval advancement Action. Other service profiles retain their existing workflow behavior.

The single public **Kirim Surat ke LPKA** form is accessible with or without login. Fields: required sender name, optional NIM, required origin, organization/unit name (or selected registered ORMAWA), at least one valid email/phone, required subject, one required PDF, optional sender description. Phone permits 8–15 digits with customary separators and optional leading plus. The six origins are MAHASISWA, ORMAWA, FAKULTAS_PRODI, UNIT, INSTANSI_LUAR, LAINNYA. An active ORMAWA can be selected only for origin ORMAWA; its current name becomes the immutable historical snapshot. Selection proves no membership or representation authority. Authenticated intake deliberately uses the same sender snapshot with null applicant ownership; login does not convert this public letter into student-dashboard access.

Exactly one upload is accepted. Additional/nested files and client-owned category/status/recipient/path/service/division/ownership overrides are rejected. MIME, extension, PDF signature, positive size, configured requirement size, 20 MB ceiling and filename length are validated. Size is checked before MIME at the HTTP boundary. Stored names are unpredictable; original filenames are basenames with control characters removed. The existing `submissions` private disk and version references are reused. Downloads authorize the root again, validate its generated `submissions/{id}/{category}/{40-random-characters}.pdf` namespace, and return private/no-store attachments with `nosniff`. No source PDF is copied into public storage, archives or Agenda storage. Checks do not constitute malware scanning or full document parsing.

**Tracking and abuse controls.** The existing generator adds the controlled `SURAT-LPKA-{year}-{24 uppercase random hex characters}` prefix, retaining 96-bit entropy, collision checks and the root's database uniqueness constraint. Existing LPKA codes are preserved. The confirmation says “Surat berhasil dikirim.” and shows tracking code, receipt time and a separate 256-bit random receipt secret, with a Cek Status Surat action. The secret is shown from one-session flash data and only its SHA-256 hash is retained on the letter. The status verifier is POST-only; code and secret are absent from GET URLs. Secret input is excluded from Laravel's flashed old input. Invalid/unknown credentials use the same generic error.

The tracking view receives an explicit three-field result array: tracking code, receipt time, safe label. SUBMITTED maps to DITERIMA; verified IN_REVIEW to DIVERIFIKASI; a recipient-started process to DIPROSES; COMPLETED to SELESAI. Exceptional existing REJECTED/REVISION_REQUIRED states map to DITOLAK/PERLU PERBAIKAN. No identity/contact, subject, description, category, history, comments, dispositions/notes, staff identity, filename/path or PDF access is returned. The older richer guest tracker explicitly excludes correspondence roots. Intake is limited to five attempts/hour/IP; lookup has separate ten/minute and sixty/hour/IP budgets. Laravel web CSRF applies. Ordinary intake infrastructure failures roll back and return a safe error; logs contain only a registered failure label and exception class, not exception payloads or sender PII. No paid CAPTCHA or contact-verification provider is introduced.

**Internal inbox, authorization and processing.** `/dashboard/persuratan` is an authenticated, verified-email, policy-protected inbox. It has escaped literal search over code/name/organization/subject, status/category/inclusive date filters, 20-row pagination, eager-loaded current recipient/division and bounded relationship queries. Detail shows authorized sender/PDF data, classification, disposition and bounded histories/comments. The six classifications are UNDANGAN, PEMINJAMAN_RUANGAN, PERMOHONAN, PEMBERITAHUAN, REKOMENDASI, LAINNYA; the explicit R5 request refines R0's planned PEMINJAMAN name. Classification is optional, audited, and grants no approval, completion, publication, room reservation or Agenda creation.

| Actor | Correspondence authority |
| --- | --- |
| Guest / mahasiswa | Public intake and secret-verified minimal tracking only; no internal inbox, detail, file, disposition or archive access. A student role denies internal access even in a mixed-role account. |
| Super Admin | With existing view-submission/verify-submission capabilities, active verified account, and no kepala_bagian/mahasiswa role: ordinary letter inbox/detail/PDF, classify, human verify, route, monitor and complete after handling. Agenda conversion also requires the existing Agenda management gate. |
| Kepala Bagian | With existing view-submission/review-division-submission and active account/division: only the exact active recipient account with matching role/division snapshots and current assigned division. Same-division colleagues acquire no implicit letter access. May start/handle their assignment; cannot classify/route/complete. |
| Kepala LPKA | With existing view-submission/approve-head-submission: only their active explicit kepala_lpka assignment with institution-level/null routed division; may start/handle it. No assumed institution-wide letter read grant. This is the restrictive interpretation of assigned/authorized access. |

`LetterAccess`, `LetterDetailPolicy`, central `SubmissionPolicy`/`SubmissionAccessQuery`, Form Requests and locking Actions enforce the same boundary. Role/capability revocation, disabled/unverified account/division, changed division and rerouting remove access. The historical intake division is retained for existing aggregate reports and does not grant a head inbox access. Confidential snapshots/current-service restrictions remain effective. The generic submission detail/history routes authorize then redirect correspondence to the protected detail, avoiding richer legacy-note displays; workflow mutation/revision/output paths deny inappropriate letter operations. File/administrative-archive downloads and notification openings recheck the root policy. Sidebar Persuratan uses the same viewAny gate.

Super Admin explicitly verifies received SUBMITTED letters into IN_REVIEW, then selects an actual active verified Kepala Bagian/Kepala LPKA recipient. Invalid recipients return validation errors. Each disposition retains issuer, actual account, role/division snapshots, original note and time. Reassignment revokes the former current record, inserts a new active record and resets processing. It preserves old notes/handling timestamps and immediately removes the former recipient's access. The active recipient starts processing and explicitly records handling. Only an authorized Super Admin can complete after verification, processing and handling by a still-authorized current recipient. Completion cannot be arbitrarily requested from a client or through the generic completion Action. Original staff histories retain action/status transitions; no false service approval decision is generated. Recipients see only their current addressed disposition/handling notes; Super Admin sees retained disposition history and administrative INTERNAL comments. Private notes are hidden from model JSON and excluded from public projections.

**Archives, Agenda and notifications.** Only COMPLETED letters are indexed as `AdministrativeDocumentKind::SURAT_MASUK`. The existing `SyncAdministrativeDocumentsAction` creates an idempotent administrative entry pointing to the original `submission_files` version. It creates no extra PDF, finalizes no in-progress letter, and preserves LPJ/SK behavior. Archive policies/query scopes follow current letter authorization rather than the original intake division; archive permission alone grants no source access.

Tambahkan ke Agenda is available to an authorized Super Admin after verification. GET opens a blank reviewed Agenda form with INTERNAL/inactive defaults and no source-PDF field; it creates/publishes nothing. The actor explicitly supplies category/title/dates/location/description/division/visibility and saves. A root lock and unique source FK make conversion idempotent; repeated conversion opens the existing agenda. A previously soft-deleted linked agenda produces an actionable validation error rather than a duplicate. The source remains unchanged. Public Agenda detail/calendar/homepage data omit the source relation/reference and private letter material. Internal Agenda detail emits a minimal source link only if its actor separately passes the letter policy. Separate Agenda attachments can subsequently be uploaded and deliberately approved under unchanged R4 rules; linking or publishing an event cannot publish the letter PDF.

The existing database notification class/framework informs authorized Super Admin recipients of receipt and the new disposition recipient of routing. Payloads are generic event/root/status/message/link references, without identity, subject, note or file content. Stale notification openings fail the current root policy. No email/WhatsApp provider or live external message is invoked.

Audit uses the existing recorder/immutable log. Registered events: LETTER_RECEIVED, LETTER_CLASSIFIED, LETTER_VERIFIED, LETTER_DISPOSITIONED, LETTER_PROCESSING, LETTER_HANDLED, LETTER_COMPLETED, LETTER_AGENDA_LINKED, plus existing ADMINISTRATIVE_DOCUMENT_INDEXED and AGENDA_CREATED. Root business histories also record creation, file upload, receipt, classification, verification, routing, processing, handling and completion. Letter events record no sender text, title, identity/contact, note, filename/path or receipt secret in metadata. Failed audit writes roll back intake, rerouting, completion/archive indexing and Agenda creation. Earlier logs are retained.

**Routes and navigation.** `routes/correspondence.php` is registered before the generic public service-slug route to prevent path capture. Five public routes: GET/POST `/layanan/kirim-surat`, GET `/layanan/tanda-terima-surat`, GET/POST `/layanan/cek-surat`. Five internal routes: GET inbox/detail, POST allowlisted human operation, GET reviewed Agenda form, POST explicit Agenda save. All ten routes were verified. Public Kirim Surat/Cek Status Surat are under Layanan; the configured correspondence service CTA also points to this single form. Beranda, Profil, ORMAWA, Bagian, Layanan, Agenda, Berita, Kuesioner, Portal, Unduhan and Kontak remain. The existing AI catalog only receives public service-master guidance for this profile; letters, PDFs, identities, dispositions and notes are not knowledge sources. Views retain existing Blade/Flux/Tailwind conventions; no final visual redesign is performed.

**File inventory.** R5 adds 31 files and modifies 38 existing files, including this document. No file is deleted.

Created:

- Four Actions in `app/Actions/Correspondence/`: CreateLetterAgendaAction, DisposeLetterAction, ReceiveLetterAction, UpdateLetterAction.
- `app/Enums/LetterCategory.php`, `LetterSenderOrigin.php`; `app/Models/LetterDetail.php`, `LetterDisposition.php`; `app/Policies/LetterDetailPolicy.php`.
- `app/Services/Correspondence/CorrespondenceIntake.php`, `LetterAccess.php`, `LetterInboxQuery.php`, `LetterNotifier.php`, `LetterReceipt.php`.
- `app/Http/Controllers/Correspondence/LetterController.php`, `PublicLetterController.php`.
- `app/Http/Requests/Correspondence/LetterAgendaRequest.php`, `LetterIndexRequest.php`, `ReceiveLetterRequest.php`, `TrackLetterRequest.php`, `UpdateLetterRequest.php`.
- The three R5 migrations listed above; `routes/correspondence.php`.
- `resources/views/correspondence/index.blade.php`, `show.blade.php`; `resources/views/public/letter-form.blade.php`, `letter-receipt.blade.php`, `letter-tracking.blade.php`.
- `tests/Feature/RevisionV1/CorrespondenceTest.php`.

Modified:

- `app/Actions/Submissions/CompleteSubmissionAction.php`, `SyncAdministrativeDocumentsAction.php`, `UploadSubmissionFileAction.php`: completion guard, original-file archive indexing, safe letter filename metadata.
- `app/Enums/AdministrativeDocumentKind.php`, `ServiceFormProfile.php`; `app/Models/AdministrativeDocumentEntry.php`, `Agenda.php`, `ServiceRequirement.php`, `ServiceType.php`, `ServiceWorkflowStep.php`, `Submission.php`: schema relationships, profile/configuration/snapshot invariants, source privacy.
- `app/Policies/AdministrativeDocumentEntryPolicy.php`, `SubmissionCommentPolicy.php`, `SubmissionPolicy.php`: letter/source scope and private-note restrictions.
- `app/Http/Controllers/Agendas/AgendaController.php`, `PublicAgendaController.php`; `app/Http/Controllers/Submissions/GuestSubmissionController.php`, `SubmissionController.php`, `SubmissionFileController.php`; `app/Http/Requests/Submissions/StoreSubmissionCommentRequest.php`: independent Agenda source authorization, public projection, legacy tracker/detail/history protections, private download namespace and INTERNAL comments.
- `app/Services/AdministrativeArchive/AdministrativeArchiveQuery.php`, `app/Services/Agendas/AgendaCalendarQuery.php`, `app/Services/Ai/KnowledgeCatalog.php`, `app/Services/Audit/AuditRecorder.php`, `app/Services/Submissions/RequirementUploadValidator.php`, `SubmissionAccessQuery.php`, `SubmissionProfileRules.php`, `TrackingCodeGenerator.php`: scoped discovery, source omission, public guidance, registered safe events, PDF/profile validation and tracking prefix.
- `app/Providers/AppServiceProvider.php`, `bootstrap/app.php`, `routes/web.php`: navigation composers, rate limits, secret old-input exclusion and route ordering.
- `resources/views/agendas/form.blade.php`, `show.blade.php`; `resources/views/layouts/app/sidebar.blade.php`; `resources/views/public/navigation.blade.php`, `service.blade.php`; `resources/views/service-master/service-form.blade.php`: reviewed conversion, protected source link, authorized navigation, single-form CTA and configuration guidance.
- `docs/REVISION_V1.md`: R5 delivery, evidence and limitations. No new seeder/permission/dependency.

**Data preservation and MySQL rehearsal.** A fresh protected backup outside Git was created at `C:/Users/lenovo/.codex/backups/r5_20261008_163452`. It contains a 108,231-byte MySQL dump, a checksum manifest and all six distinct local file domains (empty roots included by inspection). Development writes were temporarily suspended for backup/rehearsal/rollout and then resumed. The dump was restored to the new isolated `lpka_umtas_r5_backup_r5_20261008_163452`; all 53 original tables and 260 rows (27 ledger + 233 data rows) matched the preflight column/row hashes. All three migrations and repeat `up()` calls succeeded there before development DDL.

The three additive migrations then ran on development in batch 16. All 52 original data tables' 233 rows/columns remained unchanged; the only new existing-table values are null Agenda source references. New correspondence tables are empty. All original local files remained byte-identical: one file, 1,781,708 bytes. The ledger now contains 30 Ran entries. No fresh/reset/truncate/rollback occurred on development, no historical submission/LPJ/SK/archive/Agenda/ORMAWA/file was removed, and no live credential was printed or committed. Temporary client configuration and the one-off verification helper were removed; the protected backup and isolated restore are retained. This required migration-safety rehearsal does not implement R6 backup tooling, schedules, retention or off-site replication.

**Verification.** Focused R5 tests cover public guest/auth intake, six origins/contact alternatives/ORMAWA snapshots, exact-one-PDF validation and privileged field rejection, configuration ambiguity, immutable random tracking/secret/uniform errors/throttles/privacy, lifecycle/classification/current recipient scope, role/division/capability revocation, original private downloads/path rejection, retained disposition/current uniqueness, no approval bypass, completion guards, archive idempotency/isolation/no file copy, reviewed/default-private/unique Agenda linkage, public/private source separation, notifications, rollback/safe errors/audit, bounded pagination/query counts and migration retry. All valid prior tests remain unchanged.

| Check | Final result |
| --- | --- |
| Focused R5, SQLite | Passed: 100 tests, 636 assertions. |
| Full Phase 1–10 / R1–R5, SQLite | Passed: 767 tests, zero failures/errors/skips, 4,507 assertions; 134.298 seconds. |
| Supplemental isolated MySQL R1–R5 | Passed: 320 tests, zero failures/errors/skips, 1,971 assertions; 91.894 seconds. |
| `php vendor/bin/pint --test` | Passed. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | Passed, zero errors. |
| `npm.cmd run build` | Passed, 22 modules; final build 6.23 seconds. |
| `php artisan route:list` | Passed: 190 routes, including ten correspondence routes. |
| `php artisan migrate:status` | All 30 Ran; R5 batch 16. |
| `git diff --check`, untracked whitespace and security review | Passed after final documentation update; 31 added / 38 modified / zero deleted files; no SQL/private PDF/credential/config/dependency/seeder/old-migration change. |

The first full attempt reached Herd's 128 MB CLI memory limit during MIME inspection. The suite is run with the one-off PHPUnit runtime setting `php artisan test -d memory_limit=512M`; it retains the same SQLite `:memory:` configuration and all tests. No suite is skipped, split to hide a failure, or moved to MySQL as a substitute. One subsequent overlapping build/test run encountered a temporarily unavailable font asset; the final build completed before the entire successful final suite. Supplemental MySQL uses the existing separate `lpka_umtas_testing` only; final test commands are sequential because fake file roots/build assets are shared. The optional existing Fontaine build notice is non-blocking; `npm.cmd` uses the existing build script despite PowerShell's npm.ps1 execution restriction.

**Assumptions and limitations.** Kepala LPKA access is restricted to explicit active assignment; institution-wide ordinary submission/report authority does not imply inbox authority. Selecting ORMAWA or sending while logged in establishes no verified representation/applicant ownership. Classification is optional and does not approve a service request. Letter completion requires current recipient handling; completed letters cannot be rerouted through this initial UI. Aggregate reports retain the immutable original intake division, rather than reconstructing disposition history.

Institution staff must configure the real intake service/division and upload limits before operational use. Lost receipt-secret recovery, verified contact ownership, sender accounts, public PDF downloads, correction/rejection workflows, automatic letters, multiple simultaneous recipients, malware scanning, AI extraction, recurring events and external correspondence delivery are not implemented. PDF signature/MIME checks are limited content validation. Database/filesystem crash atomicity remains an existing limitation: abrupt termination can leave an orphan file; ordinary failures clean up. Privileged DB edits can bypass model guards. Interactive browser/device review remains unavailable in this session; rendered forms/pages, authorization and response privacy are exercised by feature tests. R6 and Final UI/UX Polish are not performed. Review this delivery and configure institutional intake before use; suggested commit: `feat: add revision v1 online correspondence and disposition`. No commit/push/merge is performed.

## R6 — Backup & Final Verification

Implement the approved backup foundation and deployment runbook, complete cross-module navigation and documentation, and run the full regression/security checks. Do not mix final visual redesign or new campus/AI integrations into this step.

Verify authorized admin archive/ORMAWA/SK discovery, letter/Agenda source access, inactive/private media, external service handling, historical file retention, revision/workflow continuity, permission revocation, audit privacy, restore completeness, and database portability. Navigation integration begins as each real route becomes available; R6 verifies the complete map rather than postponing needed feature access until the end.

R4 remains before R5 because reviewed letter-to-Agenda conversion requires the Agenda entity and policy. R2's homepage Agenda slot is deliberately completed in R4. R1 introduces profile defaults and channel handling; ORMAWA-specific FKs wait for R2/R3. This refines dependencies within the user's proposed R1 → R6 order without starting a later feature early.

### R6 delivery — backup and final functional verification (8–9 October 2026)

**Baseline and scope.** R6 began on `revision/v1` with a clean tree at committed R5 `a70dd63` (`feat: add revision v1 online correspondence and disposition`). R0–R5 were COMPLETE; R6 was PENDING. The recorded baseline was 767 SQLite tests/4,507 assertions and 320 isolated MySQL revision tests/1,971 assertions. Existing Phase 1–10 and R1–R5 implementations, valid tests, four roles, eighteen permissions, historical data, private storage and human workflow decisions are preserved. No dependency, seeder, permission, migration, web route or UI redesign is added. No `.env` secret or test database configuration is edited; no commit/push/merge/main change is performed.

**Implemented commands.** Laravel discovers three console commands in `app/Console/Commands`:

| Command | Responsibility |
| --- | --- |
| `php artisan lpka:backup --quiesced` | Create a database/upload generation, verify all checksums and references, then perform conservative managed retention. |
| `php artisan lpka:backup-restore-check BACKUP_ID --database=lpka_restore_NEW_UNIQUE_NAME --quiesced` | Restore only into a newly created isolated database and new protected rehearsal directory; compare tables/rows/hashes, foreign keys, every stored file/reference and live source preservation. |
| `php artisan lpka:files-audit` | Read-only per-domain referenced/missing/unsafe/wrong-size/unreferenced counts; never delete, rewrite or expose file names. |

Backup execution requires console context. There is no HTTP backup controller, web download, shell endpoint, public route, user-role shortcut or second authorization engine. Backup operator access is the OS/deployment account's access to Artisan, database credentials and protected storage. A public/student/internal application account alone acquires no backup capability. The existing audit event allowlist gains `BACKUP_STARTED`, `BACKUP_COMPLETED`, `BACKUP_FAILED`, `BACKUP_RESTORE_VERIFIED`, `BACKUP_RESTORE_FAILED`; actors are null for these console operations, and metadata contains no payload, path, identity or secret. Existing administrative audit screens pick up the registered events. Safe application logs contain a generated backup ID/count or registered operational label only; raw process/database exception output is suppressed.

**Files created — 12.**

- `app/Console/Commands/CreateBackupCommand.php`, `RestoreBackupCheckCommand.php`, `AuditBackupFilesCommand.php`.
- `app/Services/Backup/BackupFailure.php`, `BackupFilesystem.php`, `BackupDatabase.php`, `BackupFileReferences.php`, `BackupManifest.php`, `ManagedBackup.php`.
- `config/backup.php`.
- `tests/Feature/RevisionV1/BackupTest.php`, `FinalIntegrationTest.php`.

**Files modified — 5.** `.env.example` adds nonsecret disabled-by-default backup configuration; `.gitignore` protects dump/local fallback artifacts; `app/Services/Audit/AuditRecorder.php` registers safe events; `routes/console.php` registers the conditional schedule; this document records R6 evidence and the operating runbook. No file is deleted, and no old test/migration/controller/model/policy/workflow is rewritten.

**Authoritative coverage.** `backup.disks` contains seven aliases representing six distinct physical local roots. `local` and `submissions` are deduplicated. Root overlap, symbolic links/junctions, remote disks, traversal, temporary credentials/dumps in upload roots and destination capture fail closed.

| Domain | Root relative to the application | Included material |
| --- | --- | --- |
| submissions / local | `storage/app/private` | All generic applicant inputs, LPJ/revisions, correspondence PDFs, retained official SK outputs and every previous version. |
| report_archives | `storage/app/report-archives-private` | All uploaded institutional report versions. |
| agenda_attachments | `storage/app/agenda-private` | Every current/private/publicly approved and historical Agenda attachment. Source correspondence remains on its original submission disk. |
| public_downloads | `storage/app/public-downloads` | All controller-served public document bytes, including currently inactive records. |
| public_media | `storage/app/public-media` | Hero, greeting, structure, ORMAWA logos, news and retained organization-member images; detached historical bytes are preserved. |
| public | `storage/app/public` | Authoritative uploads on the configured public disk; the entire `public/` directory/build is not copied. |

Absent lazily created roots are recorded as empty without creating/changing source directories; a database reference into an absent root fails the completeness check. `.gitignore` placeholders are excluded. Cache, logs, framework testing roots, vendor/node/build assets, `.env`, API keys, temporary MySQL option files and arbitrary public-directory files are not backup sources. The SQL dump necessarily contains the complete sensitive application database, including authentication/session data, and requires private operator storage.

The reference audit reads nine source tables through the query builder, including inactive/soft-deleted CMS owners and **all** file versions: submission inputs/outputs, report versions, Agenda versions, downloads, posts, organization members, ORMAWA and settings image fields. Administrative archive rows are references to those sources, not additional byte copies. It detects unsafe paths, missing bytes and document size mismatches. Unreferenced bytes are copied and counted, never automatically removed: a detached retained image is not proof that deletion is safe.

**MySQL, manifest and failure handling.** `BACKUP_MYSQLDUMP` / `BACKUP_MYSQL` must be existing absolute executable paths; no new binary/dependency is downloaded. Symfony Process receives argument arrays, with a protected temporary `--defaults-file` first. Passwords come only from the runtime connection's temporary client option file, never process arguments, console output or application logs. The file is removed in `finally`; `MYSQL_PWD` is suppressed and `MYSQL_TEST_LOGIN_FILE` points to a unique nonexistent path in that protected directory, preventing ambient login/option files from replacing the intended connection. The [MySQL option-file documentation](https://dev.mysql.com/doc/refman/8.0/en/option-files.html) explains the separate login-file behavior. Unsupported custom client/TLS settings fail closed rather than silently downgrade transport. The local foundation requires unprefixed MySQL/InnoDB application tables; views, routines, events, cross-database foreign keys, other storage engines and remote disks require a separately reviewed operating plan. Laravel uses none in the verified baseline.

`mysqldump --result-file` writes SQL bytes directly, avoiding PowerShell text-redirection encoding. Exit failure, timeout, empty output and missing completion markers fail the run. Complete format-2 generations have a versioned owner marker, random ID, UTC creation timestamp, application environment, consistency declaration, SQL size/SHA-256, all table columns/counts/row hashes, a schema hash, domain aliases/existence/files/size/SHA-256 and reference counts. Schema hashes compare complete column definitions, generated expressions, indexes/unique constraints and foreign keys, normalizing only the application database name for an isolated restore. Row hashing handles BLOB bytes and nulls without exporting content to the manifest. The manifest has a separate SHA-256 and no original identity/body/contact/credential payload; schema field names are metadata, not secret values. Verification checks exact expected files/directories and rejects additional artifacts, including empty directories. Checksums detect accidental change; they are not a cryptographic signature against an administrator able to rewrite both artifacts and hashes.

Each run owns an exclusive nonblocking filesystem lock. It allocates a new `.partial-ID`, copies files with checksum equality, then publishes by same-parent rename only after all checks pass. Ordinary failures clean up only that newly allocated child; previous backup/file versions remain intact. A process crash can leave a partial directory or credential file inside protected storage; operators inspect/reconcile those after confirming no running process. Partial/unknown/failed-restore artifacts are never purged as successful backups. Do not treat a printed failure as a reason to delete retained artifacts: audit/retention failures after publishing can leave a valid generation for review.

**Coherence.** `--quiesced` is an explicit operator acknowledgement that all queue workers, scheduled jobs, other CLI processes, imports and external database writers have been paused and drained. The command holds its lock, enters maintenance mode for ordinary web writes, checks database and upload inventories before/after dump/copy and restores live mode in `finally` only if it owns that transition. A maintenance window already established by another operator is retained. Maintenance mode alone does not stop queue/CLI/bypass/direct-DB writes. Before/after equality detects changed final state, not transient writes that return to the original values; this is not a cross-database/filesystem crash-atomic snapshot. Production orchestration must enforce the acknowledged quiescence. Backup STARTED is included in the dump; completion/restore audit rows are appended afterward and therefore are not in that generation. Historical rows remain unchanged.

**Protected configuration and retention.** Configure `.env` through the deployment operator, not through the public site; this delivery edits `.env.example` only:

```dotenv
BACKUP_DESTINATION="D:/LPKA-Protected/managed-backups"
BACKUP_MYSQLDUMP="C:/Program Files/MySQL/MySQL Server 8.0/bin/mysqldump.exe"
BACKUP_MYSQL="C:/Program Files/MySQL/MySQL Server 8.0/bin/mysql.exe"
BACKUP_RETENTION_COUNT=7
BACKUP_MINIMUM_FREE_BYTES=1073741824
BACKUP_TIMEOUT_SECONDS=600
BACKUP_SCHEDULE_ENABLED=false
BACKUP_SCHEDULE_AT=02:00
BACKUP_WRITERS_QUIESCED=false
```

Use an existing protected parent directory and a **new** managed leaf directory outside the repository, upload roots and all served roots. An unknown existing leaf is refused; old manual R1–R5 backup directories are never adopted. Linux directories/files use 0700/0600. Windows ACLs remove inherited entries and grant the executing OS identity access using the numeric SID syntax documented by [Microsoft icacls](https://learn.microsoft.com/en-us/windows-server/administration/windows-commands/icacls). The runtime creates protected directories before writing sensitive bytes. Administrators/root remain privileged. No backup URL, storage symlink or signed route is added.

Retention clamps to at least one good generation. Only exact managed-ID directories whose owner, completion state, manifest, dump and file checksums all verify qualify. It runs **after** a verified replacement and always keeps that replacement. Unknown/manual/tampered/partial/restore directories remain untouched. The filesystem deletion guard re-resolves exact children and rejects symlinks/traversal. Free-space checks reserve the configured margin plus file-copy/SQL estimates before work and before each copy; a full disk cannot cause deletion of the last backup to make room. SQL estimates are conservative estimates, not an exact forecast; write/verification failures still fail safely. No indefinite global disk quota or off-site retention service is installed.

Upload-root `.gitignore` placeholders are excluded only when collecting source uploads. Managed-generation verification includes every file, including `.gitignore`; injected root/nested placeholders invalidate that generation and prevent retention from deleting it. Three regression cases verify these boundaries.

**Scheduling — implemented foundation, not configured production.** The conditional daily Artisan schedule uses validated `HH:MM`, Asia/Jakarta, one-server and overlap guards. It is registered only when both schedule enablement and writer-quiescence orchestration are acknowledged. Current defaults are false; no OS task/cron/worker is installed. Do not set `BACKUP_WRITERS_QUIESCED=true` just to make a schedule appear: an external wrapper/supervisor must actually pause/drain writers and resume them afterward. Standard deployment examples:

- Windows Task Scheduler: run the authorized OS account's absolute Herd PHP executable with `artisan schedule:run`, working directory the application, every minute; keep command/working directory separate and restrict task credentials/permissions. A maintenance/worker wrapper must enforce quiescence during backup time. Test with `php artisan schedule:list` and observe a real successful scheduled generation before considering it operational.
- Linux cron: `* * * * * cd /srv/lpka-umtas && /usr/bin/php artisan schedule:run >> /var/log/lpka-scheduler.log 2>&1` under the authorized application operator; protect logs and backup volumes. Coordinate workers/imports/external writers through the deployment supervisor. Multi-server scheduling needs shared Laravel cache/locking plus an exclusive/coherent backup host.

**Actual local backup and restore — VERIFIED.** A protected read-only preflight manifest at `C:/Users/lenovo/.codex/backups/r6-baseline-20261008-2` recorded 55 tables/264 rows, 30 migration entries, six domains and one 1,781,708-byte retained image. No active queue/scheduler writer process or queued job was observed locally. An initial Windows ACL argument check failed before writing the baseline; numeric SID handling was corrected and tested. Its empty protected diagnostic directory was retained; no existing recovery artifact was deleted.

The final command produced `C:/Users/lenovo/.codex/backups/lpka-managed-v1/lpka-20261008T152004Z-1d71c740376e`: SQL 116,488 bytes, SHA-256 `5d39ff1faac28b4b53e93965df4056c9ddbf3bfe31a947d7f751d0c72840150c`; 55 tables/282 rows, including its BACKUP_STARTED event and current development state. The copied image SHA-256 is `249d1cf37eaca82efc5c2e1cfb49390f9db2cd36f9649c9b498592984cbd55ca`. The command's subsequent BACKUP_COMPLETED event is intentionally outside that snapshot. Earlier R6 diagnostic/rehearsal generations and all old R1–R5 recovery copies were retained; unsupported manifest versions are not selected for managed deletion.

`lpka:backup-restore-check` imported the verified SQL bytes into newly created **`lpka_restore_r6_verified_20261008_1520`** and copied each domain into protected `restore-checks/lpka-20261008T152004Z-1d71c740376e-9b90cf13e678`. All 55 tables/282 rows, per-table data hashes and schema hashes matched; foreign-key anti-join checks and all file hashes/references passed. Missing/unsafe/wrong-size counts were zero. One detached media file was retained as unreferenced. Live database snapshot and live bytes remained identical through the rehearsal, before appending its safe BACKUP_RESTORE_VERIFIED audit row. The isolated database, copied domains, SQL, manifest and verification report are retained for review. No restore/reset/truncate/drop/rollback occurred on development, and no Phase 1–10/R1–R5 historical row/file was removed.

The development snapshot contained that one media file and no referenced private documents. All six domains were represented and restored, but populated private-version coverage comes from isolated automated fixtures, not from a claim that this development database contained real LPJ/SK/letter/report uploads. A production rehearsal must repeat these checks on its actual populated dataset.

A comparison across the longer preflight/final period also observed independent development activity **outside** the guarded backup/restore windows: cache rows 33→35, jobs 0→2, knowledge sources 0→1, sessions 3→4, plus LOGIN and four AI knowledge-management audit events. These runtime/new-work changes were preserved and captured in the latest backup, rather than overwritten to match an earlier snapshot. Every other original table's column/row checksum and every original file matched. R6 itself appended nine safe backup/restore events across three rehearsals. This distinguishes preserved application data from a claim that nobody used the application throughout the entire session. Each actual backup and restore separately passed its complete before/after source checks.

**Recovery operating procedure — documented deployment action.**

1. Confirm the incident scope, stop/drain all writers, preserve failed/live state separately and establish a maintenance window. Obtain the correct application release, protected configuration/APP_KEY, database credentials and backup-volume encryption recovery keys from an independent secret manager. `.env`/keys are deliberately not in the backup/Git; losing APP_KEY can invalidate encrypted application values.
2. Verify the generation's manifest/hash/completion and all domain checksums. Rehearse with the supplied check command using a fresh `lpka_restore_...` database; an existing target is refused. Failure leaves isolated diagnostic artifacts, never a destructive retry against development.
3. Use the verified new database and isolated copied domain directories for a staged recovery deployment. Configure its **separate** DB/disk roots and credentials; do not point a rehearsal at live upload directories or globally substitute the inherited Laravel connection `name`. Restore all domain paths/version rows together, including unpublished and historical content. Regenerate caches/build assets from the matching release; install only the public-disk storage link, never private links.
4. Confirm migrations match the recovered release; rehearse any required **forward additive** migration on another recovery copy first. Never use `migrate:fresh`, truncate old data, overwrite prior versions, or use historical migration `down()` as data recovery.
5. Verify counts/relations, file-reference audit, private download denial, four-role isolation, confidential/AI boundaries, public publication state, login and authorized workflow operations on the isolated deployment. Disable outbound providers/schedulers until explicitly reviewed, especially pending email/integration jobs.
6. Institution/operator review authorizes any live cutover separately. Preserve the old database/files and record the chosen recovery point, lost-after-snapshot activity, operational checks and safe audit event. Production cutover was **not performed** here.

**R1–R5 integration review.** Existing feature suites remain authoritative and are rerun in SQLite plus isolated MySQL. R1 covers safe HTTPS external CTAs, forged/stale internal intake denial, channel flips preserving old drafts/files/revisions/approvals and knowledge freshness. R2 covers official settings, greeting/media publication, ORMAWA categories/CMS, one structure image with retained member records and bounded homepage ordering. R3 covers one-PDF LPJ and retained revisions/configured workflow, required SK ORMAWA/configured reviewers, distinct private official output versions/explicit current applicant release, and source-authorized administrative references. R4 covers WIB-to-UTC dates, leap/month/midnight/exclusive boundaries, scoped internal/public calendars and explicit attachment approval/revocation. R5 covers guest/auth one-PDF receipt/origins/contact/ORMAWA snapshots, code plus secret and rate/privacy controls, current recipient/rerouting/revocation, human completion, original-file archives and manual private-by-default Agenda linkage. Existing authorization/confidential/AI/audit tests cover direct IDs, mixed/inactive/revoked roles, comments/history/notifications/downloads and source-policy intersections. No alternate auth/submission/approval engine is introduced.

**Berita — verified behavior, real content unchanged.** Read-only preflight found two development post records and zero eligible public posts, including one future PUBLISHED date. The later check found one eligible post and one soft-deleted post; the publication date had naturally been reached, and the `posts` column/row hash still matched preflight. R6 did not publish or alter it. HTTP 200 with an empty list is not a publishing diagnosis by itself. New isolated CMS integration tests create a draft through the real administrator endpoint, check hidden detail/image, schedule it, check the unreached date, advance test time, verify public detail/escaped body/current thumbnail, three-item homepage selection, nine-row list pagination/category filter, then unpublish and confirm both detail/image access revoked while bytes remain. Other roles cannot publish through a directly granted capability. Real development posts are not fabricated or published to fill the site. Final navigation tests check ORMAWA/Agenda/news/services/portal/download/contact/letter destinations and deny unauthenticated operational archives; earlier four-role sidebar/discovery tests are retained.

**Tests and final checks.** Backup tests use isolated temporary roots (including their maintenance-state files) and fake dump/restore clients; ordinary tests never run a destructive database restore or toggle Herd's live maintenance files. They cover console boundary, path/public/root/alias/remote guards, actual OS permissions, domain/version coverage, credentials/partial/client failures, maintenance ownership, low space/overlap, concurrent changes, exact manifests/checksums, failed-run cleanup, safe retention, isolated restore verification/mismatch rejection, referenced/unreferenced/size/path audits, privacy/Git ignore and guarded schedule registration. Privacy assertions independently check each sentinel/identity/password-hash value, rather than relying on a combined negated expectation. The separately reported actual MySQL rehearsal uses the installed local clients and a new database.

**Final verification (Herd PHP 8.4.26, 9 October 2026).** SQLite `:memory:` remains unchanged; supplemental MySQL uses only `lpka_umtas_testing`, guarded by the actual selected database name before execution. Database/fake-storage suites and frontend build ran sequentially. A one-off PHPUnit memory limit of 512 MB was used as in R5. The final suite adds 60 R6 cases to the 767-test baseline; no valid earlier test was removed, skipped or weakened.

| Check | Final result |
| --- | --- |
| Focused R6: `php artisan test tests/Feature/RevisionV1/BackupTest.php tests/Feature/RevisionV1/FinalIntegrationTest.php --compact -d memory_limit=512M` | 60 passed, zero failed, 412 assertions; 26.458 seconds. |
| Full SQLite: `php artisan test -d memory_limit=512M` | 827 passed, zero failed, 4,919 assertions; 214.368 seconds. Includes all Phase 1–10 and R1–R6 regressions. |
| Isolated MySQL: `php artisan test tests/Feature/RevisionV1 --compact -d memory_limit=512M` | 380 passed, zero failed, 2,383 assertions; 176.792 seconds. Process-local MySQL/`lpka_umtas_testing` override; development was not targeted. |
| `php vendor/bin/pint --test` | Passed. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | Passed; zero errors. |
| `npm.cmd run build` | Passed; 22 modules, 5.46 seconds. Existing optional Fontaine/plugin-timing notices are non-blocking; no dependency added. The Windows shim runs the configured npm build script. |
| Actual MySQL backup/isolated restore | Verified: 55 tables, 282 rows, complete data/schema/FK checks, six file domains and the one existing media file. Final manifest verification also passed after the placeholder guard change. |
| `php artisan migrate:status` | All 30 migrations Ran; R5 remains batch 16. No R6 migration was needed or added. |
| `php artisan route:list` | 190 routes reviewed; zero backup HTTP routes. Revision internal resources retain authentication, verification, private response headers and policy/request/action checks. |
| `php artisan schedule:list` | No scheduled tasks with current disabled defaults; no OS task installed. |
| `php artisan lpka:files-audit` | Six domains; zero missing/invalid/wrong-size references. One unreferenced media file retained. |
| `git diff --check` and untracked-file whitespace checks | Passed after the documentation update. |
| Final Git/security review | `revision/v1`; 12 new files, 5 modified, none deleted, nothing staged. No tracked SQL/private PDF/credential/real `.env` artifact; no commit/push/merge. |

One preceding supplemental run reported an unexpected sanitized backup-operation error in the new placeholder-retention case: 379/380 passed, 2,381 assertions. It did not recur in the three isolated placeholder cases (3 passed/4 assertions), the complete MySQL backup subset (55 passed/342 assertions), or the final 380-case run above. The retention logic and assertions were unchanged during those follow-up runs. The original inner cause could not be established; this remains an observation to investigate if it recurs during operator QA. Temporary diagnostic instrumentation was removed from application code; it recorded only exception class/source basename/line, with no raw payload/credential logging or retry-based test bypass.

Final cleanup of six task-only files under `C:/Users/lenovo/AppData/Local/Temp` was rejected by automatic approval review (`blocked by policy`), including an attempt with explicitly verified literal file paths. The files remain outside Git and contain no embedded secrets: `lpka-r6-baseline.php`, `lpka-r6-preservation.php`, `lpka-r6-mysql-guard.php`, `lpka-r6-manifest-check.php`, `lpka-r6-routes.json`, `lpka-r6-error-class.json`. They may be removed manually by the operator after review. Protected backup generations, baseline reports and isolated restore evidence were deliberately retained.

**Manual browser QA REQUIRED — not claimed automated.** The R6 computer-use browser inventory returned `apps: []` and `browsers: []`; interactive browser/device QA could not run. Run the following checklist on `http://lpka-umtas.test` using institution-approved test accounts/content in an isolated environment, at desktop width and mobile 360/390 px, with keyboard-only navigation:

- Public: Beranda section order/empty states, Sambutan, UKM/Lembaga ORMAWA filters/detail/logo, four Profil pages/structure image, Bagian, internal/external Layanan notice and safe new-tab CTA, Agenda month/day/detail/approved PDF, Berita list/filter/page/detail/media, Kuesioner, Portal, Unduhan, Kontak and Login. Check all navigation links, focus order, menu toggle, headings/labels, readable contrast, horizontal overflow and downloads.
- Mahasiswa: login, email verification, logout and own dashboard/submissions; incomplete draft repair, LPJ one PDF without/with optional ORMAWA, SK required organization and configured applicant files, revision flow/history, released current SK download. Confirm another applicant's ID/private file/internal note/archive is denied.
- Super Admin: service channel/profile editor, official hero/greeting/structure/ORMAWA/news management, configured workflow verification, official completed SK upload/replacement/release, administrative/report archive discovery, internal Agenda/calendar/public PDF review and withdraw. Confirm malformed/stale/direct requests fail and retained versions remain.
- Guest/authenticated sender: configured Kirim Surat with each origin, email-only/phone-only, optional NIM, one-PDF validation, one-time receipt secret safely saved, valid/invalid Cek Status Surat and throttling. Confirm public responses contain no subject/contact/private note/recipient/PDF and legacy tracker cannot reveal correspondence.
- Kepala Bagian: own ordinary submissions/confidential division rules, own archive/internal Agenda, only explicitly assigned current letter; process/handle. Repeat foreign IDs/division filters, same-division colleague, reassign/revoke/change account division and stale notification/private download denial.
- Kepala LPKA: configured current approval step and ordinary institutional monitoring/report/archive scope, active internal Agenda, explicit current letter assignment/handling. Confirm no head ability to classify/route/complete letters or publish CMS material.
- Letter-to-Agenda: verify then explicitly open/save reviewed inactive INTERNAL form, repeat conversion, check no duplicate/PDF copy, publish the event and confirm public detail/calendar/homepage contain no source letter ID/link/private notes. Source access must still follow the current letter recipient policy.
- Operator: examine private backup ACLs, run file audit, observe a new backup and isolated restore report, confirm prior backup retained and source data unchanged, exercise failed/missing executable and low-space behavior on test roots. Actual scheduled success, production encrypted/off-site recovery and provider connectivity need deployment QA.

**Deployment limits and follow-up.** Local backup/restore, artifacts, checksums, ACLs, conservative retention, reference audit and scheduler registration are implemented; production automation, encrypted/off-site storage, alerting and live recovery cutover are **not configured**. Use BitLocker or an encrypted server volume/object storage with independently protected recovery keys, transport encryption, least-privilege operator accounts, tested off-site copies and monitored free space/backup age before institutional production use. No application encryption key-management protocol is invented. Large datasets may need a dedicated snapshot/backup service: the manifest reader is bounded at 16 MB and row verification retains per-row hashes in memory; timeout/disk reserve must be sized for real data.

No malware scanner is configured; extension/MIME/signature/container checks are content validation only. Institution deployment must select/configure a scanner/quarantine/scan-failure policy and operational monitoring before claiming antivirus protection. No unverifiable “scan passed” marker is emitted. No automatic orphan purge or lost receipt-secret recovery is added; future recovery must independently verify the sender/contact through an approved provider or institutional procedure, never tracking-code-only/PDF-public access. SMTP/WhatsApp/SSO/campus APIs/paid AI are not configured by R6; existing AI remains advisory and permission/confidentiality constrained. No real news/organization/person/event/letter is fabricated. Interactive browser/device QA remains an explicit manual acceptance item; rendered-view/HTTP tests do not certify visual usability. Possible separately requested Revision V2 work: verified contact recovery, reviewed orphan reconciliation, malware quarantine, encrypted/off-site monitoring and restore drills. Final UI/UX Polish remains a separate request and is not started.

Recommended review/commit after acceptance: `feat: complete revision v1 backup and final verification`. Stop after R6; no commit, merge, push or production release is authorized/performed by this delivery.

## Important Business Decisions

- LPJ uses ONE PDF containing its financial report, documentation, and appendices.
- LPJ is not limited to ORMAWA; individuals/committees and permitted student activity submitters use it. ORMAWA association is nullable; the acting applicant account remains accountable.
- SK Kepengurusan requires an ORMAWA association. Its final official output is distinct from applicant requirement files.
- Online letters use ONE generic public form. Senders do not choose internal letter category, recipient, division, or processing status. Super Admin classifies/disposes after receipt.
- Some services use EXTERNAL_LINK; only configured new intake follows that channel. Existing local records/versions/history remain intact.
- Public organizational structure uses one uploaded image; historical/current member data is preserved without destructive removal.
- Homepage has no large service catalogue. Sambutan appears below the hero; ORMAWA and public Agenda precede news/portal/footer.
- All sensitive documents remain private. Public event/content publication never publishes its source letter, submission, administrative archive, or report archive.
- Reuse the generic submission/workflow systems for LPJ/SK and shared submission/file/history primitives for correspondence. Letter handling is not a forced configurable approval sequence.
- Organization affiliation, a tracking receipt, service-channel choice, and archive indexing never grant additional private resource permissions.
- Final UI/UX redesign is postponed. No live API, SSO, WhatsApp, OCR, paid AI, or automatic extraction is necessary for Revision V1.

## Existing Components to Reuse

These names exist in the audited repository. Proposed revision tables/operations elsewhere in this document are plans, not implemented components.

| Existing component / tables | Verified responsibility and reuse boundary |
| --- | --- |
| `app/Models/User.php`, `Division.php`; `users`, `divisions`; `RolePermissionSeeder`, `DivisionSeeder` | Four-role/capability and active-division foundation; real IDs determine scope. |
| `ActiveUserProvider`, `EnsureAccountIsActive`, `UserPolicy`, `AppServiceProvider`, `FortifyServiceProvider` | Existing authentication, verification, account guards, Gates and rate-limit registration. No global admin bypass. |
| `ServiceType`, `ServiceRequirement`, `ServiceWorkflowStep`; corresponding tables | Division-driven definitions, requirement formats/size/order and configurable reviewer steps. |
| `ServiceTypeController`, `ServiceRequirementController`, `ServiceWorkflowStepController`; their Form Requests/Policies | Existing authorized service editor; extend configuration without replacing it. |
| `Submission`, `SubmissionFile`, `SubmissionHistory`, `SubmissionComment`, `SubmissionApproval`, `SubmissionRevisionRequirement` | Generic request root, private versioned inputs, immutable histories/decisions, comment visibility and selected-document revisions. |
| `CreateSubmissionAction`, `SubmitSubmissionAction`, `UploadSubmissionFileAction`, `UploadSubmissionRevisionAction` | Locked transactional creation/send/upload/revision and storage cleanup; preserve STANDARD behavior while adding explicitly validated profiles. |
| `VerifySubmissionAction`, `ApproveSubmissionStepAction`, `RequestSubmissionRevisionAction`, `RejectSubmissionAction`, `AdvanceSubmissionWorkflowAction`, `CompleteSubmissionAction` | Existing service workflow decisions; LPJ/SK reuse configured steps. Letter classification/disposition must not misuse approval records. |
| `RequirementUploadValidator`, `TrackingCodeGenerator`, `SubmissionAccessQuery`, `SubmissionPolicy`, `SubmissionFilePolicy`, `SubmissionCommentPolicy` | Validated inputs, unpredictable lookup codes, policy-equivalent scopes, owner/division/confidential access. Existing validator is MIME/container validation, not malware scanning. |
| `GuestSubmissionController`, `StoreSubmissionRequest`, `TrackGuestSubmissionRequest`, `PrivateSubmissionResponse` | Current guest identity/receipt/tracking and private headers; preserve the STANDARD schema, add narrower letter projection. |
| `SubmissionWorkflowNotifier`, `SubmissionWorkflowNotification`, `NotificationController`; `notifications` | Existing private database notifications. New letter notifications use safe identifiers/generic text and current authorization; never raw disposition notes. |
| `DashboardController`, `DashboardRequest`, `DashboardQuery` | Role-scoped queries/counts/pagination and common workflow access; revision panels must preserve their existing privacy behavior. |
| `PublicSiteSetting`, `Page`, `OrganizationMember`, `Post`, `PostCategory`, `Faq`, `QuickLink`, `Download`; public CMS tables | Reuse identity/hero/plain-text CMS/news/portal/public assets. An Ormawa news category is not an organization entity; posts are not Agenda events. |
| `PublicContentRegistry`, `PublicContentController`, `SavePublicContentRequest`, `SavePublicContentAction`, `PublicUploadValidator` | Fixed CMS sections, server permissions, validation and file cleanup; extend image fields/sections explicitly. |
| `PublicSiteQuery`, `PublicWebsiteController`, `PublicAssetController`; `routes/public-website.php`; public home/page/navigation/layout views | Bounded public queries and live publication checks; retain supported routes and escaped presentation. |
| `ReportType`, `ReportArchive`, `ReportArchiveFileVersion`; `SaveReportArchiveAction`, `ReportFileValidator`, `ArchiveQuery`, `ReportAccess`, archive Policies | Separate Phase 8 report domain. Reuse its patterns and PDF signature checks, not its tables/storage objects for every administrative file. |
| `ReportStatisticsQuery`, `ReportCsvExport` | Scoped non-identifying aggregates and safe exports; preserve date/decision/confidentiality rules and CSV formula protection. |
| `AuditRecorder`, `AuditQuery`, `AuditLog`; `audit_logs` | Registered safe events/allowlisted metadata and immutable administrative log. Extend explicit event/metadata allowlists; do not persist document contents or private notes. |
| `Questionnaire`, `Question`, `QuestionOption`, `QuestionnaireResponse`, `Answer`; `QuestionnairePolicy`, `QuestionnaireResultsQuery` | Preserve dynamic public/authenticated access, immutable responses and private results; no new revision questionnaire schema needed. |
| `IntegrationRegistry`, `IntegrationRunner`, `SubmissionEmailDispatcher`, `SendSubmissionEmail`, `IntegrationLogRecorder`, `ExternalIdentity` | Disabled/read-only provider foundations and safe queued applicant mail. Existing guest mail is not implemented; receipt recovery must not assume it. Preserve portable identity-key semantics. |
| `AiRegistry`, `AiAssistance`, `KnowledgeCatalog`, `KnowledgeSearch`, `SaveKnowledgeSourceAction`, `IndexKnowledgeSource`, `AiUsageLog` | Disabled-by-default bounded assistance and explicit public source eligibility. No new letters, notes, archives, or private Agenda indexing. PDF assistance remains unsupported. |
| `routes/web.php`, module route files, `routes/console.php`, `bootstrap/app.php`, `config/filesystems.php` | Existing module registration, CSRF/account middleware, CLI/scheduling entry point and isolated disks. |
| `tests/Feature/{Foundation,ServiceMaster,Submissions,Workflow,Dashboards,PublicWebsite,Questionnaires,Reporting,Integrations,Ai}` | Existing Pest regression suites; extend rather than disable or replace them. |

## Planned Database Changes

All names below are proposed new forward migration working names, without timestamps or files created in R0. Final filenames receive fresh timestamps at their implementation step; never edit the nineteen already-run migrations. Use portable Laravel schema definitions and enforce validated technical allowlists without introducing another MySQL-only collation.

| Step / proposed migration | Tables and proposed fields | Null/default and compatibility | Data risk / safeguards |
| --- | --- | --- | --- |
| R1 `add_revision_service_configuration` | `service_types`: `submission_method` varchar(20), `external_url` varchar(2048), `form_profile` varchar(30). `submissions`: immutable `submission_method` / `form_profile` snapshots. | Defaults INTERNAL / STANDARD; URL nullable. Old records need no guessed classification. Persist snapshots server-side on new rows. | Additive DDL can lock existing tables; test populated data and budget a maintenance window. Profile mutation is blocked when referenced; channel changes preserve existing internal workflows. |
| R2 `add_homepage_content_fields_to_public_site_settings` | Existing settings: `greeting_name` / `greeting_position` varchar(255), `greeting_content` text, `greeting_photo` / `greeting_photo_alt` varchar(255), `greeting_is_active` boolean; `structure_image` / `structure_image_alt` varchar(255). | Content/media fields nullable; greeting active false. Existing hero/contact fields unchanged; no new settings row is fabricated if absent. | No mandatory content backfill. Preserve current official values and all organization-member rows/media. Application upload/serving allowlists must change with the fields. |
| R2 `create_ormawas_table` | New `ormawas`: ID, name, abbreviation, unique slug, category, logo/alt, description, Instagram URL, active/order, timestamps; category/active/order index. | Optional description/abbreviation/logo/link nullable; active false, order zero; name/slug/category required. No invented records seeded. | Restrict later references; deactivation instead of deletion. Validate stable slugs before unique constraints; logo paths are server-owned. No user-membership relation implied. |
| R3 `add_activity_ormawa_fields_to_submissions` | Existing root: `ormawa_id` nullable FK, `activity_date` nullable date, `submitter_type` / `submitter_label` nullable varchar(30) / varchar(255) snapshots; index association/date for authorized archive filters. | Nullable for existing STANDARD rows and non-applicable services. New LPJ submit validation requires activity/submitter; ORMAWA optional for LPJ, required for SK. | Add FK only after ORMAWA exists; restrictive deletion. Do not retroactively infer associations/dates or edit historical division/confidentiality snapshots. |
| R3 `create_submission_output_files_table` | New `submission_output_files`: restrictive submission FK, nullable uploader FK, output code, official number/date, original/stored name/path, detected MIME/size, version/current, timestamps; unique owner/category/version, unique path and single-current invariant. | Required valid PDF metadata/version; number/date required for newly issued official SK. Deleted uploader becomes null; no existing input file is reclassified. | Creation is additive. Current-version uniqueness must work on SQLite/MySQL, tested using the existing nullable CASE-derived unique-index pattern or another proven portable equivalent. Never drop retained versions or copy an existing file to satisfy indexing. |
| R3 `create_administrative_document_entries_table` | New `administrative_document_entries`: submission FK, nullable input-file FK, nullable output-file FK, kind, optional document date, index state, creator/timestamps; unique target reference, type/date indexes. | Exactly ONE file target required, both targets must belong to the root; default active index state. Historical source fields remain authoritative. | Concrete restrictive FKs, portable XOR ownership validation/constraint, idempotent indexing. No unrestricted polymorphic path/ID, cascade to originals, or automatic bulk backfill. |
| R4 `create_agenda_tables` | New `agendas`: title/category/description, `starts_at` / `ends_at`, location, visibility, `is_active`, `attachment_is_public`, optional division/actor FKs, timestamps; visibility/active/start and division/start indexes. New `agenda_file_versions` with restrictive owner FK, nullable uploader, complete private file metadata, version/current and unique path/version/current constraints. | Required title/category/start; description/end/location/division/actors nullable as appropriate. Visibility INTERNAL, active/public-attachment approval false; file versions start current with validated metadata. No seeded events. | Validate paired temporal semantics and timezone conversion. Actor removal retains records; division/event deletion restricted while referenced. File replacement never overwrites bytes; publication is explicit and current-version-only. |
| R5 `create_correspondence_tables` | New `letter_details`: unique submission FK, sender origin/unit, nullable internal category, verified/processed timestamps, nullable routed division FK, required receipt-secret hash. New `letter_dispositions`: root/issuer/recipient FKs, role/division snapshots, protected note, handling/revocation timestamps; root/time/recipient/division indexes. | Existing submissions get NO detail/disposition rows. Category/routing/timestamps remain null until human actions. New letters require valid origin/unit/secret hash; recipient/target role required when disposing. | Only CORRESPONDENCE profile may own these records; metadata is relational, not arbitrary JSON. Row locking and a tested single-active-target invariant prevent concurrent routing grants. Preserve past dispositions/actors/history; no broad policy bypass. |
| R5 `link_agendas_to_correspondence` | Existing new `agendas`: nullable restrictive `source_submission_id` FK, unique when non-null. | Ordinary Agenda stays unlinked. Link only a valid correspondence root after administrator review. | Existing events unchanged. Unique FK prevents duplicate conversion; link never moves/copies/publishes source PDF or grants source access. |
| R6 backup foundation | No new database table initially. Protected backup manifest and controlled operational/audit events suffice. | No application content backfill or backup binary stored in DB/Git. | Add a backup-run table only if an approved monitoring requirement later needs persistent queryable state. Configuration/secret handling remains deployment-owned. |

The initial proposal therefore has seven new tables: `ormawas`, `submission_output_files`, `administrative_document_entries`, `agendas`, `agenda_file_versions`, `letter_details`, `letter_dispositions`. Three baseline tables receive planned additions: `service_types`, `submissions`, and `public_site_settings`. R5 later extends the R4-created `agendas` table with its source reference. Proposed names may be refined during implementation review; their responsibilities and preservation guarantees must remain clear.

Features requiring NO new table: hero changes, Sambutan, structure image, homepage ordering, navigation, service channel, LPJ root/files/revisions/workflow, SK root/requirements/workflow/association, classification codes, tracking code/status/history, letter-to-Agenda conversion, notifications/audit extension, backup manifest/scheduling, and existing reporting/questionnaires/integrations/AI regression coverage. Some require additive columns, validation or narrowly scoped behavior changes; “no new table” does not mean no implementation.

## Authorization Plan

Use active-account checks, verified internal routes, existing capability grants and new explicit resource policies/query scopes. The first implementation pass can reuse existing permissions plus domain-specific policy methods; R0 adds no roles/permissions. Examples: Super Admin + `manage-settings` for public settings/ORMAWA/Agenda; `manage-services` for channels/profiles; `verify-submission` for correspondence triage/authorized official outputs. Policy method names must not become permission shortcuts that skip resource scope.

| Actor | Public content / Agenda | LPJ/SK | Administrative archive | Correspondence |
| --- | --- | --- | --- | --- |
| Guest | Active published content and explicitly public Agenda/assets | No new assumed anonymous LPJ/SK privilege | Denied | One public form and secret-verified minimal tracking; no private download |
| Mahasiswa | Same public content; no internal Agenda by default | Own submissions and explicitly released own output; association grants no other ownership | Denied, including directly granted archive capabilities | Public intake/own permitted receipt information; no classification/disposition notes |
| Kepala Bagian | Public plus own-division internal Agenda | Existing division snapshot and confidential access rules, configured current-step authority | Own source-authorized division records only | Only current authorized recipient in matching active routed division; no complete inbox/cross-division grants |
| Kepala LPKA | Authorized institution/internal scope | Existing ordinary records/current configured head step; no confidential bypass | Institution scope AND underlying source authorization | Ordinary institution correspondence read; assigned handling only, no Super Admin classification/management assumption |
| Super Admin | Manage authorized content/ORMAWA/Agenda | Existing administrative step and ordinary authorized official output; no substitute head approval | Manage index with authorized source; no confidential source bypass | Ordinary intake classification/routing; sensitive service confidentiality still authoritative |

Archive access must intersect source-file authorization; Phase 8 broad archive visibility is not authority to read a confidential submission. Applicant document release does not turn the internal archive into a student feature. All lists, counts, filters, direct IDs, downloads, source links, exports, and notification opens must apply the same restrictions. Multiple-role accounts retain restrictive mahasiswa/head precedence; a generic directly granted permission does not remove ownership/division checks.

Correspondence routing requires a narrowly defined policy/query branch because its historical intake division is not its current receiver. Do not mutate normal submissions' division snapshots or alter their approval authority to solve inbox routing. Register one active routed recipient, recheck current account role/division/capability on every read/handle/file request, and revoke prior recipient access on rerouting. Unauthorized history/notes never enter applicant/public projections.

## File Storage Plan

| Domain | Existing/proposed disk and root | Serving rule |
| --- | --- | --- |
| LPJ/SK applicant inputs and letters | Existing `submissions`, `storage/app/private` | Existing authorized input-file route/policy; ONE current PDF category for LPJ/letters; all prior versions retained. |
| Official SK outputs | Reuse `submissions` disk with a separate generated output namespace | New explicit output policy/download handler; no requirement-ID masquerading or public URL. |
| Institutional report archives | Existing `report_archives`, `storage/app/report-archives-private` | Unchanged Phase 8 private/versioned policies. |
| Hero/Sambutan/structure/ORMAWA logos | Existing `public_media`, `storage/app/public-media` | Validated image, randomized path, eligible owner resolved by an allowlisted controller; no SVG/arbitrary path. |
| Public downloads | Existing `public_downloads`, `storage/app/public-downloads` | Existing publication-checked route; never holds private archive/letter bytes. |
| Agenda attachments | Proposed isolated private `agenda_attachments`, `storage/app/agenda-private`, serve false | Policy/explicit publication checked for every version; source letter never inherits public visibility. |

Validate original extension, detected bytes/MIME, positive bounded size, PDF signature, filename length, category and ownership. Reuse `ReportFileValidator`'s existing PDF validation where applicable rather than introducing a weaker public PDF validator. Keep the existing 20 MB validator ceiling; LPJ/letter requirements may configure a lower approved limit. No malware scan is currently installed; do not describe MIME/signature checks as one. Preserve full private file metadata, randomized names, retention, safe attachment headers, no-store/nosniff, transactional locks and cleanup of newly written bytes on ordinary database failure.

Deployment finding: the `submissions` disk sets `serve=false`, but the existing `local` disk aliases the same `storage/app/private` root and sets `serve=true`. This is not proof of an unauthenticated leak; signed routes/server configuration matter. Review generated local temporary URLs and web-server exposure before rollout, and test that no new feature can mint a generic served URL for private objects. New Agenda/backup roots must be isolated from served roots. Any later legacy-root relocation needs its own copy/verify/path-migration runbook and must not be performed implicitly in R0/R1.

Do not remove previous image versions/unused files destructively during this revision. Existing CMS replacements leave old randomized objects; backup/retention policy must account for them. Database and filesystem operations are not crash-atomic; operational orphan reconciliation and retention require separate defined procedures.

## Archive Strategy

Maintain three distinct concepts: official uploaded institutional reports (`ReportArchive`), generated aggregate reports (`ReportStatisticsQuery`), and administrative document references (`administrative_document_entries`). Public downloads remain a fourth, deliberately published domain.

Reference input/output versions without copying bytes or creating public redirects. Derive activity/ORMAWA/submitter/current status from `Submission` and revision metadata; expose year/type/ORMAWA/activity/submitter/status filters only inside authorized internal scopes. Unknown historical activity/date/association remains unknown, not manufactured. Letter current routing and submission historical reporting division are explicitly different concepts.

Lists/search summaries must not leak rows whose file policy denies access. Retain prior referenced versions and audit index/official-output changes with IDs, controlled kinds and safe metadata. Deactivate instead of deleting institutional records. Use pagination/eager loading and bounded filters. No public global document search, bulk historical reclassification, or AI archive indexing is included.

## Backup Strategy

### Environment findings

All configured application file domains currently use local roots. An S3 configuration template exists but is not evidence of an operational bucket/off-site account. `routes/console.php` contains only the example command; `php artisan schedule:list` reports no scheduled tasks. No backup/calendar package is declared in project dependencies. Symfony Process and Laravel Storage/cache/Artisan are already installed. `mysqldump`, `mysql`, `mariadb-dump`, and `7z` were not discoverable on the inspected PATH; this does not prove they are absent elsewhere on the machine. R6 must use an operator-configured verified absolute dump executable, not silently assume/install a cloud provider.

### Proposed operation

Build a CLI-only Artisan backup operation with fixed allowlisted source roots and structured process arguments. Back up the MySQL database, all authoritative private/public files (including retained versions), and a protected manifest containing application commit, migration list, timestamps, relative disk mappings, counts and streamed checksums. Include `storage/app/private`, `report-archives-private`, `public-media`, `public-downloads`, `public`, and future Agenda roots. Deduplicate the shared local/submission root; do not follow arbitrary symlinks, include the backup destination in itself, or accept public request paths/commands.

Use a consistent database dump after verifying engines, privileges, client/server compatibility, and stored program/trigger needs. MySQL's `--single-transaction` consistency applies to transactional tables, and concurrent DDL must be avoided. On Windows use the client's `--result-file` or byte-safe process output rather than PowerShell text redirection, which can change dump encoding. These constraints follow the [official MySQL 8 backup documentation](https://dev.mysql.com/doc/refman/8.0/en/mysqldump.html). Database consistency alone does not make a simultaneous filesystem copy consistent: pause uploads/metadata writes and relevant workers, or use a tested coordinated snapshot method covering both.

Use a protected destination outside the repository and every served storage root, ideally another protected volume. Build into a temporary directory, verify dump/process exit/checksums/free space, then mark complete atomically. Incomplete backups cannot count as successful or trigger deletion of the last good backup. Never commit backups or expose a backup download/web shell. Keep database passwords out of command arguments, logs, manifests and process errors; use a tightly protected credential mechanism. Protect APP_KEY/production secrets in a separate operator-controlled encrypted recovery escrow; a code-only Git copy cannot recover them.

Schedule through Laravel after explicit operator configuration, with overlap protection and a shared single-server lock where needed. The deployment still needs an OS scheduler/service; Windows Task Scheduler or a production cron/service is not installed/configured by R0. These mechanisms are described in [Laravel scheduling documentation](https://laravel.com/framework/docs/13.x/scheduling). Keep the operational timezone/cadence explicit and separate from historical database timestamps.

Off-site encrypted replication, credentials, encryption-key custody, retention, storage capacity, alerts, RPO/RTO and restore destination are institution/deployment decisions. A same-disk ZIP is not disaster recovery. R6 should fail safely when prerequisites are missing, provide a tested restore runbook into an isolated database/storage target, and verify preserved FKs, file counts/hashes, histories and authorized downloads. Restore must never default to overwriting development/production. No off-site provider or successful backup/restore is claimed here.

## Security Considerations

1. Treat profile/channel/ORMAWA/recipient/category/visibility as validated server-owned rules. Counter mass assignment, route-ID tampering and stale transitions at both request and Action layers.
2. Do not reduce the STANDARD guest identity requirements to accommodate letters. Use the approved correspondence profile and its independent verifier/response allowlist. Public contacts/letter metadata/private notes never enter search indexes, AI context, public Agenda, logs or URLs.
3. External service URLs are administrative links, not trusted API endpoints or locally completed applications. Do not introduce SSRF via fetching previews or accepting request-supplied redirect destinations.
4. Recipient disposition is an explicit revocable grant within the correct active division, not a new division role or institution-wide head privilege. Test mixed roles and all file/history/comment/notification access paths.
5. Public images/Agenda attachments require live publication checks. Linking internal data or hiding a button is not authorization. Signed generic storage URLs must not bypass owner policies.
6. Audit metadata allowlists need explicit new event/kind/status registrations. Keep letter notes in protected business records and minimal generic notification payloads. Preserve immutable history/approval/audit semantics and avoid logging receipt secrets or raw uploads/provider errors.
7. AI remains assistive/disabled by default. Do not index private revision data or require PDF extraction, tool calls, classification, disposition, approval, or automated Agenda creation from AI. Existing external integrations cannot confer roles or mutate workflows.
8. Use CSRF, bounded public creation/tracking attempts, request/file limits, uniform verification errors and appropriate abuse controls. CAPTCHA/verified contact recovery can be added only after an actual deployment decision; do not assume configured SMS/email.
9. Backups contain the most sensitive dataset. Require filesystem ACLs/encryption where deployed, independent recovery keys, safe paths/process execution, protected retention and tested restoration.

## Architecture Conflicts and Assumptions

| Finding | Resolution / assumption for the revision |
| --- | --- |
| Old homepage/PRD shows a large service catalogue, division blocks and downloads; new request specifies different order. | R2 changes only functional homepage composition; dedicated service/division/download pages and links remain. Original historical phase documentation is retained. |
| Public structure is a relational tree today. | Stop public tree rendering in R2, use one settings image, preserve old rows/relationships/media; do not confuse display structure with account roles. |
| No ORMAWA entity; only a news category named Ormawa. | Add one real master, no account/membership redesign. Public logos/text require official supplied content. |
| Submissions lack activity date, organization association and submitter label/type. | Add sparse typed relational columns, preserving unknown legacy values; no unstructured metadata JSON or LPJ root table. |
| Staff SK output is not an applicant requirement upload. | A small separate output version table/policy is justified; reference it in the archive without duplicating its bytes. Official SK content/signature authority remains institutional. |
| Phase 8 reports require report type/year/period and separate files; administrative discovery needs submission references. | Separate reference index, unchanged report domain; no forced copying or relaxing confidential source policy. |
| Current guest fields/workflow/tracking do not match simple correspondence. | Shared submission root plus profile-specific request/lifecycle/details; leave STANDARD identity and approval rules intact. Intake division must be explicitly configured. |
| Division snapshot supports historical reports, but disposition receiver can change. | Preserve intake snapshot; current letter routing has a separate scoped field/grant and policy/query branch. Do not grant access by old intake division alone. |
| Phone-only sender has no existing verified notification/recovery integration. | Use a separate high-entropy hashed receipt secret; no automatic SMS/guest email or lost-secret recovery is assumed. |
| No event/calendar infrastructure; published news is not dated private scheduling. | New Agenda schema, native bounded month grid; UTC storage/Asia/Jakarta UI; no calendar dependency or recurring-event assumption. |
| INTERNAL Agenda audience/ORMAWA acting eligibility/multiple disposition recipients are not fully specified. | Least privilege: internal staff scope only, account-owned LPJ/SK submissions, one active recipient, no organization membership access. Broader rules require review before the relevant implementation. |
| Existing workflows automatically complete at their final approval. | SK output attachment follows authorized completion without inventing another approval/signature step. Letter receipt/handling uses its own bounded lifecycle, not that automatic approval completion. |
| Backup infrastructure and external providers are not established. | Manual recoverable backup before R1; protected local CLI foundation in R6, deployment/off-site/restore decisions explicit; no cloud or live provider assumed. |

## Testing Strategy

R0 is documentation-only: no new application tests or full test/build rerun is required to validate unchanged production code. Confirm branch, clean starting baseline, migration ledger, scheduler/dependency findings, document completeness and final documentation diff/whitespace. Do not label the recorded Phase 10 totals as a fresh R0 test result.

For each implementation step, add meaningful Pest feature/security and populated migration tests using the existing stack. Keep SQLite `:memory:` as configured; supplement with a separate MySQL test database for FKs/generated uniqueness/DDL/backfills/locking. Never target development data with `RefreshDatabase`. Run database-dependent suites sequentially unless fake-storage roots are deliberately isolated; they currently share local directories.

| Step | Required additional coverage |
| --- | --- |
| R1 | Legacy channel defaults, safe channel flips with historical internal drafts/revisions, external link validation/CTAs, forged direct intake/configuration overrides, service knowledge freshness. Profiles/snapshots/freeze wait for their R3/R5 consumers under the R1 scope refinement. |
| R2 | Official settings preservation, greeting visibility, one structure image and retained tree rows, active ORMAWA category/detail/order, unauthorized management, image MIME/size/publication/XSS and file cleanup, homepage/nav empty states. |
| R3 | LPJ optional ORMAWA and all submitter cases, single required PDF/no extra categories, draft/send validation, SK association/configured steps, retained revisions/official output versions, archive reference integrity/idempotency/filtering, policy intersection/confidential non-disclosure/no byte copy. |
| R4 | PUBLIC/INTERNAL list/calendar/detail/file boundaries, own division versus institution events, inactive/revoked role checks, month/timezone/overlap/end-date limits, publication change and file replacement rollback. |
| R5 | One form/contact alternatives/one PDF, category/recipient/path injection, tracking uniqueness/entropy/secret/uniform errors/throttles, legacy tracker denial, internal lifecycle/history, current target/division/revocation parity across all access paths, manual Agenda review/default privacy/idempotency/source non-disclosure. |
| R6 | Backup configuration/path/credentials/process failure/low-space/overlap/partial output handling, manifest/checksum/root coverage and no recursive destination capture, retained last good backup, isolated actual restore, navigation and all Phase 1–10 regressions/security checks. |

Before declaring any implementation step complete, run appropriate new migrations on a protected backed-up development state, `php vendor/bin/pint --test`, `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress`, `php artisan test`, `npm.cmd run build` (same npm build script on Windows), `git diff --check`, and `git status`. Preserve all tests and analysis rules; no external paid call is needed. Conduct focused browser/device accessibility/usability review when new interfaces are implemented; do not spend that work on final branding redesign.

## Migration Safety

1. Confirm `revision/v1` and inspect the working tree before each step. Never checkout/commit/merge/push to main, rewrite history, or silently overwrite unrelated edits. No automatic commit/push is required.
2. Never run `php artisan migrate:fresh`, truncate/reset a database, edit an already-run migration, or destroy historical submissions/audits/archive/CMS/organization data.
3. Take and verify a database plus all-file-version backup before schema work; test restoring it to a separately named target. This is an operator prerequisite, not permission to run backups/restores during R0.
4. Add columns with legacy-safe defaults/nulls before enforcing new-profile validation. Preserve IDs, source file paths, current-version markers, division/confidentiality snapshots, document numbers, answers, and exact external identity keys.
5. Plan dependencies explicitly: ORMAWA before association FKs; outputs before reference indexes; Agenda before letter conversion; source eligibility/policy before serving any new file. Add targeted indexes and restrictive FKs after checking prospective violations.
6. Avoid guessed historical data backfills. Any later approved backfill uses bounded batches, validation, idempotency/checkpoints and resumable forward corrections, with before/after counts and checksums of old fields/bytes.
7. MySQL DDL can commit independently of an application transaction and lock tables. Test partial-failure recovery on a restored populated database, pause relevant writes for rollout, and do not promise transaction-only schema rollback.
8. Roll back application feature availability first if needed. Once new records/files exist, favor a corrective forward migration; do not drop populated revision tables/columns to recover deployment. Preserve Phase 9's intentionally forward-only identity upgrade.
9. Do not change `.env` secrets, globally retime stored timestamps, generate public storage links for private roots, or infer off-site credentials. Backups/secrets stay outside Git and served paths.

## Revision Status

| Step | Status | Meaning |
| --- | --- | --- |
| R0 | COMPLETE | Repository audit and this specification only. |
| R1 | COMPLETE | Configurable channels, safe external links/intake checks, additive migration and verified regressions. Profiles/snapshots deliberately deferred to R3/R5. |
| R2 | COMPLETE | Configurable homepage/greeting, active ORMAWA directory/CMS, one public structure image, additive migrations and passing regressions. Interactive browser/device review remains unavailable. |
| R3 | COMPLETE | LPJ one PDF/optional ORMAWA, configured SK workflow, private issued versions/explicit release, internal source-reference archive, preserved migration data and passing SQLite/MySQL regressions. Browser/device review remains unavailable. |
| R4 | COMPLETE | PUBLIC/INTERNAL Agenda CRUD, scoped monthly calendars, private retained PDFs/explicit publication, homepage/navigation/audit and preserved additive rollout; all SQLite/MySQL and quality checks passed. Browser/device review remains unavailable. |
| R5 | COMPLETE | One public PDF intake, secret-verified tracking, scoped human verification/disposition/handling/completion, original-file administrative archive, reviewed private-by-default Agenda linkage; preserved additive migration rollout and passing SQLite/MySQL/quality checks. |
| R6 | TECHNICALLY COMPLETE / MANUAL QA PENDING | Protected CLI database/all-upload backup, verified isolated restore, conservative retention, guarded scheduler foundation, read-only reference audit and passing final SQLite/MySQL/quality/build checks. Browser/device acceptance and production encrypted/off-site/scheduled operation remain pending. |

R0 changed only `docs/REVISION_V1.md`; it made no application/schema change. R1–R6 were separately requested and delivered as recorded above, preserving previous phase histories and business rules. Revision V1 functional implementation is technically complete with the explicit manual QA condition. Next, review the R6 working tree and run the desktop/mobile/role/operator checklist; configure approved correspondence intake, secure backup encryption/off-site/automation, scanning and recovery operations before institutional production use. Track verified usability defects and the non-reproduced test observation for separately requested follow-up. Stop after R6. Revision V2 and Final UI/UX Polish were not started. Proposed commit: `feat: complete revision v1 backup and final verification`. No commit/push/merge or production release is performed.
