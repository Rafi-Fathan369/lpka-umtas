# Implementation Plan — Sistem Informasi LPKA UMTAS

**Status:** Planning only

**Source documents:** `AGENTS.md`, `docs/PRD.md`, and `docs/ERD.md`

**Target stack:** Laravel 13, PHP 8.4, MySQL 8+, Blade, Livewire, Tailwind CSS, Laravel Fortify, and Spatie Laravel Permission

This document translates the approved PRD and initial ERD into an incremental implementation plan. It does not authorize implementing later phases early. The application must keep one generic submission domain, one `kepala_bagian` role, database-driven service and workflow definitions, private internal files, server-side authorization, and no AI in the MVP.

## Current repository baseline

The repository is a Laravel 13 starter application rather than an LPKA application. It currently contains:

- Laravel 13.34 with Livewire 4, Flux, Tailwind 4, Vite, and Laravel Fortify.
- Built-in authentication, email verification, password reset, two-factor authentication, passkeys, profile/settings screens, and a basic authenticated dashboard.
- A `User` model and the starter migrations for users, cache, jobs, passkeys, and two-factor columns.
- Pest 5 with feature tests for authentication, dashboard access, and settings.
- A local filesystem disk rooted at `storage/app/private` and a separate public disk.
- No LPKA divisions, roles, permissions, service types, submissions, report archives, or public-content domain models.
- No `docs/IMPLEMENTATION_PLAN.md` before this file.

The project declaration targets PHP 8.3 or newer, while the installed dependency platform check requires PHP 8.4.1 or newer. The development runtime must be aligned to PHP 8.4 before Artisan commands, migrations, or tests are treated as valid. The example environment defaults to SQLite; the application target and deployment plan are MySQL 8+.

## 1. Laravel application architecture

### Runtime and framework foundation

- Keep Laravel 13, PHP 8.4, Blade, Livewire, and Tailwind CSS. Do not introduce React, Vue, Inertia, or another SPA framework.
- Preserve the existing Fortify authentication flow and its current security features. Extend the existing `User` model rather than replacing authentication with a parallel system.
- Add Spatie Laravel Permission only after Laravel 13/PHP 8.4 compatibility is verified. Use the existing `web` guard and the package's standard role and permission tables.
- Use MySQL 8+ as the application database. Keep migrations portable enough for the test stack, but run the acceptance suite against MySQL because it is the production database.
- Use Laravel's database notifications for MVP notifications. Email and WhatsApp are later concerns and are not required for the first implementation.

### Domain boundaries

Organize application code around the domains already defined in the PRD and ERD:

1. **Identity and authorization** — users, roles, permissions, divisions, policies, and account administration.
2. **Service master** — service types, requirements, and workflow steps.
3. **Submissions** — generic submissions, tracking, files, histories, comments, approvals, and revisions.
4. **Public content** — pages, posts, categories, quick links, and public downloads.
5. **Questionnaires** — questionnaires, questions, options, responses, and answers.
6. **Archive and reporting** — internal report types, report archives, system statistics, and audit logs.

Use ordinary Laravel models and relationships for relational data. Keep controllers and Livewire components thin: request validation belongs in Form Request classes or dedicated Livewire validation rules, resource authorization belongs in policies, and state-changing business operations belong in actions/services. Suggested actions include `CreateSubmissionAction`, `SubmitSubmissionAction`, `VerifySubmissionAction`, `RequestSubmissionRevisionAction`, `UploadSubmissionRevisionAction`, `ApproveSubmissionStepAction`, `RejectSubmissionAction`, and `CompleteSubmissionAction`.

### Routing and presentation boundaries

- Public routes expose only public pages, active services, public downloads, public questionnaires, and tracking endpoints that apply guest verification.
- Authenticated routes are grouped by capability and protected by authentication, email verification where appropriate, permission middleware, and resource policies.
- Dashboard routes may share layouts and components but must resolve data through role and division scopes. Hiding a menu item is never the authorization boundary.
- File downloads are controller or signed-route responses after policy checks; sensitive files never receive a permanent public URL.
- Livewire is appropriate for forms, filters, operational tables, and workflow actions. Use regular Blade pages where a static editorial layout is clearer.

