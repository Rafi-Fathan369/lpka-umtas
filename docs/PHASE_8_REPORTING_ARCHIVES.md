# Phase 8 — Internal Report Archives, Reporting & Audit

Phase 8 adds internal report archives, private versioned files, operational aggregate reports, CSV exports, and a queryable administrative audit log. Uploaded archives, generated statistics, public downloads, and submission histories remain separate domains. Phase 1–7 were already complete at commit `ce04526`; their behavior and existing logs are preserved. No dependency, role, or permission is added, and Phase 9/10 are outside this implementation.

## Schema and relationships

Migration: `database/migrations/2026_10_07_000011_create_reporting_archive_audit_tables.php`.

| Table | Stored data and constraints |
| --- | --- |
| `report_types` | Unique code, name, optional description, active state, timestamps. |
| `report_archives` | Report type, optional division, initial uploader, title, description, year, period description/type/dates, document number/date, active state, timestamps. Report type and division use restrictive foreign keys; uploader becomes null if its user is removed. |
| `report_archive_file_versions` | Archive, uploader, original and randomized stored names, private path, detected MIME type, size, version number, current flag, timestamps. Unique archive/version and path. A unique generated `current_archive_id` permits at most one current version per archive. Archive deletion is restricted while versions exist. |
| `audit_logs` | Optional actor and division, registered event, subject class name/ID, allowlisted metadata JSON, creation timestamp. Actor/division references become null on deletion; the log is retained. No update timestamp or ordinary mutation interface. |

Indexes cover archive division/year/type, year, active state/creation time, period dates, document number, audit event/actor/division/time and subject type/ID. Additional submission division/submission-date/status and approval decision-date/decision indexes support reporting. The migration does not replace any previous-phase table.

`ReportType` has many archives. `ReportArchive` belongs to a type, optional division, and uploader, and has many file versions ordered newest first. Each version belongs to its archive and uploader. `AuditLog` belongs to an optional actor and division; its subject IDs are historical references rather than cascading polymorphic foreign keys. `User` exposes uploaded archives, uploaded versions, and audit events; `Division` exposes archives.

## Archive operations and report types

`SaveReportArchiveAction` authorizes the actor again, locks an existing archive, validates type availability, stores metadata and any new file, and records safe audit events in one database transaction. A create requires a file. Metadata-only updates retain all versions and preserve the initial uploader. Replacement records its own uploader and timestamp. Inactive types cannot be selected for a new archive or reassignment; an archive already using an inactive type can still be maintained.

`SaveReportTypeAction` supports administrator creation, editing, and deactivation. `ReportTypeSeeder` supplies ten editable master rows: Bulanan, Triwulan, Semester, Tahunan, Kegiatan, Evaluasi, Layanan, Kuesioner, Tracer Study, and Lainnya. It uses `firstOrCreate`, so rerunning it preserves administrator edits and inactive state. A Tracer Study category is only a label for uploaded reports, not an external integration.

Types are database-driven and independent of the period classification (`MONTHLY`, `QUARTERLY`, `SEMESTER`, `ANNUAL`, `ACTIVITY`, `OTHER`). The interface allows a free period description and optional paired start/end dates. Year is separate metadata and does not force the dates into the same calendar year. Archives and types are deactivated instead of deleted; historical authorized reads and downloads remain available after deactivation.

An administrator may explicitly reassign an archive's division. All retained versions then follow the archive's current division authorization; the metadata audit records the old and new division IDs. A null division denotes an institution-level LPKA archive and is inaccessible to a division head.

## Private storage and versioning

The dedicated `report_archives` disk uses `storage/app/report-archives-private`, private visibility, `serve => false`, and throwing writes. This isolated root is outside `public/`, public downloads/media, `storage/app/public`, and the existing local disk's served root. The public storage symlink does not include it.

