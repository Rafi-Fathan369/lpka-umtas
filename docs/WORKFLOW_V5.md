# LPKA UMTAS V5 — Proposal review and administrative coordination

Implemented on the existing `qa/v1` working tree, 21 October 2026. Existing uncommitted Phase 1–10, revisions, designs, account settings and service-photo work are retained. This change extends generic submissions rather than creating a second proposal/submission engine. No commit, push, merge, database reset, new role or permission is performed.

## Scope and configuration

V5 is explicit and forward-only: the additive migration gives every historical submission `proposal_v5=false`. An authorized Super Admin with existing `manage-settings`, `manage-services`, submission read and verification capabilities configures V5 at **Administrasi → Pengaturan Pengajuan & WhatsApp**. The Proposal service's existing settings panel also links there. No main sidebar menu is added.

Enabling requires the existing `PROP` service to be internal, STANDARD, nonconfidential, student-only, with an existing valid Proposal→LPJ configuration, a required PDF document up to 20 MB, and the ordered roles Admin → Kepala LPKA or Admin → Kepala Bagian → Kepala LPKA. The division route additionally requires that existing division step. Missing configuration produces validation errors; enabling never rewrites workflow definitions, creates fake services, renumbers old steps or changes old approvals.

Newly created proposals snapshot V5 and its two allowed routing flags. Changing the master later does not alter those snapshots or turn historical proposals into V5 proposals. On first administrative forwarding, the administrator chooses **Langsung ke Kepala LPKA** or **Kepala Bagian → Kepala LPKA** from those permitted flags. Selection, actor, time, business history and a safe audit event are recorded transactionally. Revisions retain the chosen route and return to the step that requested them. Other services retain their existing configured mandatory steps. V5 workflow role/order/required changes, additions and deletion are blocked once V5 submissions reference the definition.

V5 intake adds planned activity date and optional active ORMAWA to existing student identity/title/description/document fields. Identity comes from the authenticated account, not a client-supplied owner. Existing submission validation, private uploads, required documents, version retention, applicant comments and approval records remain authoritative.

## Decisions and coordination

The authorized current Kepala LPKA can submit **ACC, Minta Revisi, Beri Catatan, Minta Pertemuan, Minta Hardcopy, Tolak, Kembalikan ke Super Admin** through the PDF review screen. ACC/revision/rejection use the existing transactional workflow action and append existing approval records. Meeting/hardcopy/note/return are review operations, not invented approval decisions. Meeting time is entered/displayed in WIB and stored in UTC. Hardcopy records document and optional copies (1–50).

Every head decision/review creates a submission-bound administrative follow-up and generic database notifications for authorized administrators. A unique approval/review reference and a request UUID prevent duplicate tasks. Repeating an identical request UUID returns its existing review after authorization; changing payload/actor/submission/file with that key fails. The submission lock plus expected review epoch rejects stale decisions. Fresh actor checks reject inactive, unverified, mixed-role, revoked-capability, foreign-division and applicant attempts.

Administrative states are **PENDING, PRINTED, WAITING_PHYSICAL_SIGNATURE, PHYSICAL_HANDLED, DONE**. Intermediate states are optional, not mandatory ritual steps. An optimistic revision rejects stale concurrent updates; identical replay is a no-op and completed tasks cannot reopen through this interface. Each actual update appends business history, an INTERNAL comment retaining the supplied note, and a safe audit event. Completing a task never changes an approval or marks the proposal as a different decision.

Pending meeting, hardcopy and return-to-admin tasks hold the current head review. Admin marks fulfillment/DONE; the existing current head step remains and receives a review notification. No approval is inserted for fulfillment. Rejection and ACC remain terminal decisions; a note alone does not approve or reject. An ACC proposal remains **APPROVED** while administrative printing/physical handling is pending.

These follow-ups intentionally do not use Revision V2's issuer/one-assignee `internal_tasks` lifecycle: that domain requires draft preparation, approval, delivery and outgoing indexing and has a different exact-actor policy. Coupling it would introduce the deferred delivery flow and change its existing separation of duties. The small follow-up extension instead references the same generic submission, approval, review, history, audit, notifications, policies and document versions; no duplicate file or fake student submission is created.

## PDF review