### UI and design system constraints

- Public pages should feel like a modern institutional university site with editorial typography, strong hierarchy, generous whitespace, simple grids, thin borders, and authentic institutional photography.
- Dashboards should be operational-first: compact metrics, filters, tables, timelines, status badges, and clear action areas.
- Use one primary sans-serif family, preferably Inter or Manrope, and one consistent outline icon family. The existing Flux icon components may be retained if they meet that standard.
- Use the institutional brand color for primary and selected states and keep the rest of the interface neutral. Reserve success, warning, danger, and information colors for their functional meaning.
- Keep input and button radii around 6–8px, cards around 8–12px, and large media at most 12–16px. Prefer borders to decorative shadows.
- Avoid gradients, glow, glassmorphism, abstract blobs, 3D icons, gradient text, excessive pills or oversized rounded containers, fake metrics, generic marketing copy, and unnecessary animation.
- Mobile use, especially for mahasiswa submission and tracking, is a first-class requirement.

## 2. Database migration order

The existing starter migrations remain the base. New migrations must be appended in dependency order and must use foreign keys, indexes, timestamps, conservative delete behavior, and nullable columns only when the business meaning permits them.

1. **Existing foundation:** users, password reset tokens, sessions, cache, jobs, passkeys, and two-factor columns.
2. **`divisions`:** create `code` and `slug` unique constraints, descriptive fields, active state, and timestamps.
3. **User organization fields:** add nullable `users.division_id` with an index and foreign key, plus `nim`, `phone`, and `is_active` as required by the PRD. Keep `division_id` nullable for `mahasiswa`, `super_admin`, and `kepala_lpka`; enforce the required value for `kepala_bagian` in validation and authorization.
4. **Spatie permission tables:** roles, permissions, model-role, model-permission, and role-permission pivots. Seed only `mahasiswa`, `super_admin`, `kepala_bagian`, and `kepala_lpka`.
5. **`service_types`:** create division, code, name, slug, description, guest flag, confidentiality flag, active flag, and timestamps.
6. **`service_requirements`:** create the service-type foreign key, document metadata, required flag, allowed extensions, maximum size, and display order.
7. **`service_workflow_steps`:** create service-type foreign key, `step_order`, `role_key`, display name, description, required flag, and a unique constraint on `(service_type_id, step_order)`.
8. **`submissions`:** create nullable authenticated-user and guest identity fields, service type, denormalized division, nullable current workflow step, unique tracking code, optional administrative document number, title, description, generic status, and timestamps. Index tracking code, document number, user, service type, division, current step, status, and submission time.
9. **`submission_files`:** create submission, uploader, and requirement foreign keys; original and randomized stored names; category, path, MIME type, size, version, current flag, and timestamps. Index submission, requirement, uploader, and current flag.
10. **`submission_histories`:** create submission and nullable actor references, action, from/to status, notes, and creation time. This table is append-only from the application perspective.
11. **`submission_comments`:** create submission, actor, visibility, body, and timestamps. Visibility is limited to `APPLICANT` and `INTERNAL`.
12. **`submission_approvals`:** create submission, workflow step, approver, decision, notes, decision time, and timestamps. Approval decisions are independent records, not inferred from the submission status.
13. **Public content:** create `post_categories`, `posts`, `quick_links`, and `downloads`. Public downloads must stay separate from internal report archives.
14. **Questionnaires:** create `questionnaires`, `questions`, `question_options`, `questionnaire_responses`, and `answers` in that order.
15. **Internal archives:** create `report_types`, then `report_archives`, including report type, nullable division, uploader, metadata, and private file metadata.
16. **Notifications:** add Laravel's database notifications table if it is not already present in the installed framework migration set.
17. **Audit logging:** add a dedicated `activity_logs` table with actor, action, subject type and ID, metadata/old-new values where needed, request context where appropriate, and timestamps. It must not be editable by ordinary users.

### Constraints and delete rules

