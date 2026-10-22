# Account settings refinement — 21 October 2026

Scope: the existing account settings on the dirty `qa/v1` working tree. Prior application work is preserved. No commit, push, merge, dependency, role, permission or seeder is introduced.

## Implemented behavior

- Settings has **Profil** and **Keamanan** only. The old appearance URL remains authenticated/verified and redirects to Profil. The unused appearance component/view is removed. Settings uses a light surface without changing browser theme preferences or the presentation of unrelated pages.
- Profile includes a circular optional photo or initials, actual name/roles/division and saved-profile completeness. Student fields: required name, email, WhatsApp, unique NIM, study program and entry year; optional faculty and the existing database-driven ORMAWA. Internal users require only contact fields; their academic fields are absent, and self-service never changes role/division.
- No official study-program/faculty master or relationship exists in the current schema. These are bounded self-reported text inputs; no institution data is invented. A verified master dropdown and derived faculty remain dependent on an official data source.
- Photo upload/preview/replacement/removal uses Livewire and the existing private `public_media` storage root under `avatars/{owner-id}/{random-name}`. JPG, PNG and WebP are checked for real image content, extension, size (2 MB) and dimensions (4096 × 4096). SVG/GIF/scripts and mismatches are rejected. The authenticated photo endpoint always resolves the current owner, checks its path namespace/MIME and returns private/no-store/nosniff headers. No arbitrary user/path is accepted, and no public avatar route is added.
- Photo changes lock the current user and audit transactionally. Failed database/audit writes remove the new file while preserving the old reference/bytes. Successful replacement/removal removes only that owner's previous photo. Abrupt termination can still leave an orphan; no bulk cleanup is added.
- Profile edits validate unique email/NIM, maximum lengths, international or Indonesian mobile WhatsApp format and a nonfuture entry year. Database NIM uniqueness includes retained accounts; a migration preflight stops before DDL if duplicate existing NIMs are found. Existing user fields are not backfilled or rewritten. Existing administrative create/edit validation also recognizes the new NIM constraint so duplicate inputs produce validation errors.
- Changing email clears verification and sends the existing Laravel verification notification. An unchanged email retains verification. The last eligible Super Admin guard remains. Existing Google subject mappings remain immutable and do not verify a newly edited local email.
- Security shows the existing Google connection status and last recorded `LOGIN` audit time in WIB, with no credentials or tokens. Existing secure OAuth linking is reused.
- New Google registrations explicitly track that they have no known local password. They create a password through Fortify's expiring email reset link, with new-password/confirmation validation and throttling; they never need to guess their generated random password. Legacy linked accounts also have this reset option, since their historical password origin cannot safely be inferred. No existing password is reset or classified by guessing.
- Ordinary local accounts retain password confirmation for Security. Verified Google-linked accounts may view the setup/status page; two-factor/passkey management still requires recent local-password confirmation, enforced again inside mutation methods. Existing confirmed 2FA and ordinary login remain intact. The reset action marks a successfully set local password; OAuth alone never does so.
- Profile data is reused by the existing authenticated submission identity relationship and displayed on intake, with optional ORMAWA preselected from the profile. A per-service `requires_complete_profile` setting is **false by default**, preserving existing intake rules. Authorized service management can opt in; intake redirects incomplete students to Profil and direct create/send actions independently enforce it. Draft saving remains allowed, and sending an existing draft rechecks. No Proposal/LPJ deadlines or approval rules are changed.

## Schema and deployment

Additive migration: `2026_10_21_000001_add_account_profile_fields.php` adds nullable user photo/study program/faculty/entry year/ORMAWA, a conservative default-true local-password flag, NIM uniqueness, and the default-false service completeness option. ORMAWA deletion is restrictive. No table is dropped or reset.

The read-only deployment preflight found local environment, MySQL on loopback, working database `lpka_umtas`, no duplicate nonnull NIM groups, and one existing Google mapping. That existing account is retained without guessing its password origin. Backup file-reference auditing conditionally includes user avatars on the existing storage domain and remains compatible with generations predating the new column.

The targeted additive migration succeeded on `lpka_umtas`. In-memory before/after row-count and SHA-256 comparisons over each original column of 15 tables passed: users, roles, permissions, all three role/permission pivot tables, divisions, services, requirements, workflows, submissions, histories, approvals, external identities and audit logs. One active verified Super Admin remains. No test fixture, profile value, role grant, service opt-in, submission or file was inserted into development by this task. Only the new schema defaults and migration registration were added.

## Validation

The final SQLite regression selection passed **385 tests / 3,092 assertions / 158.535 seconds**, with zero failed/risky cases or warnings and exit code 0. It covers all Auth/Settings, account/dashboard/mobile/Admin V3 design regressions, Service Master, Submissions (including Proposal–LPJ H+7), and R6 Backup. The installed Pest runner used the unchanged `phpunit.xml` and `SQLite :memory:` with 512 MB and CLI OPcache disabled. A separate compiled-view directory avoids contention with the running website. No assertion or test was skipped or disabled.

The focused MySQL selection (Settings, Google authentication and Service Master) passed **117 tests / 795 assertions / 65.155 seconds**, with zero failed/risky cases and exit code 0 on `lpka_umtas_testing`. The guard checks configured and actual database identity before tests, using a separate PDO connection without bootstrapping a Laravel error handler before PHPUnit. No working database reset is performed. The first guard bootstrapped Laravel too early and made otherwise passing cases risky; it was corrected and rerun. A nonzero Windows Artisan subprocess status despite a clean result was resolved for final evidence by invoking the installed Pest binary directly with the same `phpunit.xml`, memory setting and guarded environment.

