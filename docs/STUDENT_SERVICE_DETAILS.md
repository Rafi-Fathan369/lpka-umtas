# Student service cards, shared images and dashboard details

> Keputusan terbaru memulihkan dua metode pengajuan. Lihat [DUAL_SERVICE_METHODS.md](DUAL_SERVICE_METHODS.md); batasan penghentian di bawah menjadi catatan historis.

This refinement supersedes the original icon cards and inline requirements described in `STUDENT_ACHIEVEMENT_DASHBOARD.md`. Scope is the existing student catalogue, dashboard service preview, shared media binding and a read-only service detail page. No business submission engine, catalogue database, dependency, migration, seeder, role or permission grant is added. No commit, push or merge is performed.

## Root causes

The former full-catalogue card rendered its title as plain text. Its only possible link was the external form action, and services without a usable URL had neither a card link nor a detail action. No student service-detail route/view existed. This coupled information access to form availability.

The former card selected a small category icon and never invoked the public catalogue's `service-media` component. It therefore did not read the actual per-service photo fields at all.

A guarded read-only audit of local development MySQL additionally confirmed that the four currently published student-catalogue records have no `photo_path` or `external_url` values. Their missing-form status is real configuration, not a lost URL mapping. Their stored submission method is still INTERNAL; this task preserves those master records and does not use that field to revive internal intake.

## Routes and navigation

| Name | Read-only path | Purpose |
| --- | --- | --- |
| `student-services.index` | `/dashboard/layanan-lpka` | Existing searched/paginated student catalogue. |
| `student-services.show` | `/dashboard/layanan-lpka/{slug}` | New detail for the selected published service. |

Ajukan Layanan, the sidebar and Lihat Semua Layanan retain the existing index destination. Each card is now one semantic anchor wrapping the media and content, including the visible **Lihat Detail** action. It works without custom click handlers, supports keyboard activation and has no nested anchors/buttons. Every visible card opens its own dashboard detail regardless of form availability.

Both routes retain authentication, verified-email middleware, `PrivateSubmissionResponse` and the existing student-service policy ability. `StudentServiceShowRequest` inherits the same authorization without applying catalogue search validation to a resource detail. The detail query uses the same active/nonarchived/public/active-division scope and existing achievement-register exclusion as the student list. Guessed hidden/inactive/archived service slugs return 404; unauthorized roles/accounts fail the existing policy. The Layanan LPKA sidebar item remains active on detail pages.

## Shared content and images

`PublicSiteQuery::studentService()` reads the existing `ServiceType` and eagerly loaded division/requirements. The detail displays the same stored name, public description, division and full requirement fields: name, description, required/optional flag, extensions and size. It never exposes workflow instructions, applicant records, histories or private documents.

The catalogue and detail reuse **`x-service-media`**, exactly as the public catalogue/detail do. It reads `photo_path`, `photo_alt`, `photo_x`, `photo_y` and `photo_shade` through the existing **PublicMedia** validator and **`public.image`** service route. No media is copied or independently configured. Admin photo replacement therefore updates the public and student rendering together, including alt text and crop coordinates. The media endpoint's existing no-cache behavior serves the current file at that service URL. Card images retain lazy loading and alt text; the larger detail image uses the existing hero behavior.

When the stored reference is absent, invalid or points to a missing file, the existing public `service-visual-art` SVG provides the same fallback. No new photograph, stock image, fake image URL or invented content is introduced. A real photograph can only be displayed once an administrator uploads it through the existing photo editor.

There is no separate service-owned supporting-download or CMS procedure field/relation in the inspected schema. The detail shows all actual requirement descriptions and file rules; it does not guess associations to global downloads or expose submission/report files. When a valid external form exists, short generic external-form instructions match that mechanism. No historical approval workflow is presented as a new student intake procedure.

## Form availability and presentation

The card's action always opens information first. **Buka Formulir** is displayed on the detail only when the existing `externalSubmissionUrl()` returns a usable configured URL. It points directly to that URL with `_blank` and `noopener noreferrer`, appends no profile/request data and has no homepage redirect intermediary. The established HTTPS validation remains unchanged. A missing or rejected URL displays **Formulir belum tersedia.** while the card/detail remain accessible. **Kembali ke Layanan** returns to the authenticated list.

The previous requirements and form controls are removed from cards. Media now leads the hierarchy, followed by division, title, short description and detail action. White cards use restrained borders/radii, subtle hover lift and image zoom, and a visible parent focus outline. Three/two/one-column layouts, long-name wrapping, object-fit/crop, mobile detail stacking and reduced-motion overrides are scoped to student service views. Prestasi, ranking, other-role dashboards and public catalogue design are unchanged.

## Actual development configuration

The audit reads existing records; it does not seed or modify them.