- Deactivate divisions and service types that have historical records instead of deleting them.
- Do not cascade-delete submissions, files, histories, comments, or approvals when a division, service type, or user is deactivated.
- User deletion must not erase historical actors. Prefer nullable actor foreign keys with `nullOnDelete` where historical records must survive account deactivation.
- Do not allow duplicate workflow orders within one service type. Validate role keys against the supported workflow responsibilities.
- Preserve document numbers as separate administrative identifiers; never use them or numeric primary keys for public tracking.
- Consider soft deletes for service types, posts, downloads, and report archives only where the application can preserve all historical relationships. Histories and approvals remain immutable records.

## 3. Models and relationships

The following Eloquent models are planned. Model names follow the ERD and should use explicit casts for booleans, dates, statuses, and optional metadata.

| Model | Relationships and responsibilities |
| --- | --- |
| `User` | `belongsTo(Division)`, submission/file/history/comment/approval/post/download/questionnaire/response/archive relations, `HasRoles`, `Notifiable`, existing Fortify traits. Add `nim`, `phone`, `is_active`, and `division_id` to the model contract and casts. |
| `Division` | `hasMany(User)`, `hasMany(ServiceType)`, `hasMany(Submission)`, and `hasMany(ReportArchive)`. Provide active scopes and code/slug lookup. |
| `ServiceType` | `belongsTo(Division)`, `hasMany(ServiceRequirement)`, `hasMany(ServiceWorkflowStep)`, and `hasMany(Submission)`. Expose active, guest-enabled, and confidential scopes. |
| `ServiceRequirement` | `belongsTo(ServiceType)` and `hasMany(SubmissionFile)`. Encapsulates requirement-specific upload rules. |
| `ServiceWorkflowStep` | `belongsTo(ServiceType)`, `hasMany(SubmissionApproval)`, and current-submission relation. `role_key` identifies a supported role responsibility; it does not create a new role per division. |
| `Submission` | Nullable `belongsTo(User)`, `belongsTo(ServiceType)`, `belongsTo(Division)`, nullable current `belongsTo(ServiceWorkflowStep)`, and `hasMany` files, histories, comments, and approvals. Provide ownership, division, status, and public-tracking query scopes. |
| `SubmissionFile` | `belongsTo(Submission)`, nullable `belongsTo(User)` uploader, nullable/required `belongsTo(ServiceRequirement)`. Encapsulates version and current-file queries; old versions are retained. |
| `SubmissionHistory` | `belongsTo(Submission)` and nullable actor `belongsTo(User)`. Expose read-only timeline data. |
| `SubmissionComment` | `belongsTo(Submission)` and `belongsTo(User)` with applicant/internal visibility scopes. |
| `SubmissionApproval` | `belongsTo(Submission)`, `belongsTo(ServiceWorkflowStep)`, and `belongsTo(User)` approver. Store every decision separately from history. |
| `PostCategory` / `Post` | Category has many posts; post belongs to category and author. Use status and publication scopes and soft deletion where approved. |
| `QuickLink` | Database-driven external portal link with active and ordered scopes. |
| `Download` | Public-file metadata and uploader relation. It must never represent an internal report archive. |
| `Questionnaire` | Creator relation and `hasMany` questions and responses; active/date-window scopes. |
| `Question` / `QuestionOption` | Question belongs to questionnaire and has options/answers; options belong to questions. |
| `QuestionnaireResponse` / `Answer` | Response belongs to questionnaire and optional user, has answers; answer belongs to response and question and may reference an option. |
| `ReportType` / `ReportArchive` | Report type has many archives; archive belongs to report type, optional division, and uploader. Archive authorization is always internal. |
| `ActivityLog` | Append-only audit record with actor and polymorphic subject references. Do not expose mutation routes to ordinary users. |

Use model scopes for active records, ownership, division, workflow step, and public visibility, but keep authorization decisions in policies and actions. Avoid storing relationships in JSON; JSON is reserved for optional audit metadata only.

## 4. Roles and permissions

The initial role set is fixed:

| Role | Capability boundary |
| --- | --- |
| `mahasiswa` | Public site, own authenticated submissions, allowed guest-equivalent services, own files and timeline, applicant comments, questionnaires, notifications, and profile. |
| `super_admin` | Administrative LPKA staff for the MVP: all master data, users and permissions, administrative verification, content, questionnaires, report archives, system reports, audit logs, and authorized cross-division operations. No separate staff role is introduced. |
| `kepala_bagian` | Review and report/archive access for the user's own `division_id`; one role only, never one role per division. |
| `kepala_lpka` | Institution-wide submission review, statistics, system reports, and all internal report archives. |

