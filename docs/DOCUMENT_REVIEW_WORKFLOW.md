# Pemantauan pengajuan, koreksi PDF dan salinan bertanda tangan

25 October 2026. This change resumes the existing generic internal submission workflow on `qa/v1`. It does not restore the retired Proposal V5/LPJ engine or its old mutation URLs. It adds no ADUM routing, role, permission or automatic decision. Existing uncommitted dashboard, homepage, ORMAWA content and upload-runtime work is preserved.

## Root findings and resulting behavior

The query/policy already allowed staff to retain authorized reads after forwarding. However, the queue primarily exposed the actor's current turn, and only Super Admin had visible scope tabs. All three reviewer roles now have **Semua Pengajuan** and **Antrean saya**. All includes submitted, in-review, revised, revision-required, approved, completed and rejected records, with status/search filters. Queue remains limited to the actor's real current step. Division/confidentiality predicates are applied before filters; this is not a permission expansion. Finished records display a finished stage instead of “Tahap belum ditentukan”.

The historical PDF review implementation was present in documentation and Git commit `1a2ffbe`, but its code/dependency had been removed from the active application. Its `submission_reviews` and `submission_pdf_annotations` tables remain. The reusable immutable models, PDF path validation and normalized drawing/viewer geometry are reused. New generic routes under `pemeriksaan-pdf` serve ordinary internal submission PDFs. Old `/review`, Proposal/LPJ and follow-up mutation URLs remain retired. Correspondence retains its separate existing handling; its review/signing is not widened by these routes.

Each PDF has a large reader with page/zoom controls and a compact correction toolbar: yellow highlight, red box, pen, positioned comment and erase-own-unsaved-mark. Current Admin, own-division Kabag or Kepala LPKA can review only at their configured workflow step. Earlier/current versions remain readable to authorized applicants and staff. Published marks are immutable and attached to the exact file/version plus SHA-256. Other applicants and foreign division heads cannot access them. Internal reviews are filtered from applicant queries before rendering.

The decision form contains one action choice, one short note and one submit button. ACC needs no note. Revision needs a mark or a short explanation; when marks alone are used, the backend records a concise applicant instruction directing them to the corrected PDF. The revised requirement is the current PDF's actual service requirement. Rejection retains a required explanation. The existing configurable workflow, approval records, revision requirements, notifications, completion and archive hooks perform the transition transactionally. A new review epoch is advanced on every ordinary reviewer decision; stale turn/version/digest payloads fail. A request UUID/hash makes identical retries idempotent, without duplicate reviews, approvals or notifications.

Ordinary detail retains documents and visible progress. The long non-PDF decision form, extra notes, past decision list and history are optional native disclosure panels. No history or note is deleted. Existing non-PDF services can still use their normal decisions. Successful verification/decisions return to the detail so the user can see the resulting stage and WhatsApp action.

## Tanda tangan dan stempel: Kepala LPKA dan gambar tersimpan

**Current policy, per the latest user request:** only an active, verified **Kepala LPKA** with `approve-head-submission` can place signature/stamp images after their own actual final approval. The configured last step must be Kepala LPKA, its matching approval must be recorded, and the submission must be approved/completed with no current step. Kepala Bagian, Super Admin without the head role, students, a different final approver, mixed student/division-head accounts and premature requests are denied server-side. The earlier temporary Kabag signing policy below is historical and has been withdrawn for new actions. Old copies and approvals remain intact. Signing is optional and does not replace or advance an approval. No normal ACC automatically places an image.

The head configures their own signature and optional stamp once in **Pengaturan Akun → Tanda tangan & stempel**, then reuses those private immutable images. The PDF reader has no file picker. After the final ACC the head selects each position tool and drags a box on the desired page. A simple checkbox can omit the configured stamp for that particular copy. The local preview preserves image aspect ratio inside the normalized box. The form requires explicit authorization/preview confirmation before saving. Replacing the configured image creates a new version and never changes old signed PDFs. No automatic stamp, fabricated image, public asset URL or server-to-WhatsApp transmission is added.

FPDI/FPDF imports the original pages and places the uploaded images at the supplied normalized page coordinates, retaining portrait/landscape page dimensions and image proportions. The server generates the resulting bytes; it does not trust an uploaded “signed PDF” from the client. Original applicant bytes, current-version markers, previous review marks and approval records are not overwritten. The resulting immutable copy is a separate reference available on the existing authorized submission detail. Review corrections remain separately viewable; they are not printed into this signature copy. The interface states this distinction.