Files use `archives/{archive-id}/{40-random-hex-characters}.{extension}`. Requests cannot choose a path, uploader, version, or archive ID. Original filenames are normalized to a basename with control characters removed and retained only as metadata. The download controller checks the policy for every version, validates the generated path namespace and archive prefix, then streams an attachment from the private disk. It returns no raw storage path. Internal routes use private/no-store, noindex, and no-referrer response headers; downloads also use `nosniff` and an octet-stream content type.

`ReportFileValidator` permits PDF, DOCX, and XLSX up to 20 MB. It checks the extension, detected byte MIME, upload validity, positive size, and filename length. PDF requires the PDF MIME and signature. Office documents require a valid ZIP container with `[Content_Types].xml` and the appropriate Word/Excel document marker; known Word/Excel VBA payloads are rejected without extracting the archive. Script/executable extensions and mismatched content are rejected.

Replacement never overwrites bytes. Under the archive lock, the action assigns the next version, stores a new randomized file, changes the former current marker through an internal query, and inserts the new current version. The generated unique column enforces the database's single-current upper bound; a successful action leaves exactly one current version. Ordinary Eloquent updates/deletes of version rows are rejected. If a database/storage/audit failure occurs, the transaction restores metadata and current flags and the action removes its newly written file. Earlier files remain intact.

## Authorization

All internal routes require authentication and verified email. `ReportAccess`, policies, Form Requests, query services, and mutation actions enforce server-side capabilities and active-account/division checks. Sidebar visibility uses the same gates. No blanket Super Admin bypass is added.

| Actor | Archive list/detail/download | Archive management | System reports/CSV | Type management/audit |
| --- | --- | --- | --- | --- |
| Guest | Denied | Denied | Denied | Denied |
| Mahasiswa | Denied, even with a directly granted capability | Denied | Denied | Denied |
| Kepala Bagian | Own `division_id` only with `view-own-report-archive` | Denied | Own division only with `view-system-report` | Denied |
| Kepala LPKA | All divisions and institution-level archives with `view-all-report-archive` | Denied | Institution scope with `view-system-report` | Denied under existing role grants |
| Super Admin | All archives with `view-all-report-archive` | Create/upload with `upload-report-archive`; updates also require archive read access | Institution scope with `view-system-report` | Requires `manage-settings` |

The existing Phase 1 permissions are reused. Audit/type access requires both the Super Admin role and `manage-settings`; a generic administrative permission does not turn another role into an audit viewer. Kepala Bagian remains read-only even though earlier master role grants include an upload capability. For mixed roles, mahasiswa denies Phase 8 access; a kepala_bagian assignment retains the restrictive division boundary and cannot inherit institution-wide administrative access. Inactive users and heads without an active division fail authorization.

Division predicates are applied before filters. Changing a division, service ID, archive ID, version ID, pagination parameter, or export URL cannot widen scope. Foreign division filters fail validation, and direct resource URLs fail the policy.

## Operational reports and confidentiality

`ReportStatisticsQuery` aggregates existing database data with grouped SQL. Drafts are excluded. Submissions use their historical `division_id` snapshot and inclusive `submitted_at` date boundaries. The default period is the current calendar year; valid custom ranges are limited to ten years. Optional filters cover authorized division, nonconfidential service, and generic status.

The report provides total submissions, status totals (including completed, rejected, and revision-required), division and ordinary service volume, monthly submission volume, and approval/revision/rejection decision counts. Decisions use `decided_at` independently of submission date, so decisions made in the period for older submissions are counted. Division/service/status filters apply to both submission and decision aggregates; decision counts describe volume, not unique submissions.

Broad totals, status, month, division, and decision counts include only non-identifying confidential aggregates. Service breakdowns, service-filtered totals/decisions, and filter choices exclude submissions when either their confidentiality snapshot or their current service confidentiality is true. This also protects a service that contains both ordinary submissions and historical confidential snapshots. No applicant identity, NIM, email, title, tracking code, filename, file content, comment, note, approver, individual answer, or underlying submission link is returned. Service tables are labelled nonconfidential and can therefore sum to less than broad totals.

