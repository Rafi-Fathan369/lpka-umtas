# Proposal Workspace Refinement — 22 October 2026

Scope: refine the existing Proposal V5 form, detail, PDF review and administrative coordination. The generic submission domain, configurable service workflows, private versioned PDFs, notifications, archives and Proposal–LPJ H+7 remain authoritative. This revision does not add ADUM, digital signatures, roles, permissions, seeders or dependencies. Existing unrelated working-tree changes are preserved; no commit, push or merge is performed.

## Implemented behavior

- New V5 Proposal submissions require the current applicant profile's name, NIM, study program, valid email and valid WhatsApp number. The intake lists missing fields and links to profile settings. Drafts remain available. Both direct actions and HTTP requests enforce the requirement; posted identity cannot replace profile identity. An administrator's existing `requires_complete_profile` setting, including entry year when enabled, remains enforced.
- The five intake sections show profile identity, activity information, proposer category, configured document requirements and submission. Planned start/end dates and location are required at send time; end cannot precede start. The progress indicator reads actual profile, field/file and conditional organization completeness. Categories are Individual, Himpunan, UKM, BEM and Other. Organizations use active existing master records or a supplied organization name. Individuals need no organization. The existing ORMAWA master distinguishes UKM from Lembaga Mahasiswa; Himpunan/BEM both use the latter and no master category is invented.
- Proposal detail has four ordinary tabs: Ringkasan, Dokumen, Progres and Catatan. Tindakan appears only for a currently authorized reviewer or an authorized Admin with pending coordination. A single next-action panel follows the real role/state, including revision, coordination, date verification and LPJ status. Student draft send controls remain in Ringkasan. Documents, historical reviews, approvals, comments, outputs and authorized downloads remain accessible.
- Activity/LPJ controls appear after final Proposal ACC. The existing confirmation, Admin verification, configurable calendar-day deadline, 23:59:59 Asia/Jakarta boundary, late upload acceptance, linked LPJ uniqueness and independent Proposal ACC are preserved. Old proposals are not backfilled into a new obligation.
- The PDF workspace retains normalized per-page/per-version marks and original bytes. Three primary choices are ACC, revision and return to Admin; meeting, hardcopy, rejection and notes remain secondary choices. Only relevant fields are shown. Applicant-visible corrections and internal Admin instructions remain separate. Native custom dialogs describe the actual decision; browser confirm/alert is not used by the PDF decision controller. Proposal workflow forms reuse the existing custom dashboard dialog and fail closed if that dialog is unavailable.
- Save Draft Review persists incomplete review choices and annotation geometry privately for the same reviewer, document version and review epoch. It does not publish a review, change workflow/status/epoch, create approval/task or send a notification. The same owner can reload it. Other staff and applicants cannot read it. Optimistic draft revision, current-version/epoch checks and PDF digest checks prevent stale overwrites. A successful final decision marks the matching draft submitted; identical final retries reuse the original decision.
- Return to Admin records the required internal reason, retains the head step to resume, and moves the actual current step into the Admin queue. The existing coordination hold prevents an Admin from inventing a new final decision. Completing the coordination returns to the retained head step and notifies its reviewers, without rewriting approvals. Meeting/hardcopy holds retain their current reviewer until fulfillment.
- Admin follow-ups expose Menunggu, Dikerjakan and Selesai as real persisted operational choices. An explicit completion is allowed without forcing unnecessary printing stages. Earlier manually recorded physical/printing statuses remain readable; nothing becomes printed automatically. Audit/history and notifications remain transactional and retries do not duplicate completed operations.
- Student WhatsApp label is “Konfirmasi Pengajuan via WhatsApp”. Existing configurable contacts, official encoded wa.me links, manual sending and missing-number feedback remain intact. The detail controller now eager-loads the applicant phone as well as their name; previously the Admin contact button could wrongly report a missing number despite a complete profile.

## Additive schema and code

New migration: `database/migrations/2026_10_22_000001_refine_proposal_workspace.php`.