| Code / service | Stored photo | External form URL | Requirements |
| --- | --- | --- | --- |
| P2MW | Not configured; shared fallback shown | Not configured | 2 |
| PKM | Not configured; shared fallback shown | Not configured | 2 |
| SK_ORMAWA / SK Kepengurusan ORMAWA | Not configured; shared fallback shown | Not configured | 1 |
| SURAT / Surat | Not configured; shared fallback shown | Not configured | 1 |

Supplying authentic service photographs and official external-form configuration remains an administrator task. No URL or image was fabricated to make these rows appear configured. Proposal/LPJ internal mutations remain disabled, and Prestasi retains its separate existing Laravel form and verification.

## File inventory

Created:

- `app/Http/Requests/StudentServiceShowRequest.php`
- `resources/views/dashboards/student-service-detail.blade.php`
- `tests/Feature/Dashboards/StudentServiceDetailTest.php`
- `docs/STUDENT_SERVICE_DETAILS.md`

Modified:

- `app/Http/Controllers/StudentServiceController.php`
- `app/Services/PublicWebsite/PublicSiteQuery.php`
- `routes/web.php`
- `resources/views/components/student-service-card.blade.php`
- `resources/css/student-achievements.css`
- `tests/Feature/Dashboards/StudentServiceAccessTest.php`
- `docs/STUDENT_ACHIEVEMENT_DASHBOARD.md`

The public media resolver/component/controller and master data models are reused unchanged. Existing worktree changes outside this task are retained.

## Verification

Final checks on 24 October 2026 used Herd PHP 8.4, a 512 MB test limit and sequential database suites. The working development database was not reset or migrated.

| Check | Result |
| --- | --- |
| Focused SQLite regressions | PASS: 218 tests, 2,243 assertions, 148.066 seconds. Dashboards, dashboard desktop/mobile response checks, public catalogue/photos, retired Proposal endpoints, achievement points and recovery. |
| Guarded isolated MySQL regressions | PASS: 102 tests, 874 assertions, 125.672 seconds. Student catalogue/detail/dashboard, public catalogue/photos and retired Proposal endpoints. Configured and actual target were checked as `lpka_umtas_testing` before tests. |
| JavaScript tests | PASS: all 84 tests, zero failures or skips. |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS, zero errors. |
| `npm.cmd run build` | PASS, 6.90 seconds. Existing optional Fontaine/plugin timing notices are non-blocking. |
| Route registration | PASS: 255 routes, zero duplicate names. Both student service routes require authentication, verified email and private response middleware. |
| Data preservation | PASS: row counts and hashes of all 19 audited development business/configuration tables remain unchanged. |
| `git diff --check` and new-file checks | PASS: no diff whitespace errors; task files have no UTF-8 BOM or trailing whitespace. |

The new `StudentServiceDetailTest` adds 14 cases covering all four named card destinations, one semantic link per card, dashboard layout/active navigation, missing forms, actual administrator photo upload/replacement, shared resolver/fallbacks, current descriptions/requirements, safe external links, escaped content, hidden-service denial and forged query parameters. Existing access tests now check detail-first navigation while preserving role/account denials and historical submission assertions. No relevant test failed, was skipped or was disabled. These are scoped regressions, not a claim that the entire Laravel suite was rerun.

Browser automation reported no available apps or browsers. Interactive desktop/mobile visual QA remains pending; rendered response checks and responsive CSS do not replace it. The full file inventory above distinguishes this task from the pre-existing dirty worktree, which remains unstaged and preserved.

## Manual review

- Check 360/390 px mobile, tablet and desktop grids and long names without horizontal overflow.
- Use Tab/Enter to open any card; verify image/title/detail action are within one link, with a visible focus outline.
- Confirm the correct service detail opens in the dashboard, sidebar remains active and Kembali ke Layanan stays in the student workspace.
- Verify original images and focal positions against the public catalogue after an authorized real photo upload; confirm missing images show the shared fallback.
- Review full requirements and description; confirm valid external forms open directly in a new tab and unavailable URLs show a status rather than a broken button.
- Test reduced-motion preference and the retained mobile drawer/account controls.

No live external form submission or interactive browser/device visual QA is claimed without performing it. No live service/user/publication data is edited by this task.

## Follow-up: external form configuration audit, 24 October 2026

The follow-up inspected actual local development MySQL `lpka_umtas` again with a loopback/environment/database guard. P2MW, PKM, SK_ORMAWA and SURAT still have null `service_types.external_url` and `submission_method = INTERNAL`. P2MW does **not** currently have a saved form URL. The only URL column on `service_types` is `external_url`; there is no student-only URL field. Their four public/student records are the same rows. Both paths use `ServiceType::externalSubmissionUrl()` for external destinations, and both details fetch current records per request without a service URL cache. There was no stored URL for those four services to recover through a mapping or cache fix.

Other actual records: PREST has an existing external URL, but `usesAchievementRegister()` is true and its operational destination remains the existing Laravel Prestasi Mandiri module. Its historical external reference is not reused for another service. The inactive STANDARD record `123 / Proposal` also lacks a URL and remains inactive. No record is changed by the audit.