Seed permissions by capability, including `view-submission`, `create-submission`, `verify-submission`, `review-division-submission`, `approve-head-submission`, `request-revision`, `reject-submission`, `manage-news`, `manage-questionnaires`, `manage-users`, `manage-services`, `manage-quick-links`, `manage-downloads`, `upload-report-archive`, `view-own-report-archive`, `view-all-report-archive`, `view-system-report`, and `manage-settings`. Add narrowly scoped permissions only when a concrete feature requires them.

Permission checks are only the first layer. Every sensitive action must also check:

- ownership for a mahasiswa's submission, files, comments, and responses;
- `division_id` for `kepala_bagian` records;
- workflow step and responsible role before an approval or revision decision;
- confidentiality for services such as counseling;
- record state and active master data;
- actor account status and authentication state.

Policies should cover submissions, files, comments, approvals, report archives, users, and administrative master data. Middleware may provide coarse route protection, but resource-level decisions remain in policies/actions. A `super_admin` bypass, if used, must be explicit and limited to administrative operations; it must not remove audit logging.

## 5. Division architecture

Create and seed these database records:

| Code | Name |
| --- | --- |
| `PMB` | Penalaran, Minat dan Bakat |
| `KWI` | Kewirausahaan dan Inkubator Bisnis |
| `KAL` | Konseling dan Alumni |

Division names and codes are master data, not authorization constants in controllers or Blade templates. `Division` is the source of truth for:

- the division assigned to a `kepala_bagian` user;
- the service type's responsible organizational unit;
- the submission's denormalized routing and reporting division;
- the division ownership of an internal report archive;
- division-level dashboard, filter, and reporting scopes.

When a submission is created, copy the service type's division into `submissions.division_id` as a routing/reporting snapshot. This prevents a later master-data edit from silently moving an historical submission. The service type remains the source of current configuration; the submission snapshot remains the source of historical ownership.

For a workflow step with `role_key = kepala_bagian`, resolve the responsible user by the submission's division and the `kepala_bagian` role. Do not encode PMB/KWI/KAL in role names. A user with `kepala_bagian` and a different `division_id` must fail policy checks even if a URL or request payload is altered.

Confidential services, especially counseling in KAL, use the same division scope plus a stricter confidentiality policy. Public statistics may expose only aggregated, non-identifying counts and must exclude confidential content.

An archive with a null `division_id` is institution-wide and is visible only to `kepala_lpka` and `super_admin`; a `kepala_bagian` cannot use a null division as a way around its own-division boundary.

## 6. Configurable service workflow architecture

### Configuration data

`service_types` is the service-level aggregate. It owns requirements and ordered workflow steps:

- `division_id` routes the service to its organizational unit.
- `allow_guest` controls whether unauthenticated submission is permitted.
- `is_confidential` activates stricter access and reporting rules.
- `is_active` controls whether new submissions can be started.
- `service_requirements` drives the upload form and validation; controllers and views do not hard-code document categories.
- `service_workflow_steps` stores `step_order`, `role_key`, display name, description, and required flag. `(service_type_id, step_order)` is unique.

The initial `role_key` values are responsibilities backed by the four roles: `super_admin`, `kepala_bagian`, and `kepala_lpka` (with the applicant represented by the submission creator rather than an approval step). A `kepala_bagian` step is always division-aware. A service may omit `kepala_lpka`; counseling may use a KAL `kepala_bagian` step followed by its approved follow-up process.

### Runtime behavior

1. Load the active service type, requirements, and ordered steps.
2. Validate that the actor can use the service and that required requirements are present at submission time.
3. Set the first applicable internal step as `current_workflow_step_id` when a submission leaves draft state.
4. Before every action, resolve the current step's responsible role and division, then authorize the actor through a policy.
5. On approval, write a `submission_approvals` row, append history, and move to the next configured step. If no step remains, mark the submission `COMPLETED` (and use `APPROVED` only for the approved terminal decision where the UI needs that distinction).
6. On rejection, record the approval decision and immutable history, then set `REJECTED`.
7. On revision request, record the decision and applicant-visible comment, set `REVISION_REQUIRED`, and retain the requesting step so the revised submission can return to the correct reviewer.

