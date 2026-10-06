# Phase 3 — Submission Core

Phase 3 adds one generic submission domain on top of the verified Fortify, role/division, and service-master foundations. No approval decisions or Phase 4 transitions are implemented.

## Records and relationships

Migration: `2026_10_06_000007_create_submission_core_tables.php`.

| Record | Relationships and constraints |
| --- | --- |
| `Submission` | Nullable applicant user; service type; division snapshot; nullable current workflow step; files, histories, comments. Random unique tracking code; generic status enum; timestamps. |
| `SubmissionFile` | Submission, required service requirement, nullable uploader. Original/stored names, private path, detected MIME, byte size, version, current flag. |
| `SubmissionHistory` | Submission and nullable actor. Action, previous/next status, optional notes, creation timestamp only. Normal model updates/deletes are refused. |
| `SubmissionComment` | Submission and nullable historical actor. Exactly `APPLICANT` or `INTERNAL`. No edit/delete endpoints. |

Reverse relations were added to User, Division, ServiceType, ServiceRequirement, and ServiceWorkflowStep. Applicant account deletion is restricted while submissions exist, so deletion cannot turn an authenticated submission into a guest submission. Historical uploader/comment/history actors use nullable foreign keys with `nullOnDelete`. Submission/service/division/file dependencies use restrictive deletion. Referenced requirements cannot be deleted through the service-master policy or database constraint.

`is_confidential` is snapshotted onto submissions. Authorization treats either the snapshot or the current service flag as confidential; clearing a service flag cannot expose earlier confidential records. Service reassignment never changes a submission's original `division_id`.

## Creation and statuses

- Active, verified mahasiswa with `create-submission` can create their own submission. All applicant identifiers, division routing, tracking codes, and initial state are determined server-side.
- Active service and active division are required. Creation locks the service; file writes and sending lock the submission inside their transactions.
- A mahasiswa can save a `DRAFT` without every required document, upload new versions while it remains a draft, then send it once all required current files exist.
- Sending records `SUBMITTED` and `submitted_at`. The current workflow step stays null; no workflow definition is executed.
- Guest creation always sends immediately and requires all required files and the PRD identity fields: name, NIM, study program, faculty, email, WhatsApp number. Guest `user_id` stays null. The service must explicitly allow guests and remain available.
- The database reserves the full generic status vocabulary: DRAFT, SUBMITTED, IN_REVIEW, REVISION_REQUIRED, REVISED, APPROVED, REJECTED, COMPLETED. Phase 3 actions only produce DRAFT and SUBMITTED.

## Actions, validation, and authorization

Thin controllers delegate creation, submission, and uploads to `CreateSubmissionAction`, `SubmitSubmissionAction`, and `UploadSubmissionFileAction`. Database transactions cover the related records and history events. New storage objects are removed if their database operation fails; previous versions are retained.

Form Requests handle creation, replacement uploads, comments, and guest identity verification. `RequirementUploadValidator` is shared with the actions so bypassing a controller does not bypass requirement rules. Uploaded requirement IDs must belong to the selected service. Extension allowlists and size limits come from the requirement; MIME is detected from the stored bytes, independently of the client filename/header. ZIP-detected DOCX/XLSX/PPTX/ODT containers must contain their corresponding document markers. Unsupported file types and mismatched contents are rejected. Office containers are not extracted.

Policies:

- `SubmissionPolicy`: mahasiswa ownership, Kepala Bagian division isolation, active-account and capability checks; confidential records only for the applicant and responsible division head. Super Admin and Kepala LPKA can read ordinary records across divisions. Applicant file changes/submission are limited to owned drafts. Deletion is denied.
- `SubmissionFilePolicy`: download inherits submission authorization, including historical versions and confidentiality. No deletion endpoint.
- `SubmissionCommentPolicy`: inherited submission access; students cannot read or create internal notes. Internal users must also satisfy division/confidentiality restrictions. No edit/delete endpoints.

Existing roles and permissions are unchanged. There remains exactly one `kepala_bagian` role, distinguished by `division_id`. Fortify/passkeys and the existing account guard remain intact.

## Private file storage and versioning

Dedicated Laravel disk `submissions`:

```text
driver: local
root: storage/app/private
visibility: private
directory_visibility: private
serve: false
throw: true
path: submissions/{submission-id}/{requirement-document-code}/{random-name}
```