During the final read-only check, a new inactive `TRS01 / Tracer Study` record appeared without an external URL. Existing audit event 260 attributes its creation to administrator actor 1 at `2026-10-24 08:33:17` UTC. This task did not create it and preserves it. The baseline hash mismatch for `service_types` is explained by that additional record: all six original service rows still match their original count/hash when compared separately. The other 18 audited business/configuration tables remain unchanged. No concurrent administrator edit is reverted.

A separate real configuration defect was identified: the `ORMAWA_SK` model guard required INTERNAL unconditionally, preventing the Super Admin from assigning an external form to the existing SK record. The guard now applies the student-account requirement only to internal SK intake. Explicit `EXTERNAL_LINK` SK configuration uses the existing safe-HTTPS validation and disables internal intake through the existing channel checks. The profile, historical submission snapshots, approvals, requirements and workflow definitions remain intact. Internal SK still rejects guest intake; correspondence profile rules remain unchanged. The earlier external-SK rejection expectation is superseded by the requested external-channel behavior and new positive/negative HTTP regressions; its internal-guest denial remains covered.

Changed in this follow-up:

- `app/Models/ServiceType.php`: permit explicitly configured external SK without rewriting its profile/history.
- `resources/views/service-master/service-form.blade.php`: explain the shared URL and the required channel selection; correct the obsolete internal-only SK guidance.
- `resources/views/dashboards/student-service-detail.blade.php`: use the requested short unavailable message.
- `tests/Feature/Dashboards/StudentServiceExternalFormTest.php` (new): 14 cases covering each named service plus another database-driven service, real Admin HTTP saves/replacements, public/student exact URL equality and new-tab attributes, no stale destination, private history preservation, audit, inactive service denial, blocked internal intake, invalid/missing URL rejection and nonadministrator denial.
- `tests/Feature/Dashboards/StudentServiceAccessTest.php`, `StudentServiceDetailTest.php`: retain existing missing-form assertions with the new wording.
- `tests/Feature/RevisionV1/SubmissionProfilesTest.php`: retain internal SK guest denial while external SK is now supported by the new regressions.
- This documentation.

No controller/query/route mapping change is needed. No migration, seeder, dependency, role, permission or live service configuration is changed. Real form availability for the four named services remains **REQUIRES CONFIGURATION**; it is not claimed operational without their official URLs.

### Super Admin configuration

1. Open **Manajemen Layanan**, find the exact name/code, then choose **Kelola**.
2. On **Informasi**, set **Jalur pengajuan** to **Formulir eksternal**.
3. Fill **URL formulir eksternal** with the actual official HTTPS URL and choose **Simpan informasi**. Keep the existing form profile; SK does not need conversion to STANDARD. Do not change historical workflow definitions.
4. Reopen the same service in the student dashboard. **Buka Formulir** now opens that saved URL directly in a new tab. An Admin URL replacement is read on the next request without clearing a catalogue cache.
5. Repeat separately for P2MW, PKM, SK_ORMAWA and SURAT. Their current null URLs cannot be completed without official links. No URL from PREST or another service should be copied as a guess.

### Follow-up final verification

| Check | Final result |
| --- | --- |
| Scoped SQLite Laravel suite | PASS: 255 tests, 2,121 assertions, 79.521 seconds. All dashboards and service-master tests, public service portal/photos, service channel/profile regressions and retired Proposal endpoints. |
| Guarded isolated MySQL suite | PASS: 132 tests, 1,137 assertions, 143.733 seconds on `lpka_umtas_testing`. New external-form cases, student access, service channels/profiles and retired Proposal regressions. |
| JavaScript tests | PASS: all 84 tests, zero failures/skips, 1.018 seconds. |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS: zero errors. |
| `npm.cmd run build` | PASS: 36 modules, 7.87 seconds; existing optional Fontaine/plugin timing notices remain non-blocking. |
| Data preservation | All six pre-existing service rows and the other 18 audited business/configuration tables match the baseline; the concurrently added inactive Tracer Study row is retained as described above. All audit helpers are read-only; destructive test resets target only isolated databases. |
| `git diff --check` / task file encoding | PASS; task files have no UTF-8 BOM or trailing whitespace. No staged change, commit, push or merge. |

The first SQLite run had one test-fixture error because the new Kepala Bagian authorization fixture lacked its required active division. The fixture was corrected, and the entire scoped suite passed on the final run. No application rule was weakened for that correction, and no test was skipped or disabled. The full Laravel project suite was not rerun; the scopes above are the actual regressions executed.

The real official form URLs remain missing. Automated tests use reserved `example.test` fixtures only in isolated databases, prevent outgoing HTTP and never store those URLs in development data. No live external form submission or interactive visual QA was performed. Configure the official URLs through the existing Admin screen and manually check the final external pages before calling the services operational.