Workflow transitions must be implemented in actions/services and wrapped in database transactions. Use row locking or an equivalent concurrency guard so two reviewers cannot approve the same step at the same time. Do not embed a universal sequence such as “admin, division, head” in a controller.

To protect in-flight submissions, do not destructively reorder or delete a workflow step referenced by an existing submission or approval. Prefer deactivation or a deliberate configuration versioning strategy once workflow editing is implemented. This is a planning assumption because the ERD does not yet define workflow version tables.

The seeded examples are:

| Service | Ordered steps |
| --- | --- |
| Proposal Kegiatan | `super_admin` → `kepala_bagian` → `kepala_lpka` |
| Surat Peminjaman | `super_admin` → `kepala_bagian` |
| P2MW | `super_admin` → `kepala_bagian` for KWI → `kepala_lpka` |
| Konseling | KAL `kepala_bagian`/follow-up process, confidential, with no automatic Kepala LPKA step unless configured later |

## 7. Submission workflow

### Submission creation and tracking

- Use one `submissions` table for proposals, letters, PKM, P2MW, counseling, alumni services, and future service types.
- Authenticated submissions use `user_id`; guest submissions use the validated guest identity fields. Do not create separate proposal or letter modules.
- Generate a non-predictable public tracking code such as `LPKA-2026-A8F2D9` using a collision-checked random component. Keep it separate from the optional administrative document number.
- A public tracking request must require both the tracking code and an additional identity value such as email or NIM, and must be rate-limited. Do not expose sequential primary keys.
- Drafts are editable only by the owner or the guest session/verification flow. Submitted records are changed through workflow actions, not arbitrary model updates.

### Generic statuses and state transitions

Use the generic statuses from the PRD: `DRAFT`, `SUBMITTED`, `IN_REVIEW`, `REVISION_REQUIRED`, `REVISED`, `APPROVED`, `REJECTED`, and `COMPLETED`. The active responsible actor is determined primarily by `current_workflow_step_id`, not by role-specific status names.

The normal path is:

```text
DRAFT → SUBMITTED → IN_REVIEW → (REVISED → IN_REVIEW)* → APPROVED → COMPLETED
                                             ↘ REJECTED
```

The exact terminal status shown in the UI may be mapped to Indonesian labels, but the stored values stay generic and consistent across services.

### Actions and records

Each meaningful operation runs in a transaction and writes the records needed to reconstruct the decision:

- `CREATED` when a submission is created;
- `SUBMITTED` when the applicant completes required fields and files;
- administrative verification history and applicant-visible/internal comments;
- `REVISION_REQUESTED` and `REVISION_UPLOADED` for revision flow;
- an approval row plus `APPROVED`, `REJECTED`, or `COMPLETED` history for every decision;
- database notifications for applicant and next responsible actor where applicable;
- an audit log for important administrative actions.

Approval records remain separate from histories. Histories and audit records are append-only through ordinary application behavior and are not casually editable from the UI.

### Revision flow

Revision stays on the same submission. The requester records a reason in an `APPLICANT` comment, the submission becomes `REVISION_REQUIRED`, and the applicant uploads a new version for the affected requirement. The old file remains available to authorized internal users, while the latest version becomes current. After upload, the submission becomes `REVISED` and returns to the workflow step that requested the revision. This same-step return is the least destructive interpretation of the PRD's “kembali ke workflow yang sesuai”; a future service that needs a different return target should add an explicit transition configuration rather than hard-code an exception.

### Guest and authenticated paths

- Only active service types with `allow_guest = true` may accept guest submissions.
- Guest forms validate name, NIM where applicable, study program, faculty, email, phone, title, description, and service requirements on the server.
- Guest status lookup never exposes applicant data or internal comments and is protected by rate limiting and identity verification. CAPTCHA can be added for abuse-prone endpoints without changing the domain model.
- Authenticated mahasiswa may see only their own submissions, applicant-visible comments, current file versions, history appropriate for applicants, and notifications.