The disk is selected explicitly; changing `FILESYSTEM_DISK` cannot move these uploads to public storage. No public symlink, direct URL, or temporary URL is provided. Downloads use an authenticated policy-authorized controller, attachment disposition, `application/octet-stream`, `nosniff`, and private no-store caching. Original filename, randomized stored filename, content MIME, size, category, and uploader are persisted.

Replacement locks the submission row, increments that requirement's highest version, marks prior versions non-current, creates a distinct storage object, and appends `FILE_UPLOADED`. Database uniqueness protects `(submission_id, service_requirement_id, version)`. A nullable generated `current_requirement_id` with a unique submission/requirement key enforces only one current version while allowing multiple historical versions. Previous storage objects are never overwritten or deleted by replacement.

## Tracking, comments, and history

Tracking format is `LPKA-{year}-{24 uppercase hexadecimal characters}`, generated using `random_bytes(12)` (96 random bits), with a collision check and database uniqueness. It is separate from any administrative document number and is never derived from a numeric ID.

Guest lookup uses POST and requires the code plus a matching email (case-insensitive) or NIM (exact). It only queries guest-owned records and returns the same error for unknown codes and wrong identities. It does not create a download or edit session. Controllers pass an explicit result allowlist to the guest template, rather than a Submission model.

- Ordinary guest results: code, status, submission time, service name, applicant comments, and safe action/time history. No title, description, guest identity, document metadata/path, or internal comments.
- Confidential guest results: code, status, submission time only; no service name, comments, or history.
- Authenticated applicants: owned detail/files/history and applicant comments. Internal comments are filtered before rendering, and their individual view policy also denies applicant access.
- Normal application histories are append-only: `CREATED`, `FILE_UPLOADED`, `SUBMITTED`. Comment bodies and internal notes are not copied into history events or public timelines.

All submission pages use `PrivateSubmissionResponse`: private no-store caching, no-referrer, noindex/nofollow. Laravel web CSRF protection applies. Rate limits are 20 writes/minute per authenticated user, 5 guest creations/hour per IP, and 10 lookups/minute plus 60/hour per IP; failed attempts count too.

## Routes and UI

| Route | Purpose |
| --- | --- |
| GET/POST `/dashboard/pengajuan` | Own paginated list / create |
| GET `/dashboard/pengajuan/buat` | Database-driven service selection and form |
| GET `/dashboard/pengajuan/{submission}` | Authorized detail, all file versions, visible comments, timeline |
| GET `/dashboard/pengajuan/{submission}/riwayat` | Authorized history |
| POST `/dashboard/pengajuan/{submission}/kirim` | Send an owned complete draft |
| POST `/dashboard/pengajuan/{submission}/dokumen` | Add a version to an owned draft |
| POST `/dashboard/pengajuan/{submission}/catatan` | Authorized APPLICANT/INTERNAL note |
| GET `/dashboard/pengajuan/dokumen/{file}` | Authorized private download |
| GET/POST `/pengajuan/tamu` | Guest service form / creation |
| GET `/pengajuan/bukti` | One-time session-flashed tracking receipt |
| GET/POST `/pengajuan/cek-status` | Identity-verified guest status lookup |

Student navigation adds “Pengajuan Saya.” Indonesian pages use restrained tables, dividers, compact forms, responsive columns, and horizontal overflow for document lists. Existing starter layouts and institutional service-master pages are preserved. Internal users may open an authorized detail URL to read/comment; there is no internal work queue or approval dashboard in this phase.

## File inventory

Created:

- `app/Models/Submission{,File,History,Comment}.php`
- `app/Policies/Submission{,File,Comment}Policy.php`
- `app/Actions/Submissions/{CreateSubmissionAction,SubmitSubmissionAction,UploadSubmissionFileAction}.php`
- `app/Services/Submissions/{RequirementUploadValidator,TrackingCodeGenerator}.php`
- `app/Http/Requests/Submissions/{StoreSubmissionRequest,UploadSubmissionFileRequest,StoreSubmissionCommentRequest,TrackGuestSubmissionRequest}.php`
- `app/Http/Controllers/Submissions/{SubmissionController,SubmissionFileController,GuestSubmissionController}.php`
- `app/Http/Middleware/PrivateSubmissionResponse.php`
- Four matching `database/factories/Submission*Factory.php` files
- `database/migrations/2026_10_06_000007_create_submission_core_tables.php`
- `routes/submissions.php`
- `resources/views/submissions/{create,form,index,show,history,timeline,status,guest-layout,guest-create,guest-receipt,guest-tracking}.blade.php`
- `tests/Feature/Submissions/SubmissionCoreTest.php`
- `docs/PHASE_3_SUBMISSION_CORE.md`