Questionnaire totals appear only when the actor separately passes `QuestionnairePolicy::viewAny`. They contain currently available questionnaire counts and response counts for the selected response submission dates. Because questionnaires have no division ownership, these totals are omitted for division heads and whenever division/service/status filters are present. Kepala LPKA does not receive questionnaire totals under existing permissions. Existing Phase 7 authorized results remain the place for option/rating details and individual answers.

Archive lists, version history, types, and division/service report tables use 20-row pagination; audit uses 30 rows. Eager loading avoids per-row relationship queries. Status/decision/month collections contain bounded grouped results, not entire source tables. Service/division filter options contain only master IDs/names. Reporting queries are reused by screen and export.

## CSV exports

`ReportCsvExport` creates a streamed UTF-8 CSV with a BOM, descriptive period/division filename, and the same validated authorization and filters as the screen. It exports aggregate totals, statuses, all grouped division and ordinary service rows, monthly volume, decisions, and separately authorized questionnaire totals. Grouped rows beyond the screen's first page are streamed through a cursor. Individual submissions, files, and answers are never exported.

Potential spreadsheet formulas beginning with `=`, `+`, `-`, or `@` (including leading whitespace/control characters), or initial tab/newline characters, are prefixed with an apostrophe. CSV escaping is explicit. Responses are private/no-store and `nosniff`; exports are limited to ten requests per minute per account and are audited. No spreadsheet/PDF dependency is installed.

## Audit architecture

`AuditRecorder` accepts registered events, actor, subject reference, division, and a strict metadata allowlist. Allowed metadata consists of integer version/size/division IDs, boolean active state, one of the existing four destination roles, a registered questionnaire builder operation, or a registered public-content section. Metadata does not contain titles, filenames, paths, bodies, questionnaire text/answers, email, passwords, tokens, request payloads, IP addresses, or user agents. The view sanitizes metadata again and escapes output instead of displaying raw JSON.

Recorded events:

- `LOGIN`, `USER_CREATED`, `USER_ACCOUNT_UPDATED`, `USER_ROLE_CHANGED`.
- `SERVICE_CONFIGURATION_SAVED`, `SERVICE_CONFIGURATION_DELETED`.
- `PUBLIC_CONTENT_SAVED`, `PUBLIC_CONTENT_DELETED`.
- `QUESTIONNAIRE_SAVED`, `QUESTIONNAIRE_BUILDER_UPDATED`.
- `REPORT_TYPE_SAVED`, `REPORT_ARCHIVE_CREATED`, `REPORT_ARCHIVE_UPDATED`.
- `REPORT_FILE_UPLOADED`, `REPORT_FILE_REPLACED`, `REPORT_FILE_DOWNLOADED`, `SYSTEM_REPORT_EXPORTED`.

Archive/type/questionnaire/public-content/user-role actions record audit rows within their existing transactions. Service master controller writes now use transactions so a failed audit write rolls back the configuration change. Existing application logs are retained. User model hooks cover creation and active-state/division updates; login auditing uses the existing login event. Metadata updates and replacement have distinct events, and a file-only replacement does not invent a metadata-change event.

`AuditQuery` supports validated date, event, actor ID, subject type, and division filters and paginates newest-first with actor/division eager loading. The interface is read-only, and ordinary Eloquent audit update/delete attempts throw. No audit mutation endpoint exists. `SubmissionHistory` and `SubmissionApproval` remain authoritative business records and are not copied into this administrative log. Earlier application-log files are not imported or rewritten.

## Routes and interface

`routes/reporting.php` is included by `routes/web.php`.