## 8. Private file storage architecture

### Disk and path strategy

Submission files, internal report archives, and other internal documents use a private Laravel disk. The existing local disk already points at `storage/app/private`; feature-specific directories should remain below that root, for example:

```text
storage/app/private/submissions/{submission-id}/{document-category}/{random-name}
storage/app/private/report-archives/{year}/{division-code}/{random-name}
storage/app/private/internal/{domain}/{random-name}
```

Do not run a public storage link for these paths and do not place them under `public/` or the public disk. A later deployment may use a private S3-compatible disk, but the application contract remains “private object, authorized download.”

### Upload and metadata rules

- Validate MIME type, extension, size, service requirement, category, and active submission state before storing.
- Generate randomized stored names; retain the original name only as metadata in `submission_files`, `downloads`, or `report_archives`.
- Store MIME type and byte size from the validated upload. Do not trust a client-supplied filename or content type.
- For each submission and requirement/category, increment the version and set exactly one version as `is_current`. Never overwrite an existing version.
- Perform database and storage work in a transaction boundary. If a database write fails after storage, remove the newly created object through a cleanup path; do not remove an older current version.
- Keep report archive metadata complete: report type, division, title, year, period, document number/date, description, original/stored names, path, MIME type, size, uploader, and timestamps.

### Download authorization

Download routes resolve a model through a policy before calling `Storage::download` or a streamed response. Policies check ownership, role, division, confidentiality, current workflow permissions, and archive scope. Internal files never use direct public URLs. Public `downloads` are a separate domain and can use a public delivery strategy only after their `is_active`/publication policy passes.

## 9. Security considerations

1. **Authentication:** retain Fortify's login, email verification, password reset, two-factor, passkey, and existing rate limits. Disable inactive accounts at authentication and action boundaries.
2. **Authorization:** use Spatie permissions for capability checks, Laravel policies for resource checks, workflow-step checks for decisions, and division/ownership checks for every read, write, and download. Never rely on hidden buttons.
3. **IDOR prevention:** use policy-authorized route model binding or scoped queries. A changed numeric URL must not reveal another student's submission, a different division's record, or an internal archive.
4. **Division isolation:** `kepala_bagian` can access only rows whose division matches the authenticated user's `division_id`. This applies to submissions, files, comments, statistics, and report archives.
5. **Confidentiality:** counseling and any `is_confidential` service use stricter policies and redacted/non-identifying public statistics. Internal comments are never sent to student dashboards, guest tracking, public endpoints, notifications intended for applicants, or public reports.
6. **Guest protection:** use unguessable tracking codes, email/NIM verification, validation, rate limiting, and CAPTCHA when abuse signals justify it. Return generic failure messages that do not confirm the existence of unrelated records.
7. **Upload safety:** enforce allowlists for extensions and MIME types, per-requirement size limits, randomized names, private storage, and authorization on every download. Do not render uploaded files inline unless the type and policy make that safe.
8. **Privilege escalation:** only authorized super administrators can manage roles, permissions, users, and configuration. Validate all role and division changes server-side and audit them.
9. **Request protection:** use Laravel CSRF protection, Form Requests, Livewire validation, mass-assignment protection, escaped output, secure session settings, and HTTPS in deployment.
10. **Auditability:** log login, submission creation, file upload, verification, status change, revision request/upload, approval, rejection, archive upload, user/role/permission changes, and important configuration changes. Audit logs are read-only to normal users and must not contain unnecessary confidential document contents.
11. **Operational safety:** use database transactions for workflow changes, indexes and pagination for large lists, eager loading to avoid N+1 queries, and backups that include private object storage and database metadata. Monitor failed jobs and storage cleanup.
12. **AI boundary:** do not add chatbots, embeddings, vector databases, automated approval/rejection, or any AI decision path in the MVP. Future AI must reuse the same authorization, ownership, division, and confidentiality checks and remain advisory only.

## 10. Testing strategy

The repository already uses Pest 5, the Laravel Pest plugin, `RefreshDatabase` for feature tests, and Laravel's standard test case. Extend that stack rather than adding another test framework.