Modified:

- `app/Models/{User,Division,ServiceType,ServiceRequirement,ServiceWorkflowStep}.php` — reverse relationships
- `app/Policies/ServiceRequirementPolicy.php` — protect referenced requirements
- `app/Providers/AppServiceProvider.php` — scoped rate limits
- `config/filesystems.php` — explicit private submissions disk
- `routes/web.php` — include submission routes
- `resources/views/layouts/app/sidebar.blade.php` — authorized student navigation
- `tests/Feature/ServiceMaster/ServiceMasterTest.php` — retain Phase 2 migration scope check after Phase 3 adds its tables

No new seeders or permissions are required; existing service requirements/workflows and four-role seeders remain in use. No sample submissions are seeded into development data.

## Verification

Verified using Herd PHP 8.4 and the existing MySQL environment, with CLI memory increased only for PHPStan:

| Check | Result |
| --- | --- |
| `php artisan migrate --force` | Phase 3 migration succeeded; all 12 migrations are marked Ran |
| Private disk probe | Actual write/read succeeded and temporary probe was deleted |
| `php vendor/bin/pint --test` | Passed |
| `php vendor/bin/phpstan analyse --memory-limit=512M --no-progress` | Passed, zero errors |
| Full `php artisan test --compact` on `lpka_umtas_testing` | 167 tests passed, 706 assertions, zero failures (45 new Phase 3 cases) |
| `npm run build` | Passed; existing optional fontaine fallback warning remains |
| `git diff --check` | Passed |

Development seed data was read back: four exact roles (one `kepala_bagian`), 18 permissions, three divisions, eight service types, 14 requirements, and 18 workflow definitions. No development submissions were seeded. Existing seeder tests remain in the full suite.

`SubmissionCoreTest.php` adds 45 cases covering student creation/form configuration, ownership, division isolation, inactive services/divisions/drafts, role restrictions, privileged-input rejection, guest rules/identity, unique tracking, identity verification and uniform failures, rate limits, confidential redaction, internal comment protection, requirement ordering/required flags, extension/MIME/size rejection, cross-service files, private authorized downloads, preserved versions, current-version constraints, failed replacements, histories, restrictive deletion, division snapshots, creation rollback cleanup, and absence of approval tables. Existing Phase 1/Phase 2 tests remain enabled.

## Assumptions and limitations

1. Students replace files only in DRAFT. Submitted records are locked against applicant mutation until a later, explicitly authorized revision workflow is implemented. Draft title/description editing and draft deletion are not added.
2. Confidential access is deliberately limited to the applicant and their submission's division head. Broad administrative/institutional permissions do not disclose counseling content. A different institutional confidentiality requirement needs explicit approval before widening this policy.
3. Guests receive status lookup, not authenticated download or replacement privileges. Lost codes have no recovery/email notification in this phase. The success receipt uses session flash, so applicants must save their code.
4. Master data remains configurable. Submission division/confidentiality and file category metadata preserve historical ownership/privacy. Requirements referenced by files cannot be deleted; editing requirement validation affects future uploads. Full service-configuration versioning is not added.
5. Rate limiting and CSRF are included; CAPTCHA, malware scanning, notifications, production storage backup configuration, and email verification for guest identity are not added. Deployment PHP/web-server upload/request limits must accommodate the chosen requirement sizes. MIME/container validation is not malware scanning.
6. Histories are append-only through normal Eloquent behavior and have no mutation routes. Trusted direct SQL/administrative scripts are outside this guarantee. No Phase 8 audit-log table is introduced.
7. No approval records/actions, request-revision/rejection/completion behavior, workflow execution, public website redesign, questionnaires, archives, reports, or AI are implemented. The next planned phase is Phase 4, only when separately requested.
8. On this Windows development filesystem, Flysystem's POSIX permission-based `getVisibility()` reports `public` for the real probe despite explicit private disk/write configuration. Application privacy is enforced by the non-public storage location, disabled serving on the submissions disk, and authorized download controller. POSIX permissions are not a substitute for Windows ACLs; inherited development ACLs were inspected without changes. Production must keep the private root inaccessible to its public document root and configure appropriate OS access controls.