| Method and path | Name / purpose |
| --- | --- |
| `GET /dashboard/reports` | `reports.index`: aggregate reports and filters. |
| `GET /dashboard/reports/export` | `reports.export`: authorized streamed CSV. |
| `GET /dashboard/reports/archive` | `report-archives.index`: searchable/filterable archive table. |
| `GET /dashboard/reports/archive/create` | `report-archives.create`: upload form. |
| `POST /dashboard/reports/archive` | `report-archives.store`: create metadata and first private version. |
| `GET /dashboard/reports/archive/{archive}` | `report-archives.show`: metadata and paginated version history. |
| `GET /dashboard/reports/archive/{archive}/edit` | `report-archives.edit`: metadata/status form. |
| `PUT /dashboard/reports/archive/{archive}` | `report-archives.update`: metadata/status and optional new version. |
| `POST /dashboard/reports/archive/{archive}/file` | `report-archives.replace`: new private version. |
| `GET /dashboard/reports/archive/files/{file}` | `report-archives.download`: policy-checked version attachment. |
| `GET /dashboard/reports/types` | `report-types.index`: type table and management forms. |
| `POST /dashboard/reports/types` | `report-types.store`: create type. |
| `PUT /dashboard/reports/types/{type}` | `report-types.update`: edit/deactivate type. |
| `GET /dashboard/audit` | `audit.index`: read-only audit filters/table. |

Indonesian operational views use compact summaries, labelled filters, tables, dividers, bounded pagination, and the existing typography/components. Internal sidebar entries show Laporan & Arsip and, when authorized, Audit. Shared reporting navigation exposes only authorized archive/statistics/type/audit links. Public navigation and public downloads never list these archives. No decorative chart or final visual redesign is introduced.

## File inventory

Phase 8 creates 40 files and modifies 17 existing files. No existing file is deleted.

Created:

- `database/migrations/2026_10_07_000011_create_reporting_archive_audit_tables.php`.
- `database/seeders/ReportTypeSeeder.php`.
- `app/Models/ReportType.php`, `ReportArchive.php`, `ReportArchiveFileVersion.php`, `AuditLog.php`.
- `app/Policies/ReportArchivePolicy.php`, `ReportArchiveFileVersionPolicy.php`, `ReportTypePolicy.php`, `AuditLogPolicy.php`.
- `app/Actions/Reporting/SaveReportArchiveAction.php`, `SaveReportTypeAction.php`.
- `app/Services/Reporting/ReportAccess.php`, `ArchiveQuery.php`, `ReportFileValidator.php`, `ReportStatisticsQuery.php`, `ReportCsvExport.php`.
- `app/Services/Audit/AuditRecorder.php`, `AuditQuery.php`.
- `app/Http/Requests/Reporting/ArchiveIndexRequest.php`, `SaveReportArchiveRequest.php`, `ReplaceReportFileRequest.php`, `SaveReportTypeRequest.php`, `SystemReportRequest.php`, `AuditIndexRequest.php`.
- `app/Http/Controllers/Reporting/ReportArchiveController.php`, `ReportTypeController.php`, `SystemReportController.php`, `AuditController.php`.
- `routes/reporting.php`.
- `resources/views/reporting/navigation.blade.php`, `types.blade.php`, `type-fields.blade.php`, `statistics.blade.php`, `audit.blade.php`.
- `resources/views/reporting/archives/index.blade.php`, `form.blade.php`, `show.blade.php`.
- `tests/Feature/Reporting/ReportingArchivesTest.php`.
- `docs/PHASE_8_REPORTING_ARCHIVES.md`.

Modified:

- `app/Actions/PublicWebsite/SavePublicContentAction.php`: safe audit integration.
- `app/Actions/Questionnaires/SaveQuestionnaireAction.php`, `UpdateQuestionnaireBuilderAction.php`: safe administrative audit integration.
- `app/Actions/Users/AssignUserRoleAction.php`: role/division audit.
- `app/Http/Controllers/PublicWebsite/PublicContentController.php`: transactional delete audit.
- `app/Http/Controllers/ServiceMaster/ServiceTypeController.php`, `ServiceRequirementController.php`, `ServiceWorkflowStepController.php`: atomic configuration/audit transactions.
- `app/Models/Concerns/LogsServiceConfigurationChanges.php`: database audit alongside existing application logs.
- `app/Models/Division.php`, `User.php`: reverse relationships.
- `app/Providers/AppServiceProvider.php`: report gate, export limiter, login/account audit hooks.
- `config/filesystems.php`: isolated private archive disk.
- `database/seeders/DatabaseSeeder.php`: report-type seeder registration.
- `resources/views/layouts/app/sidebar.blade.php`: authorized internal navigation.
- `routes/web.php`: reporting routes registration.
- `tests/Feature/PublicWebsite/PublicWebsiteTest.php`: replace the earlier-phase assumption that archive tables do not exist with populated-archive public non-disclosure and unauthenticated internal-route checks.