### Test layers

- **Model/factory tests:** casts, relationships, active scopes, tracking-code uniqueness, version/current-file invariants, and status constants.
- **Policy tests:** each role's access to submissions, files, comments, approvals, and archives; ownership and division isolation; confidential service restrictions.
- **Feature tests:** authenticated and guest submission creation, requirement-driven validation, tracking lookup, workflow transitions, revision flow, approval/rejection, notifications, and authorized file downloads.
- **Authorization regression tests:** changing route IDs, division IDs, service IDs, or download paths must never bypass policy checks. Internal comments and report archives must remain inaccessible to students and guests.
- **File tests:** use `Storage::fake` for private disks, verify randomized paths and metadata, confirm old versions remain after revision, and confirm unauthorized downloads fail.
- **Master-data tests:** service type activation/deactivation, requirement ordering, unique workflow order, permission seeding, division assignment, and safe handling of referenced records.
- **Reporting tests:** aggregate counts exclude confidential content from public output and respect role/division filters; report archives remain separate from public downloads.
- **UI/Livewire feature tests:** validate form behavior, Indonesian validation messages where defined, responsive-oriented data states, and operational filters without replacing server-side tests.

### Required acceptance coverage

Before a phase is marked complete, the relevant suite must cover authentication, all four roles, one-role `kepala_bagian` division isolation, super-admin authorization, submission creation, guest submission, workflow transitions, revision, approval, rejection, file download authorization, applicant/internal comment visibility, confidential service access, internal archive restrictions, and audit/history creation. Tests must run under the supported PHP 8.4 and MySQL 8 environment before claiming production readiness.

## 11. Phased implementation plan

The phase boundaries follow the AGENTS.md and PRD order. Each phase ends with its own migrations, seeders, policies, tests, and UI work as applicable. Do not start the next phase automatically when one phase is complete.

### Phase 1 — Foundation

- Align the runtime to PHP 8.4.1+ and configure a MySQL 8+ development/test connection.
- Preserve and extend Fortify authentication; add the `User` organization fields and `Division` model.
- Verify and install Spatie Laravel Permission only after compatibility review.
- Add divisions, roles, permissions, seeders, user/division management foundations, and server-side policies/middleware.
- Add authentication, role, permission, division-isolation, and super-admin authorization tests.
- Keep the scope limited to foundation. Do not implement submissions, service workflows, public content, or report archives in this phase.

### Phase 2 — Service master

- Add service types, requirements, ordered workflow steps, active/deactivation rules, and super-admin management screens.
- Seed representative services for PMB, KWI, and KAL, including a confidential counseling service.
- Add validation for service configuration and tests proving workflows can differ by service type.

### Phase 3 — Submission core

- Add generic submissions, authenticated and guest creation, tracking-code generation, requirement-driven uploads, private storage, file metadata, versioning, histories, and comments.
- Add applicant dashboard views for own submissions and applicant-visible notes.
- Add tests for ownership, guest verification, file validation, private storage, versioning, history, and comment visibility.

### Phase 4 — Approval workflow

- Add super-admin verification, division review, optional Kepala LPKA review, revision, approval, rejection, completion, notifications, and approval records.
- Implement all transitions through transactional actions/services and enforce the configured current workflow step.
- Add transition, concurrency, audit, notification, and authorization tests.

### Phase 5 — Dashboards

- Build operational dashboards for mahasiswa, super admin, kepala bagian, and kepala lpka.
- Add role-aware tables, filters, timelines, status badges, and compact metrics. Keep division and confidentiality scopes in server-side queries.
- Validate responsive behavior and dashboard authorization with feature tests.

### Phase 6 — Public website

- Implement Beranda, Profil, Bagian, Layanan, Berita, Portal, Unduhan, Kontak, and public status lookup according to the approved navigation.
- Add database-driven pages/posts, quick links, and public downloads; keep report archives out of public navigation and URLs.
- Apply the institutional/editorial design direction and responsive Blade/Tailwind layouts.

### Phase 7 — Questionnaires

- Add the dynamic questionnaire builder, questions/options, public or authenticated access, responses, answers, active date windows, and basic results.
- Protect authenticated response data and ensure public reports do not expose identifying information without an approved rule.

