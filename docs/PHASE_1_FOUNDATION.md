# Phase 1 — Foundation

Phase 1 adds divisions, user organization fields, Spatie roles/permissions, and server-side authorization foundations. Existing Fortify screens and password reset, verification, two-factor, passkey, and profile features remain in place. No later-phase domain tables or screens are implemented.

## Initial permissions

All roles and permissions use the `web` guard. The initial capability mapping resolves the planning documents' role descriptions as follows:

| Role | Permissions |
| --- | --- |
| mahasiswa | view-submission, create-submission |
| super_admin | view-submission, create-submission, verify-submission, request-revision, reject-submission, manage-news, manage-questionnaires, manage-users, manage-services, manage-quick-links, manage-downloads, upload-report-archive, view-own-report-archive, view-all-report-archive, view-system-report, manage-settings |
| kepala_bagian | view-submission, review-division-submission, request-revision, reject-submission, upload-report-archive, view-own-report-archive, view-system-report |
| kepala_lpka | view-submission, approve-head-submission, request-revision, reject-submission, view-all-report-archive, view-system-report |

Permissions for future phases are seeded as capability names only. They do not implement those features. Super Admin also performs administrative staff work, but does not replace Kepala Bagian or Kepala LPKA approvals (PRD section 19). No global Super Admin policy bypass is configured.

## Division and account rules

- Seed only PMB, KWI, and KAL. Codes and names are master data; resource checks compare database IDs.
- `division_id`, `nim`, and `phone` are nullable. `is_active` is a non-null boolean defaulting to true, following the ERD.
- Assigning or syncing `kepala_bagian` requires an existing active division. Clearing the division while retaining that role is rejected. Other roles may have no division.
- A disabled division blocks its Kepala Bagian until an administrator assigns an active division. Invalid legacy records also fail closed.
- The User policy restricts administrative user/role changes to active Super Admin users with `manage-users`. Profile self-service remains separate in the existing settings screens.
- The Division policy allows Kepala Bagian to view their own division, and Super Admin/Kepala LPKA to view all divisions. Division management uses Super Admin plus `manage-settings`, because the approved list has no separate division-management permission. Deactivation is preferred over deletion.
- `AssignUserRoleAction` authorizes the actor, validates one of the four initial roles and the division, and updates both in a transaction. This is a backend foundation; no user-management UI is added.
- Fortify uses an extension of Laravel's Eloquent user provider to reject inactive/invalid accounts during password, session, remember-token, and two-factor user retrieval. Passkey login applies the same account rule. Password hashing/rehashing and Fortify pipelines are retained.
- Web middleware checks account state on every request, including Livewire updates. The Gate checks account state before delegating capability checks to Spatie. Resource policies remain necessary for every later-phase feature.
- Login events and role/division changes through the action are recorded in Laravel application logs without credentials. A queryable database audit domain and administrative audit UI remain Phase 8 work. Retain and protect application logs operationally.

## Development account

`DevelopmentSuperAdminSeeder` creates `super-admin@lpka.test` only in local/testing environments. It generates a random 24-character password, hashes it, and displays it once during local seeding. It never resets an existing administrator's password and refuses to promote an unrelated account using that email. No fixed credentials or environment secrets are committed.

## Verification

Use Herd PHP 8.4 by prepending these paths in the same PowerShell process as each PHP/Composer command:

```powershell
$env:Path = "C:\Users\lenovo\.config\herd\bin\php84;C:\Users\lenovo\.config\herd\bin;$env:Path"
```

Run `php artisan migrate --seed` for development. The acceptance suite uses a separate MySQL 8 database, `lpka_umtas_testing`, so RefreshDatabase does not reset development data:

```powershell
$env:DB_CONNECTION = "mysql"
$env:DB_DATABASE = "lpka_umtas_testing"
php artisan test
```

The starter PHPUnit configuration remains available for in-memory SQLite tests. MySQL credentials are inherited from the existing environment; `.env` is not modified. The test database must exist before running the MySQL suite. Tests cover authentication, the initial capability matrix, administrative authorization, division isolation, role/division validation, registration privilege protection, inactive accounts, and safe repeatable seeding.

For formatter and static analysis verification, use:

```powershell
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --memory-limit=512M --no-progress
```

The PHPStan CLI memory option applies only to that invocation, including its workers. The global PHP configuration remains unchanged at 128M. No PHPStan baseline, ignored errors, or weakened analysis settings were introduced.

### Phase 1 verification — 2026-10-06

- Formatter: passed across the repository.
- PHPStan: passed, zero errors.
- Full test suite on MySQL: 83 tests, 83 passed, zero failures, 216 assertions.
- Development migrations: no pending migrations; all three Phase 1 seeders reran successfully.
- Development database: exactly the four initial roles, including one `kepala_bagian`, 18 permissions, and the three divisions PMB/KWI/KAL.

The two passkey authorization test failures shared a callback signature error: the installed package supplies `(Request, PasskeyUser, Passkey)`, while the original callback incorrectly expected `Passkey` as its second argument. The callback now receives the user through the package contract and retains the same active-account/division checks. Fortify and WebAuthn verification remain unchanged.

The production-seeder test failed before the seeder executed because Laravel's production confirmation prompt had no mocked response. The test now explicitly confirms the command with `yes`, checks its successful exit, and verifies that the development account is still absent. The seeder's production guard remains unchanged. PHPStan also identified nullsafe output calls on Laravel's non-nullable seeder command contract; local output now uses that command directly.

No tests were removed or disabled, no roles or permissions were added during these fixes, and no Phase 2 features were implemented. The existing Phase 1 limitations remain: user administration has backend foundations without management screens, and database audit records/UI remain Phase 8 work.
