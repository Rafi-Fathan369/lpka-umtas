# Phase 2 — Service Master

Phase 2 adds configurable service types, document requirements, workflow definitions, and Super Admin management. The existing Phase 1 authentication, roles, permissions, division isolation, and account guards are preserved. No submissions, uploads, tracking, approval execution, public website, questionnaires, archives, or AI features are implemented.

## Schema and relationships

Three migrations append the following tables after the Phase 1 schema:

- `service_types`: division foreign key, unique code and slug, name, description, `allow_guest`, `is_confidential`, `is_active`, and timestamps.
- `service_requirements`: service foreign key, name, document code, description, required flag, allowed extensions, maximum size in MB, display order, and timestamps. Document codes are unique within a service. An index supports requirement ordering.
- `service_workflow_steps`: service foreign key, step order, responsible role, name, description, required flag, and timestamps. `(service_type_id, step_order)` is unique. The database restricts role values to `super_admin`, `kepala_bagian`, and `kepala_lpka`.

All foreign keys restrict parent deletion. Service types cannot be deleted through management routes, policies, or individual Eloquent model deletion; use `is_active = false` instead. No delete endpoint for service types is registered. Requirements and workflow steps may be edited/removed as master configuration in this phase. Future transaction/history tables must reference their definitions conservatively and freeze or version configuration once it is used; that logic is not implemented ahead of Phase 3/4.

Models and relationships:

- `Division::serviceTypes()` has many `ServiceType` records.
- `ServiceType::division()` belongs to a division.
- `ServiceType::requirements()` has many requirements, ordered by `sort_order`, then ID.
- `ServiceType::workflowSteps()` has many steps, ordered by `step_order`.
- `ServiceRequirement::serviceType()` and `ServiceWorkflowStep::serviceType()` belong to a service.

`ServiceType` provides `active()`, `available()`, `guestEnabled()`, and `confidential()` query scopes, plus `isAvailable()`. Availability requires both the service and its division to be active. `guestEnabled()` additionally requires `allow_guest`. These are configuration helpers for future application code; there is no applicant or guest submission endpoint.

Boolean and numeric attributes have explicit casts. Requirements expose `allowed_extensions` as an array, stored as comma-separated extension tokens in a scalar column. Extensions are an allowlist, not separate relational entities; no relational data is stored in JSON. Sizes use decimal storage with two decimal places.

## Management and authorization

Entry point: `/dashboard/layanan`, named `services.index`, linked from the existing sidebar for authorized Super Admin users.

- List services with pagination, division, guest setting, confidentiality, active state, and links to configuration.
- Create/edit service identity, division, description, and activation/access flags.
- Add/edit/remove requirements and workflow steps from each service's edit screen.
- Forms and tables use the existing institutional layout, restrained borders, neutral colors, accessible labels and feedback, and horizontal overflow on small screens. No dashboard metrics or public pages are added.

All management routes require authentication, email verification, the `super_admin` role, and `manage-services`. Three resource policies also enforce an active/valid Super Admin account and that permission. A directly granted `manage-services` permission does not grant management access to another role. No roles or permissions are added.

Nested routes use scoped model binding: a requirement or step belonging to a different service returns 404 even if its ID is supplied. Form Requests reject `service_type_id` payload overrides; the route parent determines ownership. This also applies when editing or deleting children.

Three Form Requests validate:

- Existing division; unique service codes/slugs; explicit boolean settings; field lengths and code/slug syntax.
- Requirement name/code, per-service unique document code, required flag, a nonempty distinct list of supported extensions, positive maximum size with up to two decimal places, and a nonnegative integer order.
- Positive workflow order unique within its service, a supported internal role, name/description, and required flag. Updates ignore only the bound record's ID when checking uniqueness.

Validation feedback is in Indonesian. Workflow order numbers may have gaps; sorting is numeric. To swap occupied orders through individual forms, temporarily move one step to an unused order before completing the swap. No universal approval sequence or mandatory Kepala LPKA step is imposed.

Multi-record initial seeding runs in a database transaction. Ordinary management writes affect one row at a time. Model events record configuration changes in Laravel application logs after commit, preserving Phase 1's audit approach without adding the Phase 8 audit domain.

## Representative seed data

`ServiceMasterSeeder` is registered in `DatabaseSeeder` after the existing Phase 1 seeders. It resolves divisions from their database codes. It creates defaults only when a service is first created; repeated runs preserve administrator edits, deactivation, and removed requirements/steps.

All eight initial services are active. Required and optional document settings are illustrative starting configurations, editable by Super Admin.

| Division | Code | Service | Guest | Confidential | Workflow |
| --- | --- | --- | --- | --- | --- |
| PMB | PROP | Proposal Kegiatan | No | No | Super Admin → Kepala Bagian → Kepala LPKA |
| PMB | PINJAM | Surat Peminjaman | Yes | No | Super Admin → Kepala Bagian |
| PMB | PKM | PKM | No | No | Super Admin → Kepala Bagian → Kepala LPKA |
| PMB | PREST | Pengajuan Prestasi | No | No | Super Admin → Kepala Bagian |
| KWI | P2MW | P2MW | No | No | Super Admin → Kepala Bagian → Kepala LPKA |
| KWI | INKUB | Inkubator Bisnis | No | No | Super Admin → Kepala Bagian |
| KAL | KONSEL | Konseling | No | Yes | Kepala Bagian |
| KAL | ALUMNI | Layanan Alumni | Yes | No | Super Admin → Kepala Bagian |

All 18 seeded workflow steps are required. Role keys remain the existing roles, and Kepala Bagian responsibility is associated with the service's `division_id`, never a division-specific role.

All 14 seeded requirements have a 10 MB limit:

| Service | Required documents | Optional documents |
| --- | --- | --- |
| Proposal Kegiatan | Proposal (PDF/DOCX), RAB (PDF/XLSX), Surat Pengantar (PDF) | Lampiran (PDF/JPG/PNG) |
| Surat Peminjaman | Surat Permohonan (PDF/DOCX) | Lampiran (PDF) |
| PKM | Proposal PKM (PDF/DOCX), RAB (PDF/XLSX) | — |
| Pengajuan Prestasi | Sertifikat Prestasi (PDF/JPG/PNG) | Dokumentasi (JPG/PNG) |
| P2MW | Proposal P2MW (PDF/DOCX), RAB (PDF/XLSX) | — |
| Inkubator Bisnis | Rencana Bisnis (PDF/DOCX) | — |
| Konseling | — | — |
| Layanan Alumni | — | Dokumen Pendukung (PDF) |

## Assumptions and boundaries

- The initial guest flags, requirements beyond the supplied proposal example, and workflow choices for PKM/Prestasi/Inkubator/Alumni are representative configuration rather than fixed institutional policy. Super Admin can change them.
- Counseling initially requires no document and no guest access. Its confidential flag is stored; protection of counseling submission content belongs to later-phase policies when that content exists.
- A service may be configured against an inactive existing division, but it is unavailable until both records are active. This lets administrators maintain configuration without moving it to a different division.
- No file validation, upload storage, workflow transition, role-specific approval, or notification operation is executed here. Required flags are configuration only.
- The supported extension tokens are PDF, DOC, DOCX, ODT, XLS, XLSX, CSV, PPT, PPTX, TXT, JPG, JPEG, PNG, and ZIP. Size limits and document ordering are administrator-configurable within the database field ranges; seeded limits are illustrative.
- Existing starter typography/authentication are preserved; no new frontend framework, dependency, or global PHP configuration change is introduced.

## Verification commands

Use the Herd PHP path from Phase 1 in the same PowerShell process:

```powershell
$env:Path = "C:\Users\lenovo\.config\herd\bin\php84;C:\Users\lenovo\.config\herd\bin;$env:Path"
php artisan migrate --seed --no-interaction
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --memory-limit=512M --no-progress
$env:DB_CONNECTION = "mysql"
$env:DB_DATABASE = "lpka_umtas_testing"
php artisan test
```

The full suite includes all Phase 1 tests. Phase 2 coverage includes management authorization, rendered forms, parent isolation, validation, requirements/order, per-service workflow uniqueness, active/guest/confidential settings, database constraints, seeded division ownership, differing workflows, and repeatable seeding. The test database is separate from development data. `npm run build` compiles the management-screen styles.

### Verified results — 2026-10-06

- All three Phase 2 migrations succeeded on MySQL 8.0.46. Repeating `migrate --seed` reports no pending migrations and successfully reruns all seeders.
- Development seed counts: 8 service types, 14 requirements, 18 workflow steps. All four original roles and 18 permissions remain unchanged; there is exactly one `kepala_bagian` role.
- Formatter: passed repository-wide.
- PHPStan: passed with zero errors using only the temporary CLI memory option.
- Full MySQL test suite: 122 tests, 122 passed, zero failures, 434 assertions. This includes the 83 Phase 1/starter cases and 39 added Phase 2 cases.
- Frontend production build: passed. The existing font tooling emits an optional Fontaine fallback warning; no dependency was added for it.
- `git diff --check`: passed. No Phase 3 tables, endpoints, or application operations were added.

## File inventory

Created:

- `app/Models/ServiceType.php`
- `app/Models/ServiceRequirement.php`
- `app/Models/ServiceWorkflowStep.php`
- `app/Models/Concerns/LogsServiceConfigurationChanges.php`
- `app/Policies/ServiceTypePolicy.php`
- `app/Policies/ServiceRequirementPolicy.php`
- `app/Policies/ServiceWorkflowStepPolicy.php`
- `app/Http/Requests/ServiceMaster/ServiceTypeRequest.php`
- `app/Http/Requests/ServiceMaster/ServiceRequirementRequest.php`
- `app/Http/Requests/ServiceMaster/ServiceWorkflowStepRequest.php`
- `app/Http/Controllers/ServiceMaster/ServiceTypeController.php`
- `app/Http/Controllers/ServiceMaster/ServiceRequirementController.php`
- `app/Http/Controllers/ServiceMaster/ServiceWorkflowStepController.php`
- `database/factories/ServiceTypeFactory.php`
- `database/factories/ServiceRequirementFactory.php`
- `database/factories/ServiceWorkflowStepFactory.php`
- `database/migrations/2026_10_06_000004_create_service_types_table.php`
- `database/migrations/2026_10_06_000005_create_service_requirements_table.php`
- `database/migrations/2026_10_06_000006_create_service_workflow_steps_table.php`
- `database/seeders/ServiceMasterSeeder.php`
- `routes/service-master.php`
- `resources/views/service-master/index.blade.php`
- `resources/views/service-master/service-form.blade.php`
- `resources/views/service-master/requirement-form.blade.php`
- `resources/views/service-master/workflow-form.blade.php`
- `resources/views/service-master/feedback.blade.php`
- `tests/Feature/ServiceMaster/ServiceMasterTest.php`
- `docs/PHASE_2_SERVICE_MASTER.md`

Modified:

- `app/Models/Division.php`: adds the service-type relationship.
- `database/seeders/DatabaseSeeder.php`: registers the service master seeder.
- `routes/web.php`: includes the protected service master routes.
- `resources/views/layouts/app/sidebar.blade.php`: adds the authorized Master Layanan link.

No Phase 1 authentication, policy, permission, or role implementation was replaced. No secrets or global PHP settings were changed.