### Phase 8 — Archive and reporting

- Add database-driven report types, private internal report archives, archive policies, filters, system statistics, and audit-log views.
- Enforce archive access exactly as specified: mahasiswa and guests have none; kepala bagian sees only their division; kepala lpka and super admin see all authorized records.
- Keep uploaded report archives separate from generated system reports and public downloads.

### Phase 9 — External integrations

- Implement SIAKAD, tracer study, e-learning, repository, SSO, or other integrations only when explicitly requested and scoped.
- Keep external links configurable and avoid coupling core submission authorization to an external service.

### Phase 10 — AI integration

- Start only after the MVP is stable and explicitly authorized.
- Any future assistant, recommendation, summarization, document check, archive search, or reporting aid must be advisory, permission-aware, confidential-data-safe, and incapable of automatic approval or rejection.

## Final planning summary

### Key architecture decisions

- Use a modular Laravel monolith with Blade/Livewire/Tailwind and thin controllers backed by actions, services, Form Requests, policies, notifications, and events where useful.
- Use exactly four roles: `mahasiswa`, `super_admin`, `kepala_bagian`, and `kepala_lpka`. `kepala_bagian` is one role differentiated only through `division_id`; super admin also performs administrative staff work during the MVP.
- Store divisions, service types, requirements, and workflow steps in the database. All services use generic `submissions`; no separate proposal, PKM, P2MW, or letter tables.
- Determine the active workflow stage with `current_workflow_step_id`, keep generic statuses, and store approval decisions separately from immutable history.
- Keep files private, randomized, validated, versioned, and downloadable only through authorized responses. Internal report archives are a separate internal-only domain and never public downloads.
- Enforce ownership, division, workflow, confidentiality, and permission checks server-side. Keep AI completely outside the MVP.
- Follow the institutional editorial UI direction with restrained borders, typography, whitespace, authentic imagery, operational tables, accessible contrast, and responsive layouts.

### Assumptions

- A service type is assigned to one division in the MVP, and its `division_id` is copied to each submission as a historical routing snapshot.
- A `kepala_bagian` workflow step resolves to a user with the same role and the submission's division. No division-specific role names are introduced.
- For revisions, the submission returns to the workflow step that requested the revision; a different return target requires an explicit future transition rule.
- `report_archives.division_id` may be nullable for institution-wide LPKA reports, while division-scoped archives must always match the uploader's authorized scope.
- MySQL 8 is the production source of truth; a test database may be selected for speed only if migration and authorization behavior is also verified against MySQL.
- Workflow definitions will not be destructively edited after they are referenced by live submissions until a versioning strategy is designed.

### Risks

- The current CLI is PHP 8.2.12, below the installed dependency requirement of PHP 8.4.1+, so Artisan and test results are currently unreliable until the runtime is corrected.
- Spatie Laravel Permission is required by the PRD but is not present in the current direct dependency list; compatibility and migration review must happen before Phase 1 implementation.
- Editing workflow definitions after submissions exist can invalidate current-step references unless the application prevents destructive changes or adds workflow versioning.
- Private local files require deployment, backup, and access-control discipline; a mistaken public link or bucket policy would expose sensitive documents.
- The public site, workflow dashboards, questionnaires, archives, and reporting are broad scopes. Strict phase gates are necessary to prevent a feature-complete-looking but weakly authorized implementation.
- The PRD names pages, announcements, and agenda content while the initial ERD models posts, categories, links, and downloads. Phase 6 must approve the missing content schema before those records are implemented; they must remain database-driven.
- The starter UI is a generic authentication scaffold, so the public editorial design and operational dashboards still require deliberate design work in their scheduled phases.

### Recommended first implementation phase

Start with **Phase 1 — Foundation**, beginning with the PHP 8.4.1+/MySQL 8 environment preflight. Then add the divisions table and seeds, the user `division_id` relationship, Spatie roles and permissions, the four role seeders, account/user management foundations, policies, division-aware middleware/scopes, and focused authorization tests. End the phase with a passing foundation test suite and stop there; do not add service types, submissions, files, or workflow transitions until Phase 1 is reviewed and accepted.