It adds nullable planned end, location, proposer category/name and a nullable retained review-step FK to submissions. `submission_review_drafts` stores submission/file/reviewer FKs, review epoch, PDF SHA-256, validated draft payload, optimistic revision, submitted time and timestamps. A unique file/reviewer/epoch constraint and restrictive references retain drafts and users required by history. Published annotations continue to use relational review/annotation tables. The draft payload is temporary editor state, not a replacement approval or annotation archive. Existing migrations, rows, approvals and PDFs are not rewritten.

New backend: `ProposalApplicant`, `SubmissionReviewDraft`, `SavePdfReviewDraftAction`, `SavePdfReviewDraftRequest`. Existing model/request/action/controller/routing/audit/user-retention code is extended only where these behaviors require it.

New views: `proposal-intake`, `proposal-activity-fields`, `proposal-category-fields`, `proposal-next-action`, `review-decision-form` under `resources/views/submissions`. Existing form/detail/draft/review/follow-up templates are refined. Existing sidebar SVG component gains consistent outline icons; the shared confirmation component accepts a specific title.

New frontend modules: `resources/js/proposal-workspace.js`, `resources/js/review-decision.js`. Existing PDF engine delegates decision/draft submission to the new controller; geometry/rendering/version behavior remains. `submission-review.css` adds responsive structured intake, functional state colors, compact decision controls and native-dialog styling with reduced-motion support.

## Verification

Verification uses PHP 8.4, the default SQLite `:memory:` test configuration, and a separately guarded MySQL `lpka_umtas_testing` connection. Tests run sequentially so fake private storage is not shared by competing test processes. Temporary test logs and helpers are outside Git. The source and actual test database are checked before MySQL RefreshDatabase tests; the working database is never reset.

| Check | Final result |
| --- | --- |
| Focused Proposal V5 | PASS: all 37 Proposal V5 cases are included in the final SQLite and isolated MySQL runs; 13 are new cases. |
| Full SQLite regression, final rerun | PASS: 1,294 tests, zero failed, 9,258 assertions, 283.422 seconds. |
| Guarded isolated MySQL workflows/submissions/authorization/backup selection | PASS: 223 tests, 1,546 assertions, 171.790 seconds; `lpka_umtas_testing`. |
| JavaScript controllers, PDF runtime/interaction/geometry and existing frontend regressions | PASS: 56 tests, zero failed/skipped. |
| Pint `--test` | PASS. |
| PHPStan `analyse --no-progress`, 512 MB | PASS: zero errors; no ignores or baseline added. |
| Production frontend build | PASS: `npm.cmd run build`, 40 modules, 6.61 seconds; local PDF.js worker/CMaps/fonts/WASM/color profiles/license copied. Non-blocking plugin timing notice. |
| Routes | PASS: 235 routes, no duplicate names; draft/save/source routes require authentication, verification and private responses; writes retain throttling. |
| Development migration | PASS: new migration Ran in batch 26; no destructive reset. |
| `git diff --check` | PASS after final documentation update. |

Development migration succeeded only after confirming `local`, MySQL, a loopback host, and configured/actual database `lpka_umtas`. Before/after snapshots of original columns show **60 existing business tables / 429 rows unchanged**, including master services, requirements, workflow, users, grants, approvals, histories, files and audit records. The new draft table is empty. Migration bookkeeping and runtime cache/session tables are excluded from the business comparison. No file bytes are written or removed by the migration. The initial read-only preservation attempt stopped before migration because an unscoped MySQL schema inventory included other local schemas; the helper was corrected to query the exact target schema before the successful migration.

Observed CLI limits are `upload_max_filesize=20M` and `post_max_size=20M`. HTTP/FastCGI limits need manual confirmation. A full-size 20 MB PDF plus multipart overhead requires a larger POST limit; no global PHP/server setting is changed by this UI/workflow task.

## Manual review and limitations

No browser session is available: computer-use inventory returned `apps: []`, `browsers: []`. Interactive desktop/mobile visual QA, keyboard focus, native dialogs, touch drawing, zoom and real multi-page PDFs remain manual checks; rendered feature responses and JavaScript controller tests do not replace these checks.