One pinned frontend dependency, **Mozilla PDF.js (`pdfjs-dist` 6.4.299, Apache-2.0)**, provides the actual PDF parser/renderer and local worker. Node 24.15.0 satisfies the package's Node requirement. Sources: [official setup](https://mozilla.github.io/pdf.js/getting_started/), [official rendering examples](https://mozilla.github.io/pdf.js/examples/). Dynamic imports keep the PDF parser out of ordinary page startup. The build copies CMaps, standard fonts, WASM and license from the installed package into ignored local build output. No CDN receives uploaded documents.

The viewer has page navigation, fit-width/default zoom, zoom buttons, a compact tool toolbar, current-page comment panel and decision form. Tools: yellow rectangle highlight, red rectangle correction, freehand red pen, positioned comment and erase-own-unsent-mark. The applicant sees actual page overlays and positioned comments, with read-only controls. Original PDF download remains available; no misleading “download annotated PDF” button is added. Flattened annotated PDF export is deferred, as allowed by the request.

Coordinates and pen points are stored as 0–1 fractions relative to the displayed page, with explicit page number. Repainting after zoom/reload uses the same geometry. The server enforces tool allowlists, bounds, positive page range (1–1000), rectangle extent, comment text, at least two pen points, up to 300 marks and 500 points per mark. The viewer rejects marks outside the loaded document's page count and applies resource limits to canvas dimensions. A review references the exact `submission_file_id`, actor and creation timestamp and stores that file's SHA-256. The submitted expected digest/epoch must match current bytes/state. Replaced, foreign or noncurrent versions cannot receive a new review. Old versions retain their review; coordinates never silently transfer to the replacement.

Unsent marks live in the current page session until the reviewer submits; they are not claimed as server autosave. On failed form validation, the posted draft geometry can be restored. Once submitted, review/annotation model updates and deletes are rejected and no mutation endpoint exists. Historical annotations are paginated by review (10 review records per viewer history page); submission notes/tasks use 15-row pagination and the task inbox uses 20 rows.

The PDF source is served only after verified authentication and submission authorization, with a matching file/submission relationship, private namespace and real-path containment, positive bounded size, detected PDF MIME and signature. Headers are private/no-store, inline PDF and nosniff. Source paths are never returned. PDF.js evaluation/XFA are disabled and no PDF action/link execution layer is installed. The viewer creates comments using DOM `textContent`; Blade/JSON escaping protects stored text. SHA-256 is integrity checking, not an electronic signature or a privileged-DB tamper-proof ledger.

## Confidentiality and WhatsApp

`admin_instruction` is always internal to authorized Super Admin/Kepala LPKA. Applicant-facing review messages and geometry have explicit APPLICANT/INTERNAL visibility. Revisions, rejection, meeting and hardcopy requests must be APPLICANT so the student can act; their Admin instruction still remains private. Student and division-head responses exclude internal review geometry/text and Admin instructions. Existing internal submission comments retain their existing policy. Notifications contain generic event/status/submission references, not instructions, annotations, filenames or file bytes. Opening notifications continues to recheck submission permission.

**Kontak WhatsApp Pengajuan** stores one active recipient name/normalized phone. Admin can choose an active verified capable Admin account's number or enter it manually, change it and test a link. Invalid numbers/accounts fail validation; no personal number is hardcoded or invented. `08…` becomes `628…`, `+62` is normalized and final numbers contain 8–15 digits. Contact/permission-sensitive settings are reauthorized server-side and safely audited without phone values in audit metadata.

Student Proposal/revision/linked-LPJ pages show **Konfirmasi via WhatsApp**. LPJ upload redirects to the existing parent proposal, with a flash reference ensuring the button uses the actual new LPJ number rather than the parent number. Kepala LPKA sees **Kabari Admin via WhatsApp**; authorized Admin sees **Kabari Mahasiswa via WhatsApp**, taking the student's profile phone. The label/message uses the actual submission/tracking reference and generic action; no private file, login token, counseling content or internal instruction is embedded. Confidential services receive no button. Missing/invalid numbers show an explicit message while website notifications continue.

All links are encoded `https://wa.me/` URLs with new-tab/noopener/noreferrer safeguards. Testing/opening a link never claims delivery, sends from the server or changes submission validity. No WhatsApp API, paid integration, automatic send or new chat engine is added.

## LPJ, archive and retained history

The existing ProposalFollowUp snapshot, student actual-end confirmation, Admin correction/verification, configurable calendar-day deadline and 23:59:59 Asia/Jakarta boundary remain. Deadline derives from actual activity end, not ACC/verification time; late upload remains permitted and marked. LPJ creation still locks the parent link, prohibits duplicates/free intake and uses the existing LPJ workflow. No LPJ obligation is added to SK, correspondence, counseling or historical proposals.

