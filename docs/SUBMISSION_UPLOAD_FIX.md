# Internal submission upload fix — 25 October 2026

## Root cause and local runtime correction

The running `http://localhost:8000` PHP server could not write to its temporary directory. A loopback-only, token-protected, short-lived diagnostic reproduced the reported failure with a 3 MiB multipart upload: PHP returned `UPLOAD_ERR_NO_TMP_DIR` (6), size zero, and warned that it could not create a temporary file. This happens before Laravel validates a file or writes private submission storage. CLI reported a writable temporary directory, so CLI checks alone had missed the HTTP process failure.

The installed Laravel `ServeCommand` filters environment variables for its child process while environment reload is enabled. Its passthrough list includes `SYSTEMROOT` but omits Windows `TEMP`/`TMP`; PHP's configured `upload_tmp_dir` was empty. This explains why CLI and the running child server had different temporary-directory behavior. No framework/vendor code was changed.

The local Herd PHP 8.4 INI at `C:/Users/lenovo/.config/herd/bin/php84/php.ini` now explicitly sets `upload_tmp_dir` to `C:/Users/lenovo/AppData/Local/lpka-umtas/php-upload-tmp`, outside the repository and public storage. `post_max_size` is raised from 20M to 32M so a 20 MiB file or two 10 MiB documents plus multipart overhead can reach application validation. `upload_max_filesize` stays 20M. Existing service-specific limits remain authoritative and unchanged. The currently configured internal services have a maximum combined requirement budget of 20 MiB.

The original INI was copied before editing to `C:/Users/lenovo/AppData/Local/lpka-umtas/runtime-backups/php84-before-upload-fix-20261025-063403.ini`. Only the project's existing `localhost:8000` Artisan/PHP server processes were restarted; their replacement runs hidden at the same URL. This is a local PHP runtime setting, not a database migration or deployment configuration. Other deployments must configure their own writable private temporary directory and matching PHP/proxy limits. Herd nginx's separate 20M request limit was not changed; verification here covers `localhost:8000`, which uses PHP's built-in server.

## Application feedback and preservation

`StoreSubmissionRequest` and `UploadSubmissionFileRequest` now return Indonesian feedback for PHP upload failures instead of `The files.7 failed to upload`. Both creation and individual document/revision upload use: “Dokumen gagal diunggah ke server. Pilih ulang berkas dan coba lagi. Jika tetap gagal, hubungi Admin LPKA.” No temporary filesystem paths or exception traces are returned in that validation message.

The existing MIME/extension/size validation, private storage, workflow, ownership/division authorization and file versioning are unchanged. No real submission, user, service, requirement, approval or uploaded document was created, edited or deleted for this fix. No migration, seeder, permission, dependency or frontend change is added. Previous uncommitted homepage/dashboard changes are retained. No commit, push or merge is performed.

## Verification

- Before correction, an actual 3 MiB HTTP multipart upload returned PHP error 6; the server temporary directory was not writable.
- After restart, the HTTP runtime reports `upload_max_filesize=20M`, `post_max_size=32M` and a writable temporary directory.
- Actual HTTP uploads: 3 MiB PDF, 20 MiB PDF and two 10 MiB PDFs all returned error 0, correct sizes and `is_uploaded_file=true`. A 21 MiB file returned error 1 and was not accepted. These transport checks use generated nonconfidential bytes and do not insert application records or prove that a service permitting only 10 MiB accepts 20 MiB.
- Temporary diagnostic PHP scripts were removed in `finally`; PHP removes their temporary upload bytes at request end. No `phpinfo` endpoint or persistent diagnostic route was added.
- Three regression cases cover PHP missing-temp-directory, disk-write and per-file-size errors. They assert localized feedback, no new submission/files on failure, and unchanged retained bytes, version metadata and history after failed replacement.
- Relevant feature suite: PASS, **117 tests, zero failed, 768 assertions, 67.458 seconds** (`SubmissionCoreTest`, `SubmissionProfilesTest`, `ServiceMediaFollowupTest`); isolated SQLite `:memory:` with a separate compiled-view directory. Coverage includes creation, private files, revisions, per-service requirements and the controlled 413 response.
- Scoped Pint: PASS. `git diff --check`: PASS after documentation completion.
- No frontend build is required because no frontend source changed in this fix. Browser selection/retry of the user's original PDF remains a manual confirmation; no live user submission was fabricated.

Files modified: `app/Http/Requests/Submissions/StoreSubmissionRequest.php`, `app/Http/Requests/Submissions/UploadSubmissionFileRequest.php`, `tests/Feature/Submissions/SubmissionCoreTest.php`. This document is created. The external local PHP INI is also updated as described above.

To restore the earlier runtime configuration if needed, stop this local server, copy the saved INI over the active PHP 8.4 INI and start the server again. This restores the previous limits and unset upload temporary directory, so it also reintroduces the diagnosed upload risk. No application database restore is involved.