This is **an image-based signature/stamp**, not certified electronic signing, a cryptographic signature, legal validity certification or an external trust service. No signing operation has been performed on a real institutional document by this implementation task. The head must choose authorized real assets themselves.

Initial additive table/migration: `submission_document_endorsements` / `2026_10_25_000001_create_submission_document_endorsements.php`. Restrictive FKs link submission, source file, recorded approval and signer. It stores request UUID/hash, source/output digests, randomized private output/signature/stamp paths, output size, normalized placement metadata and creation time. A unique source-file/approval pair prevents accidental duplicate copies; a successful copy is immutable through normal application operations. Placement corrections after final save require a separately designed replacement/version action; the current UI deliberately requires preview before saving.

Follow-up migration `2026_10_25_000002_add_source_endorsement_to_document_endorsements.php` adds only nullable `source_endorsement_id`, a restrictive self-reference. The later head copy imports the prior authorized copy for the same original file and current approval cycle, preserving the division signature/stamp. Its original digest and actual copy digest are checked before use; the parent is selected server-side, never from a request. Earlier copies and original bytes remain intact. A revision/rejection cutoff or a new source-file version prevents reuse of an old-cycle signature. Existing records retain a null parent; no historical row is rewritten. The original migration was not edited.

Files use `endorsements/{submission-id}/{40-random-hex}.{pdf|png|jpg}` on the existing private submissions disk. Images are PNG/JPG, at most 4 MiB and 3000×3000; SVG/executable/mismatched data is rejected. PDF signing is limited to ordinary supported PDFs, at most 20 MiB/300 pages with bounded page dimensions. Encrypted/unsupported parser formats fail with a controlled validation message. AcroForm or document-permission catalogs are refused, preventing silent flattening of interactive forms or existing signature permissions. This is not a malware scanner or a full forensic signature detector.

The root submission/file rows are locked during each mutation; actor/turn/version/final approval are rechecked. State, review, history, audit and endorsement metadata are transactional. Failed output/storage/audit writes remove newly written bytes only; configured images are reused and not deleted on a signing failure. Abrupt process termination can still leave an orphan file; existing retention/backup behavior is preserved. Output downloads reauthorize the submission, check the generated namespace and digest, and stream private/no-store attachments. Raw configured-image previews require the active verified head owner and current version; other staff, applicants and guests cannot fetch them. Backup reference auditing includes all retained image versions and endorsement outputs, while pre-change backups remain supported.

Registered audit events include existing `PDF_REVIEW_SUBMITTED` and new `SUBMISSION_PDF_ENDORSED`. Metadata contains no signature bytes, image paths, private notes or applicant content. User retention explicitly includes the endorsement signer FK, so attribution remains covered by the existing retention policy. Model guards retain published review/annotation/endorsement rows; privileged direct database edits remain outside these guards.

## WhatsApp manual

The existing single active `SubmissionContactSetting` and `SubmissionWhatsApp` normalizer/link helper remain the source. Student detail offers **Konfirmasi Unggahan via WhatsApp** after a real upload/send; reviewer detail offers **Kabari Admin via WhatsApp** after that actor has an actual approval/revision/rejection record. Prefill uses the real service/tracking code and, for students, their own name; reviewer wording distinguishes approval of their own stage from final institutional approval. No filename, private URL, token, NIM, review text, instruction or confidential service content is included. Confidential submissions have no such prefill.

Links use `https://wa.me/`, URL encoding, `target="_blank"`, `rel="noopener noreferrer"` and the configured active Admin number. Opening a link is not treated as sent; sending remains the user's action. Missing/inactive contact or missing recorded upload/action yields no broken button. No API, automatic message or new sidebar menu is added.

## Dependencies, schema and preservation

