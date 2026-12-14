# Public Ajukan Layanan — redesign and CMS hero

Implemented on 20 October 2026, continuing the existing dirty `qa/v1` working tree. Scope is the public service catalogue, its detail-page LPJ guidance and the existing public CMS. Existing services, users, permissions, workflows, approvals and submissions are preserved. No commit, push or merge is performed.

## Interface and data

`/layanan` now has a navy/white/pastel composition with gold accents, a two-column hero, an integrated curved photo frame, a floating information panel and an original local SVG fallback. The official shared header/logo remains unchanged. No generated or fictional photograph, service, statistic or content record is inserted. A new reference image was not present in the task message; the attached written specification guides this composition.

Cards use actual public/active services and active owning divisions, real required-document counts, login/guest/external information and the existing intake-readiness service. The responsive grid has four columns on large screens, two on tablets and one on phones. No dashboard redesign is included.

GET filters use active division codes from the database, plus institution-level LPKA (null division) and Semua. Validated search matches name, code or description. Pagination retains search/division filters. Without JavaScript the form submits normally. JavaScript refreshes results with an abortable same-origin GET, updates filter state and browser history, supports Back/Forward, shows loading and falls back to ordinary navigation on failure. Empty results have an illustration and reset link.

Existing named routes remain authoritative. Correspondence uses its actual profile and the existing Kirim Surat route; its name need not contain “surat”. External links retain their exact configured URL/CTA and `noopener noreferrer`. Ordinary services lead to their own requirements/detail page and existing authenticated intake; authentication retains the intended destination.

LPJ-profile services and configured/historical Proposal–LPJ targets show “Buka proposal saya” in the catalogue and detail page. No independent LPJ intake CTA is offered there. Existing server-side proposal/LPJ checks remain unchanged. H+7 still uses the administrator-verified actual end date, the configured day count and the inclusive 23:59:59 WIB deadline; late uploads remain accepted and marked by the existing domain.

Hero/media entrance, staggered card entrance, hover, filters, loading and geometric motion are attached to rendered elements. CSS honors `prefers-reduced-motion`; core content and forms remain usable without animation or JavaScript. Long names wrap and controls/grids use bounded responsive widths.

## CMS use

Super Admin → Administrasi → Website Publik → **Pengaturan Halaman Ajukan Layanan** → Edit.

This is a section of the existing `PublicContentRegistry`, controller, Form Request, upload action, audit and public-media disk. It edits only dedicated attributes on the existing `institution` settings row, rather than creating a second CMS or changing homepage hero fields.

- Upload/replace an approved JPG/JPEG, PNG or WebP up to 4 MB; alt text is required on upload.
- Preview the selected image before saving. Horizontal/vertical sliders (0–100%) set `object-position`; the shade slider accepts 0–70%, default 30%.
- The CSS navy gradient applies over the displayed image without modifying original bytes. Desktop and mobile share the configured focal position with responsive crops.
- Select removal and save to return to the SVG fallback. Previous bytes are retained by the existing media-retention behavior.
- Saving publishes this dedicated public hero. Invalid/missing stored references also fall back to the illustration; the image route fails closed.

The section reuses the existing Super Admin + `manage-settings` gate, auth/verified middleware, CSRF, file MIME/content/extension validation and randomized storage names. No new permission is added. Public images are served through the existing validated media controller with `nosniff`; admin previews remain authorized/private. Client preview is a convenience; server validation remains mandatory. Temporary object URLs are revoked when replaced or leaving the page.

## Schema and preservation

Additive migration: `2026_10_20_000003_add_service_portal_hero_to_public_site_settings.php`. It adds nullable image/alt fields and three integer display controls (x=50, y=50, shade=30). No service table or historical migration is altered.

The migration succeeded on development MySQL after verifying Laravel `local`, MySQL, loopback host and actual selected database `lpka_umtas`. Only this migration path was run. Before/after row hashes matched for thirteen service/workflow/user/access/submission/audit tables and every pre-existing CMS column. No service/configuration row was edited. The guarded helper is outside Git at `%TEMP%/lpka-service-portal-migrate.php`.