## Tests and verification

`tests/Feature/Reporting/ReportingArchivesTest.php` covers valid private uploads and ownership; MIME/signature/extension/size/container/macro rejection; guest/student denial; own-division filters/direct URLs/downloads; institution-wide read access; file version retention, locking/current uniqueness and failed-write rollback; metadata/deactivation/type repeatability; division reassignment; direct-storage/path rejection; SQL totals and inclusive dates; decision dates independent of submission dates; confidential name/payload redaction and mixed service snapshot filtering; questionnaire permission separation; CSV filter equivalence, full grouped pagination and formula protection; safe/immutable/read-only audit and filters; login/user/service/content/questionnaire audit integrations; failed configuration/audit transaction rollback; revoked capabilities, inactive/mixed-role checks; sidebar visibility and bounded archive query counts.

The first full regression run passed all 39 Phase 8 cases and 324/325 total cases. Its one failure was the earlier public-site assertion that `report_archives` did not exist before Phase 8. That assertion now tests a populated archive's absence from public content and verifies that its internal route requires login. No test or policy was disabled.

Final verification on 7 October 2026 used Herd PHP 8.4 and the existing separate MySQL `lpka_umtas_testing` database. The final suite includes 40 Phase 8 cases and all Phase 1–7 regressions.

| Check | Result |
| --- | --- |
| Development migration | Succeeded; Phase 8 ran in batch 8, and all migrations are marked Ran. |
| `ReportTypeSeeder` | Succeeded, including a repeat run; preservation of administrator edits/deactivation is also tested. |
| `php vendor/bin/pint --test` | Passed. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | Passed, zero errors. |
| `php artisan test` | Passed: 326 tests, zero failed, 1,866 assertions; 151.409 seconds. |
| `npm.cmd run build` | Passed; 22 modules transformed. The existing optional Fontaine notice is non-blocking. The command shim runs the build script despite PowerShell's `npm.ps1` execution restriction. |
| `git diff --check` | Passed after the final documentation update. |

## Assumptions and limitations

- Archive management is limited to Super Admin. Deactivation preserves institutional records and does not revoke otherwise authorized historical access. Institution-level null-division records remain hidden from division heads.
- Safe internal confidential aggregates have no public counterpart or identifying drill-down. Service volume deliberately omits confidential submissions. The separate Phase 7 results permission controls questionnaire details.
- Date filters use the configured application timezone and stored submission/decision timestamps. Current status filters describe present state; this is not a reconstruction of historical status at a past date. Month rows represent submission volume rather than a historical completion-date trend.
- CSV is the implemented export. PDF/XLSX generation, print-specific layouts, workflow-role/step comparison, and additional questionnaire-result exports are not implemented; existing Phase 7 results remain available to their managers.
- MIME/signature/Office-container checks are not a full document parser or malware scan. The deployment's PHP/web-server upload limits must permit the application's 20 MB limit.
- Database transactions cannot make filesystem writes crash-atomic. Ordinary failures are cleaned up, but abrupt process termination can leave an orphan file; no retention/purge/orphan-reconciliation utility is added.
- Eloquent guards and policies make audit/version rows immutable through normal application operations. Privileged database/query-builder edits can bypass model guards. No tamper-evident log, historical log import, or archival retention scheduler is implemented.
- Rendered views are covered by feature tests. Interactive browser/device visual QA has not been performed for Phase 8.
- No external API, SSO, WhatsApp, AI, digital signature, Phase 9/10 work, or final UI redesign is included. The next action is review and institution-approved use of Phase 8; later phases require a separate request.