Check with controlled accounts: complete/incomplete student intake; all categories and real configured uploads; direct/division forwarding; head draft save/reload versus published decision; red/yellow/pen/comment marks after zoom and revision; applicant/internal visibility; Admin return queue, start/completion and head resumption; meeting/hardcopy coordination; ACC without automatic printing; activity date correction/verification; late and on-time linked LPJ; manual WhatsApp and empty contact state.

A single active reviewer step remains configurable per existing service. Drafts belong to the reviewing account, with no collaborative draft editing. Changing the review epoch invalidates old drafts for active editing; retained records are not deleted. Annotated PDF export is not added. Existing PDF MIME/signature validation is not a malware scan; deployment upload limits still apply. Full browser/device QA and institutional WhatsApp contact configuration remain separate tasks. A read-only local check confirms one active Super Admin, zero new draft rows and zero pending legacy return-to-Admin instructions. The Admin contact is currently unconfigured: set the institutional number through `/dashboard/pengaturan-pengajuan`; no private number is invented. Old return instructions, if present in another deployment, retain their earlier coordination behavior and records until explicitly completed. No historical queue or approval is backfilled. No live test submissions or dummy users are inserted by this revision.

## Scoped file inventory

This list is relative to the pre-task working tree, which already contained earlier uncommitted work. This refinement creates 14 files and modifies 28 existing files. It deletes no file. Backend tests add 13 cases in the existing Proposal V5 file; four new JavaScript cases cover decision/draft and intake behavior. Existing PDF interaction assertions are retained and extended for custom confirmation. No test is skipped or disabled.

Created:

- `app/Services/Submissions/ProposalApplicant.php`
- `app/Models/SubmissionReviewDraft.php`
- `app/Actions/Submissions/SavePdfReviewDraftAction.php`
- `app/Http/Requests/Submissions/SavePdfReviewDraftRequest.php`
- `database/migrations/2026_10_22_000001_refine_proposal_workspace.php`
- `resources/views/submissions/proposal-intake.blade.php`
- `resources/views/submissions/proposal-activity-fields.blade.php`
- `resources/views/submissions/proposal-category-fields.blade.php`
- `resources/views/submissions/proposal-next-action.blade.php`
- `resources/views/submissions/review-decision-form.blade.php`
- `resources/js/proposal-workspace.js`
- `resources/js/review-decision.js`
- `tests/Frontend/ReviewDecisionTest.mjs`
- `docs/PROPOSAL_WORKSPACE_REFINEMENT.md`

Modified:

- `app/Models/Submission.php`, `app/Models/SubmissionAdminFollowUp.php`
- `app/Services/Submissions/SubmissionProfileRules.php`, `ReviewInput.php`, `SubmissionWhatsApp.php`
- `app/Actions/Submissions/SavePdfReviewAction.php`, `UpdateAdminFollowUpAction.php`
- `app/Http/Controllers/Submissions/SubmissionController.php`, `SubmissionReviewController.php`
- `app/Http/Requests/Submissions/StoreSubmissionRequest.php`, `SaveDraftSubmissionMetadataRequest.php`
- `app/Services/Users/UserRetention.php`, `app/Services/Audit/AuditRecorder.php`
- `routes/submissions.php`
- `resources/views/submissions/form.blade.php`, `v5-draft-form.blade.php`, `v5-show.blade.php`, `review.blade.php`, `follow-up-item.blade.php`
- `resources/views/components/sidebar-icon.blade.php`, `dashboard-confirmation.blade.php`
- `resources/js/app.js`, `pdf-review.js`, `dashboard.js`
- `resources/css/submission-review.css`
- `tests/Feature/Submissions/ProposalV5Test.php`, `tests/Frontend/PdfReviewInteractionTest.mjs`
- `docs/WORKFLOW_V5.md`

No seeder, permission, dependency, institutional contact, production user or approval-history modification is introduced. The branch remains `qa/v1`; earlier deletions and unrelated working-tree changes remain untouched. The final Git review has 142 modified tracked files, 171 untracked files and two pre-existing deletions across all accumulated work, with no staged changes or automatic commit/push/merge.