Existing administrative indexing references the same retained proposal/LPJ file versions. Reviews, annotations and follow-ups reference those versions rather than copying bytes. Backup database export includes the additive tables; no new physical disk/domain is needed. User-retention references include review authors, follow-up handlers and contact editors so account deletion cannot erase attribution. Privileged database edits can still bypass Eloquent guards; no new retention/purge tool is added.

## Schema and deployment evidence

Migration `2026_10_21_000003_add_submission_review_coordination.php` adds display-independent routing flags/epoch to existing service/submission tables and creates `submission_reviews`, `submission_pdf_annotations`, `submission_admin_follow_ups`, `submission_contact_settings`. Foreign keys retain submissions/files/approvals/reviews; historical optional actor references null on privileged deletion. Unique UUID/review/approval/key constraints prevent ordinary duplicates on SQLite and MySQL without vendor-specific collation/generated syntax. No older migration was edited.

Local execution verified Laravel local environment, loopback MySQL, configured database and actual `SELECT DATABASE()` equal **lpka_umtas** before applying only this migration. Original-column hashes/counts matched across **15 tables / 280 rows** before/after, including users, roles, grants, service configuration, submissions, histories, approvals, identities and audits. Existing PROP already has the three required roles, active division and valid LPJ configuration. No migration reset, truncate, old approval update or working test fixture is used.

After the full SQLite suite passed, the existing settings action enabled V5 and both routes on local PROP, attributed to the active verified capable Super Admin. It changed only the three V5 master flags/update timestamp and appended two safe audit events (existing service save plus V5 configuration). Hash comparisons verified **20 other business tables / 104 rows**, every other service and the entire old audit prefix unchanged. Existing submission snapshots remained unchanged. No review/task/student/submission/photo fixture was created on development. A WhatsApp contact is **not configured** because no institutional number was provided; administrators can supply it through the implemented settings UI.

## Verification

| Check | Final result |
| --- | --- |
| Full default SQLite regression | **PASS: 1,281 tests, zero failed, 9,118 assertions; 301.051 seconds.** |
| Guarded isolated MySQL regression | **PASS: 210 tests, zero failed, 1,406 assertions; 230.800 seconds.** Submissions, V5, H+7, workflow, master authority, user retention and backups. |
| Full frontend tests | **PASS: 52 tests, zero failed/skipped; 3.195 seconds.** Includes actual interaction-controller pointer/erase/submit/reload behavior, geometry across zoom and a real PDF.js parse. |
| Pint | PASS: full `php vendor/bin/pint --test`. |
| PHPStan | PASS: zero errors, full configured paths, 512 MB; no new baseline or ignore. The initial five findings were fixed with correct list normalization, return type documentation and safe nullable display access. |
| Production build | PASS: `npm.cmd run build`, 7.77 seconds; local worker, CMaps, fonts, WASM, ICC profiles and license copied. Existing optional Fontaine/plugin timing notices are non-blocking. |
| Routes / migrations | PASS: 234 routes, seven V5 routes, zero duplicate names. All migrations Ran; the new migration is batch 25 on development. |
| Local HTTP asset smoke | Catalogue, local PDF module worker and standard font return 200. Worker MIME is `application/javascript`; standard font is `font/ttf`. This is an HTTP asset check, not browser visual QA. |
| Git checks | `git diff --check` PASS after final documentation. Branch stays `qa/v1`; existing unrelated working changes retained. `.env` is ignored. No staging, commit, push or merge. |

Initial full SQLite regression: **1,279/1,281 passed**, 9,109 assertions. It identified an omitted V5 user-reference retention mapping (fixed in `UserRetention`) and a new unverified-user fixture whose `update(email_verified_at)` was ignored by existing mass-assignment rules (fixed using an explicit fixture force-fill). The earlier focused run's invalid division fixtures/default-column snapshot comparison were corrected without weakening authorization assertions. No tests are disabled or skipped to hide failures. The complete final rerun above passed.

The MySQL launcher and child bootstrap separately verified loopback host, testing environment, configured database and actual `SELECT DATABASE()` equal **lpka_umtas_testing** before any RefreshDatabase test. Credentials were passed in process memory and not printed/saved. MySQL ran after SQLite, with separate compiled views and no competing fake-storage tests. Both used Herd PHP 8.4 / 512 MB and disabled CLI OPcache to avoid the existing Windows mapping issue. Direct Pest executes the installed Laravel/Pest test stack; the default SQLite configuration is retained.