The first PHPStan pass identified three issues in new code: a redundant Request type test, a computed-property access in PHP rather than its method, and an unhandled `false` storage return. These were fixed directly; no ignore, baseline or weakened rule was added.

| Final check | Result |
| --- | --- |
| SQLite regression selection | PASS: 385 tests, 3,092 assertions, 158.535 seconds, exit 0. |
| Guarded isolated MySQL selection | PASS: 117 tests, 795 assertions, 65.155 seconds, exit 0. |
| JavaScript regression tests | PASS: 46 tests, zero failures/skips, exit 0. |
| `php vendor/bin/pint --test` | PASS on the complete repository check. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress --debug` | PASS: complete configured paths, zero errors, exit 0; CLI OPcache disabled. |
| `npm.cmd run build` | PASS: 31 modules, 6.73 seconds. Existing optional Fontaine notice is nonblocking. |
| Targeted development migration | PASS; original rows/columns in 15 tables preserved. |
| `git diff --check` | PASS. No commit, push or merge. |

Checks ran sequentially, using Herd PHP 8.4. Temporary guarded launchers and output remain outside Git without stored credential values. Full application-wide/MySQL-wide regression and interactive browser review are not claimed by this focused account-settings task.

## Change inventory

Created:

- `app/Http/Controllers/Auth/ProfilePhotoController.php`.
- `app/Http/Middleware/ConfirmSettingsPassword.php`.
- `app/Services/Users/AccountProfile.php`, `ProfilePhoto.php`.
- `database/migrations/2026_10_21_000001_add_account_profile_fields.php`.
- `tests/Feature/Settings/AccountWorkspaceTest.php` (22 cases).
- This document.

Modified:

- `app/Livewire/Settings/Profile.php`, `Security.php`: self-owned data, validation, photo operations, reset setup and confirmation checks.
- `app/Models/User.php`, `ServiceType.php`: casts/defaults and the explicit completeness option.
- `app/Actions/Fortify/ResetUserPassword.php`, `app/Actions/Integrations/ResolveGoogleAccountAction.php`: distinguish a newly created Google-only account from a deliberately set local password.
- `app/Actions/Users/SaveUserAccountAction.php`, `app/Http/Requests/Users/CreateUserAccountRequest.php`: validation for the new shared NIM constraint.
- `app/Actions/Submissions/CreateSubmissionAction.php`, `SubmitSubmissionAction.php`, `app/Http/Controllers/Submissions/SubmissionController.php`: opted-in profile completeness checks at intake and send boundaries.
- `app/Http/Requests/ServiceMaster/ServiceTypeRequest.php`, `resources/views/service-master/service-form.blade.php`: the existing service settings receives one default-false completeness checkbox.
- `app/Providers/AppServiceProvider.php`, `routes/settings.php`: persistent confirmation middleware and the authenticated own-photo endpoint/legacy appearance redirect.
- `app/Services/Backup/BackupFileReferences.php`: conditional avatar references on the existing media domain.
- `resources/views/livewire/settings/profile.blade.php`, `security.blade.php`, `resources/views/components/settings/layout.blade.php`, `resources/views/partials/settings-heading.blade.php`: the two-tab workspace and role-specific forms.
- `resources/views/layouts/app/sidebar.blade.php`, `resources/views/partials/head.blade.php`, `resources/js/app.js`, `resources/css/account.css`: scoped light presentation, layout, loading/transition and reduced-motion behavior.
- `resources/views/submissions/form.blade.php`, `profile-fields.blade.php`: reuse existing profile identity and optional ORMAWA selection.
- `tests/Feature/Settings/ProfileUpdateTest.php`, `SecurityTest.php`, `tests/Feature/Auth/GoogleAuthenticationTest.php`, `tests/Feature/Design/AccountDesignTest.php`, `AdminV3Test.php`, `DashboardDesignTest.php`, `DashboardMobileRefinementTest.php`: fixtures satisfy new required fields, and old appearance checks now verify the real redirect/two tabs. Existing assertions for preserved behavior remain.
- `tests/Feature/RevisionV1/BackupTest.php`: a regression for present/missing avatar references.
- `docs/GOOGLE_LOGIN.md`: cross-reference the later settings requirements and password-setup location.

Removed only the now-unused appearance UI: `app/Livewire/Settings/Appearance.php` and `resources/views/livewire/settings/appearance.blade.php`. Historical project changes and stored theme preferences are retained. No `.env`, credentials or application dependency was changed by this task.

## Manual checks

Browser inventory returned no apps or browsers. Interactive desktop/mobile review remains pending; rendered feature responses and CSS checks do not establish visual approval.

1. Open Profil at desktop, tablet and narrow mobile widths for each role; check the two tabs, long names, wrapping, input labels, focus and saved completeness.
2. Preview/save/replace/remove a real JPG, PNG and WebP, including validation errors, loading feedback and an initially empty avatar. Verify another account cannot read that photo.
3. Save a student profile and optional ORMAWA. Save an internal profile without academic fields. Verify email delivery/reverification with configured mail infrastructure.
4. Log in with Google, open Keamanan, request password setup and complete the email link. Confirm current local password and manage existing 2FA. Real email delivery and personal OAuth consent require the operator's browser/mailbox.
5. Enable the completeness setting only for institution-approved services, test incomplete-profile redirection, then submit with completed identity without retyping it. Check the existing Proposal–LPJ journey remains unchanged.
6. Verify reduced motion, keyboard navigation, tab transitions, photo loading, toasts and mobile file-picker behavior.

Limitations: profile information is self-reported rather than SIAKAD verified; no official Prodi master was supplied. Photo checks are not malware scanning. Only owners edit photos through this scope; no new admin photo editor or public profile directory is added. Email setup depends on configured Laravel mail delivery. Existing institutional service requirements are not enabled automatically.