`BackupFileReferences` includes the new image only when its column exists, retaining compatibility with older backup schemas. Existing `PublicMedia` recovery discovers the image through registry fields and does not treat a currently referenced hero as unassigned.

## Verification

Final results on 20 October 2026. Feature tests run against isolated SQLite with fake storage; no working submissions or test users are created.

| Check | Final result |
| --- | --- |
| Public website, public page design, V2 public services, Proposal–LPJ and backup feature selection | **PASS: 203 tests, 1,529 assertions, 59.146 seconds**, zero failures/errors |
| New portal feature file (also included above) | PASS: 10 cases covering real counts/search/scope/pagination, routes/login destinations, LPJ guidance, hero upload/replace/remove, validation and role denial |
| All JavaScript tests (`node --test tests/Frontend/*.mjs`) | **PASS: 46 tests**, zero failures/skips; five new cases exercise filters/history/fallback, Enter retaining division and live preview/object-URL cleanup |
| `php vendor/bin/pint --test` | PASS |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS, zero errors, no new ignore/baseline |
| `npm.cmd run build` | PASS: 31 modules, 4.67 seconds; existing optional Fontaine notice is nonblocking |
| Guarded development MySQL migration | PASS; only the new CMS migration ran, with old values preserved as described above |
| Actual local `GET http://lpka-umtas.test/layanan` | HTTP 200, six cards from current database data, valid heading and SVG fallback |
| `git diff --check` | PASS |

The initial run exposed a Blade compiler interaction between an inline `@php(...)` and a later block; explicit block syntax fixed it. Two new fixtures were corrected to use unique requirement codes and an active division for the division head. The next run identified the existing unready-LPJ notice being omitted by the new guidance branch; that notice is now retained alongside proposal guidance. The final entire relevant selection passed above. Existing assertions were preserved; no test was removed, disabled or skipped. PHPStan's list return-type finding was fixed with explicit sequential array keys.

Protected test/build output is outside Git at `%TEMP%/lpka-service-portal-*.log`. The final selection is relevant regression coverage, not a claim that the entire application suite or interactive visual QA was run for this task.

## Files

Created: `ServiceCatalogueRequest.php`, the additive CMS migration, `service-portal.css`, `service-portal.js`, `components/service-portal-art.blade.php`, `public-content/services-preview.blade.php`, `ServicePortalTest.php`, `ServicePortalTest.mjs`, this document.

Modified: `PublicWebsiteController`, `PublicAssetController`, `PublicContentController`, `SavePublicContentRequest`, `SavePublicContentAction`, `PublicSiteSetting`, `PublicContentRegistry`, `PublicSiteQuery`, `BackupFileReferences`, `AuditRecorder`, `routes/public-website.php`, `public/services.blade.php`, `public/service.blade.php`, `public-content/form.blade.php`, and CSS/JS entrypoints. No seeder, dependency or role/permission is added.

## Manual QA and limitations

The browser inventory returned no available app/browser sessions. Interactive visual QA is pending; no screenshot or device verification is claimed. Check the following with approved nonconfidential data:

- Desktop, tablet, 320/375px mobile: header/logo, hero/photo crop, text, card grid, filter wrapping, pagination and absence of horizontal scrolling.
- Keyboard navigation, visible focus, screen-reader result/loading announcements, and reduced-motion preference.
- Search plus division filters, page two, Back/Forward, failed network and JavaScript-disabled behavior.
- CMS upload/replace/remove, alt text, focal sliders and shade 0/30/70; confirm the actual photograph's faces stay visible at mobile and desktop widths.
- Proposal, counseling, external form and correspondence destinations; guest login and return to the selected service; LPJ via an eligible original proposal.

A real approved hero photo must be uploaded by LPKA; none is fabricated. Deployment PHP/web-server request limits must permit the application’s 4 MB image limit. Image validation is not a malware scan. Final institutional use should follow manual visual QA.