- `pdfjs-dist` 6.4.299: local viewer/worker and bundled CMaps/fonts/WASM/ICC/license assets; lazy loaded only on the reader. Its Node requirement supports the installed Node 24.15.0. PDF JavaScript evaluation/XFA are disabled in the reader.
- `setasign/fpdi` 2.6.9 + `setasign/fpdf` 1.9.0: server-generated PDF copies, compatible with PHP 8.4. No external PDF service receives files. FPDI is MIT; FPDF is permissive; PDF.js is Apache-2.0. Sources: [PDF.js](https://mozilla.github.io/pdf.js/getting_started/), [FPDI requirements](https://manuals.setasign.com/fpdi-manual/v2/installation/), [FPDI package](https://packagist.org/packages/setasign/fpdi).
- Migration was guarded by `local`, loopback MySQL and configured/actual database `lpka_umtas`. It succeeded with all row hashes/counts unchanged in 16 protected user/role/permission/service/workflow/submission/approval/history/file/comment/review tables. The new live endorsement table is empty. No user, service, workflow configuration, real test submission, approval or uploaded source was inserted/edited/deleted in the development database.
- No seeder, role, permission, .env or upload-runtime configuration change. Earlier work is retained; no commit, push or merge.

Dependency audits also report existing unrelated issues: one medium Livewire advisory and npm's existing toolchain advisories (including critical/high entries involving Vite/Vite Plus/concurrently and transitive packages). The new PDF packages are not the reported vulnerable packages. No audit ignore/security bypass or broad dependency upgrade was applied. These findings remain a deployment/release follow-up; the application is not declared production ready.

## Initial implementation verification and remaining checks

Initial focused reader/workflow/endorsement suite: 14 cases, 103 assertions, all passed. Additional completion/form-preservation/browser-string cases are included in the final regression below. New frontend interaction/geometry tests exercise actual drawing, erase-own-only behavior, reload/zoom coordinates, image placement, missing-position blocking and normalized placement submission. Tests use generated QA PDFs/images, not private uploaded documents.

| Check | Result before the save-decision follow-up |
| --- | --- |
| Full default SQLite regression | PASS: **1,522 tests, zero failed, 11,850 assertions, 539.013 seconds**. Explicit SQLite `:memory:` and a separate compiled-view directory; no live database resets. |
| Frontend tests | PASS: 95 tests, zero failed/skipped. |
| PHPStan | PASS, zero errors, 512 MiB, no baseline/ignore added. |
| Pint | PASS, full `php vendor/bin/pint --test`. |
| Production build / local worker assets | PASS: 48 modules, 9.92 seconds; worker, CMaps, fonts, WASM, ICC and license copied locally. Existing optional font fallback/plugin timing notices are non-blocking. |
| Generated PDF page/position visual QA | PASS: actual action-generated two-page test copy rendered and inspected with PyMuPDF (Poppler unavailable). Portrait/landscape dimensions and text preserved; signature/stamp rectangles match expected normalized placement within 0.2 PDF points. Generated QA images are geometric test marks, not real signatures. Interactive browser QA remains separate. |
| Routes / git diff / preservation | PASS: 260 routes, no duplicate names, five authenticated/verified/private document routes with write throttles. Final diff/UTF-8 and previous-work preservation checks passed. |

The initial full run passed 1,519/1,522 cases. It exposed the new signer FK missing from the retention registry and an old test that rejected completed-status filtering. Both were fixed; invalid draft filtering and division isolation assertions remain. One public-profile render failed because a concurrent build temporarily replaced its font CSS; build and regression are now serialized. The affected management/public-view/document suite then passed **51 tests / 428 assertions**. The actual final-head endorsement case was also rerun for output capture and passed **1 test / 18 assertions**. The successful final full rerun supersedes the initial result; no tests are skipped, disabled or removed. A final PHPStan check of the added retention mapping also passed. The last frontend run passed all 95 cases after unsaved-change guards were added for ordinary and Livewire navigation.

Local HTTP smoke after the final build: login returned 200, an anonymous document-reader request redirected to login (302), and the built PDF worker, license and an actual bundled standard-font asset returned 200. The localhost server was restarted hidden at the same address because no port-8000 listener remained. This is transport/authentication evidence, not interactive viewer QA. Generated PDF QA output and test logs remain outside Git. No concurrency stress test or separate MySQL regression run is claimed for this change; working MySQL verification covers only the guarded additive migration/preservation check.

Interactive browser/device QA remains **pending**: CUA inventory returned `apps: []`, `browsers: []`. Automated controller/DOM/geometry tests do not establish real touch, typography or canvas behavior on a phone. Before institutional use, check all three staff roles and the applicant, same/foreign divisions, old/current PDFs, page/zoom/reload, yellow/red/pen/comment marks, final head-only image placement/confirmation/download, generated output proportions, manual WhatsApp with changed/missing number, and reduced motion. No head signature/stamp is uploaded for the user automatically. PDF export compatibility is intentionally bounded as described above; encrypted PDFs, interactive forms, certified electronic signatures and old retired Proposal/LPJ routing are not reintroduced.

## Save-decision bug follow-up — 25 October 2026

Root cause was reproduced in two parts:

1. The four most recent uploaded PDFs use compressed cross-reference/object streams. The free FPDI parser rejected them with `CrossReferenceException::COMPRESSED_XREF` (267), even though PDF.js could display all five pages. This parser limitation is documented by [SetaSign](https://manuals.setasign.com/fpdi-manual/v2/limitations/).
2. The reader fetches its PDF through a GET route. Without an AJAX header, Laravel records that source route as the session's previous URL. Private pages intentionally send `Referrer-Policy: no-referrer`, so a validation failure fell back to that previous URL instead of the reader. The resulting response opened the PDF source rather than showing validation feedback. The regression test explicitly asserts the previous source URL before attempting an invalid decision; both FormRequest and action-level errors now return to the reader.

`ReadableReviewPdf` now opens ordinary PDFs directly and uses QPDF only for compressed object tables. It expands a temporary **private** copy, passes it to FPDI, and closes/removes it on success and ordinary failure. Original file paths, bytes, version markers and SHA-256 remain unchanged. Processes use argument arrays, disabled output, a 30-second timeout and an 80 MiB output bound. No external service receives document bytes. A missing/broken QPDF executable yields controlled validation with no review/approval writes; that failure and cleanup are tested.

The installed local runtime is **QPDF 12.4.2**, official Windows MSVC64 ZIP from the [QPDF release](https://github.com/qpdf/qpdf/releases/tag/v12.4.2). Its downloaded SHA-256 was verified against GitHub's release digest: `db87077e683630c1217e0e8f9a20a9749d952ab676e881c3689187763a5de25d`. The private, ignored installation is `storage/app/tools/qpdf/distribution/bin/qpdf.exe`. `config/document-review.php` uses that Windows path or `qpdf` on Linux; another deployment can set `QPDF_BINARY` to its installed executable. Deployments/CI that handle modern PDFs must install QPDF; the compressed-PDF test actually runs it and is not skipped. No `.env`, Composer or npm dependency change was needed for this follow-up. QPDF's [object-stream conversion](https://qpdf.readthedocs.io/en/stable/cli.html) supplies the parser compatibility.

Decision and signature forms now submit with CSRF-protected, same-origin JSON requests. Validation, expired-session, conflict and connection errors stay in the viewer. Corrections, text and selected image files remain in the open page for correction/retry. Pending requests disable the save button, and existing UUID/hash idempotency prevents duplicate decisions on retry. Success explicitly returns an authorized application URL and a success message; only explicit download links return files. The normal HTML fallback also redirects validation to the reader. PDF.js source requests now identify themselves as AJAX so they do not replace the previous page. Native save-confirm prompts were removed; the signature authorization/preview checkbox remains.

After an actual final head ACC, the next URL opens the signature panel immediately. The head uploads their signature and optional stamp, drags their positions, confirms authorization and saves the copy. Other roles and premature actions remain denied. The inspected real documents have an AcroForm/signature-related catalog: they can now be reviewed, but their signature-copy operation still refuses to silently flatten existing forms/digital signatures. The visible error requests an unsigned ordinary source PDF. This implementation does not invalidate a prior certified signature or claim a replacement certificate.

Comments now work **Komentar → click PDF position → type → Simpan komentar**. The editor opens and focuses automatically; unsent comments can be edited or erased. Cancel adds no mark. A pending comment must be saved/cancelled before sending the decision, so text is not silently lost. Stored comments remain immutable per document version. Mobile layout and reduced-motion rules remain.

Follow-up verification:

| Check | Result |
| --- | --- |
| Focused SQLite submission/workflow/WhatsApp/retirement/final-authority regression | **PASS: 131 tests, 868 assertions, 88.911 seconds.** Includes 21 document-review cases; the earlier baseline full 1,522-case run above was not rerun for this scoped fix. |
| Final document-review rerun after cleanup refinement | **PASS: 21 tests, 187 assertions, 21.174 seconds.** These overlap the 131-case regression; no skips or disabled assertions. The two frontend reader/geometry cases also passed again after the last comment-editor guard. |
| Compressed source → real server-generated signature copy | **PASS: 1 case / 14 assertions**, rerun for output capture; missing-runtime failure, unchanged source bytes and temporary cleanup also checked. |
| Frontend tests | **PASS: 95 tests, zero failed/skipped.** Includes click-first/edit/cancel comments, inline 422, unexpected PDF/redirect responses, network retry, pending-send deduplication and actual signature placement handlers. |
| PHPStan / Pint | **PASS: zero PHPStan errors; full Pint test passed.** |
| Generated compressed-PDF copy | **PASS:** two pages rendered and inspected with PyMuPDF; portrait/landscape text/dimensions preserved; image positions within 0.2 PDF points. Test assets are geometric marks. |
| Production build | **PASS: 48 modules, 12.45 seconds** on the final JS. Existing optional font/plugin timing notices remain non-blocking. Build ran separately from Laravel tests. |
| Diff / local smoke | `git diff --check` passed. Both `.test/login` and `localhost:8000/login` returned 200; this is not an authenticated browser interaction test. |

Local read-only probing confirmed all four existing five-page PDFs now parse successfully; no real approval, user record, workflow or original upload was changed. No migration, seeder, role or permission is added in this follow-up. Compiled views were cleared. Interactive browser QA remains pending: the current CUA inventory again returned no apps/browsers. Manually check save/revision/rejection feedback, head ACC → signature panel, unsigned-PDF signature/stamp placement, the explicit refusal on a previously signed/form PDF, click-first comments and mobile touch/zoom. No commit, push or merge.

Follow-up file scope: created `app/Services/Submissions/ReadableReviewPdf.php` and `config/document-review.php`; modified the existing `SaveDocumentReviewAction`, `EndorseDocumentAction`, `DocumentReviewController`, `SaveDocumentReviewRequest`, `EndorseDocumentRequest`, `resources/js/document-review.js`, `resources/css/document-review.css`, both reader/endorsement Blade views, `DocumentReviewTest`, `DocumentReviewInteractionTest` and this document. Earlier unrelated tracked changes remain untouched.

## Historical follow-up: inline PDF, numbered comments and Kepala Bagian signing — 25 October 2026

The submission detail now embeds the real PDF.js reader and its single decision form. The duplicate **Keputusan tanpa koreksi PDF** panel and separate verification form are absent whenever current PDFs exist. Multiple current PDFs have a compact document switcher; changing `document_file` is checked against this submission's current PDFs, and foreign/old IDs cannot select an unrelated source. The standalone reader remains a compatible route and shares the same Blade partial and `DocumentReviewPage` query service. There is no iframe or duplicate reader implementation. Non-PDF services retain their working configured decisions. If retained PDF bytes are missing/unreadable, detail/history remain reachable with an error message and no alternate PDF decision form.

Positioned comments now have matching **1, 2, 3…** badges on the PDF and numbered entries in the sidebar, ordered by number. Numbers are calculated from immutable annotation IDs in chronological order for the exact file version. A SQL window partitions applicant/internal comments, so the applicant's numbering is consistent with staff numbering without revealing internal-comment counts; internal entries use `I1`, `I2`. Numbers survive page/zoom/reload and review pagination. New unsent comments continue from the next public number across PDF pages, can be edited/cancelled, and are renumbered only while unsent if removed. No stored review or annotation is rewritten.

The user explicitly extended image signature/stamp access to Kepala Bagian. Signing is bound to the **actual latest approval by that actor**, their own active division, verified active account and existing capability. It is available immediately after that division step, including services whose final configured step is Kepala Bagian. Kepala LPKA still requires their actual configured final approval; another head, Admin, student, foreign Kabag, revoked capability, inactive or ambiguous mixed role cannot sign. No workflow, approval history, role or permission grant changes. The later head copy retains the earlier division copy as an immutable parent and imports its actual checked bytes; earlier images are not overwritten. A new version or revision cycle excludes older signatures from the new copy. Signing is optional and is never represented as a digital certificate.

The new nullable parent FK migration was rehearsed with `--pretend`, then applied only by its exact migration path on guarded **local / loopback MySQL / lpka_umtas**. Both configured/actual database selection were checked. Before/after row counts and canonical hashes matched across **18 protected tables**, ignoring only the newly added null field. This includes users, roles/permissions/pivots, divisions/services/requirements/workflows, submissions/files/decisions/history/comments/reviews/annotations and endorsements. The development endorsement table remains empty; no real document was signed for the user. No old migration, record or uploaded source was changed. The protected baseline contains only hashes/counts and remains outside Git.

Verification for this follow-up:

| Check | Result |
| --- | --- |
| SQLite feature regression | **PASS: 223 tests, 1,596 assertions, 93.293 seconds.** Workflow/submission/WhatsApp/retirement, final authority, backup foundation and management views. |
| New/extended feature coverage | 29 reader/signing cases, including inline rendering and ownership, unavailable bytes, non-PDF fallback, stable private/public numbering, own-stage Kabag signing, cumulative images, stale/foreign/revoked/mixed-role denial, tampered parent rejection, revision/version isolation and division-final workflows. |
| JavaScript | **PASS: all 95 tests**, zero failed/skipped; matching badge/list numbers and cross-page/zoom/reload continuity added to the real interaction controller test. |
| Pint / PHPStan | **PASS:** full Pint test and zero PHPStan errors, no new ignore/baseline. |
| Isolated MySQL | **PASS: 29 tests, 255 assertions, 121.299 seconds.** Configured and actual database `lpka_umtas_testing`, loopback host and testing environment asserted before RefreshDatabase. Window numbering, nullable/self FK and the actual two-stage signing action passed on MySQL. |
| Rendered two-signer copy | **PASS:** focused chain case rerun for output capture (1 test / 22 assertions). Both pages rendered with PyMuPDF; original portrait/landscape dimensions and text retained. Two division images remain at their original coordinates (within 0.2 PDF points) in the four-image final head copy. Inspected output uses geometric fixture marks, not institutional signatures. |
| Final frontend build / diff | **PASS: 48 modules, 16.35 seconds**, built after the tests. `git diff --check` and an additional scan of all 85 dirty/new paths found no trailing whitespace or UTF-8 BOM. Existing optional font/plugin timing notices remain non-blocking. |

The first focused pass had 135/136 successes: the newly added multi-PDF fixture released its temporary upload before reading its bytes. Retaining the fixture object fixed that test setup; the final broader 223-case run passed. No production assertion was removed, test skipped or feature bypass introduced. The older full 1,522-case result above predates these follow-ups and is not claimed as a fresh full-suite run.

Current interactive browser/device QA is still pending. Check direct detail → document switcher → numbered corrections, a Kabag's own-stage approval/signature/stamp, head review showing the prior signature, final head signing preserving both sets of images, and mobile touch/scroll/zoom. Existing limitations remain for encrypted PDFs and previously digitally signed/interactive form PDFs; those originals are not silently flattened. The signature is an uploaded image, not certified electronic signing. No automatic commit, push or merge.

New files for this follow-up: `DocumentReviewPage.php`, `document-review-content.blade.php`, and the parent-FK migration. Modified: `SubmissionController`, `DocumentReviewController`, `DocumentEndorsement`, `EndorseDocumentAction`, `SubmissionDocumentEndorsement`, submission detail/reader/endorsement views, reader JS/CSS, feature/interaction tests and this document. No seeder or permission is added.

## Current follow-up: head-only signing with reusable private images — 25 October 2026

This supersedes the earlier Kabag signing expansion at the user's explicit request. **Only Kepala LPKA** can apply a new signature/stamp after their actual configured final ACC. Kabag retains review/approval within its existing division workflow and can read authorized historical copies; it cannot upload signing assets or sign, even after its own approval or with a directly granted head capability. No earlier approval, signed copy, workflow step, role or permission is deleted or rewritten. Existing parent-copy references remain valid for historical preservation.

The head opens **Pengaturan Akun → Tanda tangan & stempel**, uploads their signature and optional stamp once, then saves. This is a third account-settings tab visible only to eligible heads, not a new main-sidebar menu. Saved previews, replacements and optional stamp removal are provided. The PDF reader has no file input; it loads the head's current private images, displays previews, and uses its existing position tools. The head still chooses page/box and confirms the preview for each document. The optional stamp checkbox can omit the stamp for that output. Missing configuration links directly to settings. Loading saved images alone does not trigger an unsaved-change warning; positioning them does. Failed image/session loads keep signing disabled, and JSON validation retains positions/text in the open reader.

Migration `2026_10_25_000003_create_signing_assets.php` is additive:

- `signing_assets`: restrictive owner FK, signature/stamp kind, normalized original-name metadata, randomized private path, detected MIME, size, SHA-256, version, current flag and creation timestamp. A nullable generated current-kind value and owner/current-kind unique constraint enforce one current image of each kind per owner on SQLite and MySQL. Owner/kind/version is also unique.
- Nullable restrictive `signature_asset_id` / `stamp_asset_id` on `submission_document_endorsements`. Older rows remain null. New outputs reference their exact immutable image versions and reuse those private bytes; image files are not copied for every signing operation.

The save action locks the owner, rechecks active/verified head role and capability, validates PNG/JPG bytes/extension/MIME, 4 MiB and 3000×3000 bounds, creates a new random private version and flips current markers transactionally. Updates/removals are audited with registered `SIGNING_ASSET_UPDATED` and safe version/size/active metadata only. Original names, paths, hashes, image bytes and request payloads are excluded from audit metadata. Old image bytes remain intact. Failures roll back rows/current flags and clean only newly written bytes. Model guards prevent ordinary edits/deletes of saved versions.

Paths are `signing-assets/{owner-id}/{40-random-hex}.{png|jpg}` on the existing private submissions disk. Previews authorize active/verified eligible **owner + current version** and validate namespace, resolved root, size and SHA-256 before serving with private/no-store, noindex, no-referrer and nosniff headers. Another head, Kabag, Admin or applicant cannot obtain raw image previews. A per-document request cannot choose a storage path or submit a raw image: it supplies current asset IDs, which are resolved by owner/kind/current status and integrity. Foreign/wrong-kind/stale IDs fail. If configuration changes while a viewer is open, signing requires reload. Identical already-successful retries remain idempotent without creating another output, including after settings replacement.

Changing the configuration never changes an existing signed PDF. Backup auditing includes **all** retained image versions, and user retention includes the asset owner FK. No external image service, public symlink or dependency was introduced. Auth/verified/private middleware, CSRF, existing write throttles, controller/action authorization and final-workflow checks remain. The private-preview image route is a GET and performs no mutation.

Routes added under existing settings:

- `GET /settings/signing` → `signing-settings.index`.
- `POST /settings/signing` → `signing-settings.store`.
- `GET /settings/signing/assets/{asset}` → `signing-settings.image`.

The exact migration path was inspected with `--pretend`, then applied on guarded local loopback MySQL `lpka_umtas`. Canonical counts/hashes in 18 protected tables matched before/after, excluding only the two new null FK fields. Development signing assets and endorsement rows remain empty: the real head must upload their own authorized images. No real account, approval, original uploaded PDF or role grant was changed; no fixture image was installed in development.

| Check | Result for this follow-up |
| --- | --- |
| SQLite workflow/submission/final-authority/backup/management/account regression | **PASS: 271 tests, 2,266 assertions, 146.208 seconds.** |
| JavaScript | **PASS: 95 tests, zero failed/skipped**, including private stored-image loading, missing-position checks, optional stamp handling, failed-image disabling and unchanged numbered comments/zoom/reload behavior. |
| PHPStan | **PASS: full configured application scope, zero errors.** A temporary config includes the repository config unchanged and limits parallel processing to one worker, with the same absolute app/bootstrap/config/database/routes paths and level. No ignore/baseline, type suppression or repository config change. |
| Isolated MySQL document review and signing settings | **PASS: 38 tests, 340 assertions, 137.899 seconds.** The guard checked the configured and actual database as `lpka_umtas_testing` before tests. |
| Laravel Pint | **PASS:** `php vendor/bin/pint --test`. |
| Production frontend build | **PASS:** `npm.cmd run build`, 48 modules, 19.00 seconds. Existing optional build notices remain non-blocking. |
| Generated PDF inspection | **PASS:** 1 targeted case, 18 assertions. The retained two-page PDF preserves portrait/landscape dimensions and text; image positions match within 0.2 PDF points. Both rendered pages were inspected using fixture images outside Git. |
| Final diff | **PASS:** `git diff --check`. |

The first attempt to run tests with parallel PHPStan exhausted Windows commit/page-file capacity; it stopped before producing a complete result. Checks were serialized afterward. One new unverified-account fixture initially used a mass-assignment-protected field and was corrected with explicit fixture setup; the actual authorization check was retained. PHPStan's asset-map checks were resolved through an explicit required signature entry and removal of its now-unreachable missing-signature branch; no ignore or baseline was added. The final SQLite result above supersedes the interrupted run and the intermediate 76/77 result. All tests remain enabled. The old full-suite total above is historical, not a fresh full regression for this follow-up.

New files: `SigningAsset.php`, `SigningAssets.php`, `SaveSigningAssetsAction.php`, `SaveSigningAssetsRequest.php`, `SigningSettingsController.php`, `signing-settings.blade.php`, `SigningSettingsTest.php`, and the additive migration. Modified: endorsement authorization/request/action; review data, form and toolbar/JS/CSS; settings routes/navigation; audit/backup/retention registries; feature/interaction tests and this documentation. No seeder or new permission.

Manual browser/device QA remains pending. Configure images as the real head, verify head-only tab/access, reuse them after final ACC on an ordinary unsigned PDF, place/omit the stamp, replace settings and inspect the unchanged older output, and test mobile drag/zoom. Existing signed/interactive PDFs are still refused rather than silently invalidating or flattening their prior signatures. This is an image signature/stamp, not a certified digital signature. No commit, push or merge.

## File inventory

Created (36, including the follow-ups):

- `app/Actions/Submissions/EndorseDocumentAction.php`
- `app/Actions/Submissions/SaveDocumentReviewAction.php`
- `app/Actions/Submissions/SaveSigningAssetsAction.php`
- `app/Http/Controllers/Submissions/DocumentReviewController.php`
- `app/Http/Controllers/Submissions/SigningSettingsController.php`
- `app/Http/Requests/Submissions/EndorseDocumentRequest.php`
- `app/Http/Requests/Submissions/SaveDocumentReviewRequest.php`
- `app/Http/Requests/Submissions/SaveSigningAssetsRequest.php`
- `app/Models/SubmissionDocumentEndorsement.php`
- `app/Models/SigningAsset.php`
- `app/Models/SubmissionPdfAnnotation.php`
- `app/Models/SubmissionReview.php`
- `app/Services/Submissions/DocumentEndorsement.php`
- `app/Services/Submissions/DocumentReviewInput.php`
- `app/Services/Submissions/DocumentReviewPage.php`
- `app/Services/Submissions/EndorsementPdf.php`
- `app/Services/Submissions/ReadableReviewPdf.php`
- `app/Services/Submissions/SubmissionPdf.php`
- `app/Services/Submissions/SigningAssets.php`
- `config/document-review.php`
- `database/migrations/2026_10_25_000001_create_submission_document_endorsements.php`
- `database/migrations/2026_10_25_000002_add_source_endorsement_to_document_endorsements.php`
- `database/migrations/2026_10_25_000003_create_signing_assets.php`
- `docs/DOCUMENT_REVIEW_WORKFLOW.md`
- `resources/css/document-review.css`
- `resources/js/document-review.js`
- `resources/js/pdf-runtime.js`
- `resources/js/review-geometry.js`
- `resources/views/submissions/document-endorsement-form.blade.php`
- `resources/views/submissions/document-review.blade.php`
- `resources/views/submissions/document-review-content.blade.php`
- `resources/views/submissions/signing-settings.blade.php`
- `tests/Feature/Workflow/DocumentReviewTest.php`
- `tests/Feature/Workflow/SigningSettingsTest.php`
- `tests/Frontend/DocumentReviewInteractionTest.mjs`
- `tests/Frontend/ReviewGeometryTest.mjs`

Modified (26):

- `app/Actions/Submissions/AdvanceSubmissionWorkflowAction.php`
- `app/Http/Controllers/Submissions/SubmissionController.php`
- `app/Http/Controllers/Submissions/SubmissionWorkflowController.php`
- `app/Http/Requests/Submissions/WorkflowQueueRequest.php`
- `app/Models/Submission.php`
- `app/Services/Audit/AuditRecorder.php`
- `app/Services/Backup/BackupFileReferences.php`
- `app/Services/Submissions/SubmissionWhatsApp.php`
- `app/Services/Users/UserRetention.php`
- `composer.json`
- `composer.lock`
- `package-lock.json`
- `package.json`
- `resources/css/app.css`
- `resources/js/app.js`
- `resources/views/components/submission-records.blade.php`
- `resources/views/submissions/navigation.blade.php`
- `resources/views/submissions/show.blade.php`
- `resources/views/submissions/timeline.blade.php`
- `resources/views/submissions/workflow-queue.blade.php`
- `resources/views/components/settings/layout.blade.php`
- `routes/submissions.php`
- `routes/settings.php`
- `tests/Feature/Design/ManagementV4Test.php`
- `tests/Feature/Workflow/SubmissionWorkflowTest.php`
- `vite.config.js`

Of the 38 dirty files present at task start, 33 retain their exact original SHA-256 hashes. Intentional integration is limited to package manifests/lock, the CSS/JS entrypoints, and the existing management test's updated status-filter expectation. No earlier dashboard/homepage source or upload-runtime fix is reverted.