Browser inventory returned **apps=[] / browsers=[]**. Interactive desktop/mobile QA is pending. Automated controller/geometry/PDF parsing checks do not certify the visual layout or physical-world communications.

Handoff: V5 is implemented and automated checks pass; it is ready for code review and controlled manual acceptance, not certified production readiness. Configure the institutional WhatsApp recipient and perform the real-document/device checklist before release. No further business module or later phase was started.

## Manual acceptance and limitations

- Configure one approved WhatsApp contact; no number is supplied automatically. Verify URL/message in WhatsApp Web/mobile and send only to an authorized QA contact if desired.
- Test both allowed Proposal routes, own/foreign division heads, review-request hold/resume, each head action, an Admin fulfillment and concurrent/stale browser tabs with controlled nonconfidential data.
- Inspect real PDF fonts/images, portrait/landscape pages, mouse/touch freehand, highlight/comment positions at multiple zooms, old/new versions, keyboard focus, mobile scrolling, toolbar states, failed PDF loading and reduced motion. Node's real PDF parse and simulated pointer/controller tests do not replace browser rendering QA.
- Signed/encrypted/damaged PDFs or extreme page dimensions may fail review rendering; use a valid readable PDF. No digital signature, stamp, PDF rewriting or malware-scan claim is introduced. Unsent drafts are not durable across navigation; save the review to preserve it. PDF review is bounded to 1,000 pages and 20 MB.
- The local worker/CMaps/fonts/WASM require production build output. Run `npm run build` before using these assets with the development server. An environment that omits native optional Node packages may need them for the Node PDF parser test; browser rendering uses the local worker.
- No full-text PDF search, text-selection-based highlight, annotated-PDF export, task reassignment/cancellation, real-time chat, new ADUM account/routing/API, physical delivery integration, electronic signature or paid WhatsApp API is implemented. Existing V2 delivery and correspondence functionality is retained without expansion.
- Database transactions and file hashes cannot prevent privileged database/filesystem changes or abrupt process termination. No concurrent stress/load or production readiness claim is made. Release remains subject to real-document browser QA and institutional contact configuration.

## File inventory

Created: the additive migration; `SubmissionReview`, `SubmissionPdfAnnotation`, `SubmissionAdminFollowUp`, `SubmissionContactSetting`; `ProposalV5`, `ReviewInput`, `SubmissionCoordination`, `SubmissionPdf`, `SubmissionWhatsApp`; `SavePdfReviewAction`, `SaveSubmissionSettingsAction`, `UpdateAdminFollowUpAction`; `SavePdfReviewRequest`, `SubmissionSettingsRequest`, `UpdateAdminFollowUpRequest`; `SubmissionReviewController`, `SubmissionCoordinationController`; submission views `v5-show`, `v5-draft-form`, `review`, `settings`, `follow-ups`, `follow-up-item`, `whatsapp`, `admin-coordination-panel`; `submission-review.css`; `review-geometry.js`, `pdf-review.js`, `pdf-runtime.js`; `scripts/copy-pdf-assets.mjs`; `ProposalV5Test.php`, `ReviewGeometryTest.mjs`, `PdfReviewInteractionTest.mjs`, `PdfRuntimeTest.mjs`; this document.

Modified: `Submission`, `ServiceType`, `ServiceWorkflowStep`, `SubmissionPolicy`; create/submit-facing metadata, advance/verify/complete/revision actions and Form Requests/controllers; `ProposalLpjController` flash destination; `UserRetention`; `AuditRecorder`; submission routes/navigation/intake/detail/history, service settings link, administration directory and Admin dashboard panel; shared outline icons and CSS/JS entries; `package.json` / lock for PDF.js and build asset packaging. No existing file is deleted by V5. No new seeder/role/permission or credential change.

## 22 October 2026 — Proposal workspace refinement

The subsequent intake, private review-draft, conditional decision UI, custom confirmation and real return-to-Admin queue changes are documented in [PROPOSAL_WORKSPACE_REFINEMENT.md](PROPOSAL_WORKSPACE_REFINEMENT.md). The verification above remains the historical V5 baseline; the refinement document records its own final checks. No historical approvals or Proposal–LPJ rules are replaced.
