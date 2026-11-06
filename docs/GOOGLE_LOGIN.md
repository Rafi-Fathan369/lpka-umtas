# Google sign-in — LPKA UMTAS

Implemented on 20 October 2026 on the existing `qa/v1` working tree. This adds Google authentication to the existing Fortify/web guard, not a new identity/role/workflow system. No commit, push or merge is performed.

**Implementation and automated checks passed. On 21 October 2026, the operator supplied a replacement secret, stored only in ignored local `.env`. The live token probe changed from `401 invalid_client` to `400 invalid_grant` for a deliberately invalid code: the client-authentication blocker is resolved. Actual personal Gmail login still requires a fresh browser callback to the profile/dashboard.**

## Local configuration

The supplied Google client ID/secret are stored only in the existing ignored `.env`. No credential JSON is created. `config/services.php` reads environment values. `.env.example` has empty credential placeholders only. Local settings use:

```dotenv
APP_URL=http://localhost:8000
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=false
SESSION_SAME_SITE=lax
```

Use **http://localhost:8000/login** and **http://localhost:8000/register** for this configuration. The Google start route now redirects a different host, such as `lpka-umtas.test` or `127.0.0.1`, to the configured callback origin before creating OAuth state or PKCE proof. Starting OAuth and receiving its callback on different hosts uses different cookies and fails state validation. Configure one consistent HTTPS domain/callback and secure cookies separately for deployment; the local HTTP settings are not production settings.

`php artisan optimize:clear` was executed. `.env` remains ignored and untracked. A hidden local PHP 8.4 development server serves `public/` on loopback port 8000; CLI OPcache is disabled for that server because the Windows environment encountered an “Unable to create file mapping” startup error. No user process or existing web server was stopped; only the newly started unsuccessful helper was replaced.

## Google Console prerequisite and live finding

The application returns an actual HTTP 302 to `accounts.google.com`, with the configured callback, unpredictable state and PKCE S256. A live provider request returned Google's **Error 400: `redirect_uri_mismatch`**. This is an external OAuth Client configuration blocker, not successful Gmail login.

In [Google Auth Platform → Clients](https://console.cloud.google.com/auth/clients), select the original project and Web application OAuth Client. Under **Authorized redirect URIs**, add exactly:

```text
http://localhost:8000/auth/google/callback
```

Save, then restart sign-in from the local login page. The legacy console path is APIs & Services → Credentials → OAuth 2.0 Client IDs. Do not replace an existing deployed callback or share the client secret. [Google documents exact redirect URI matching](https://developers.google.com/identity/protocols/oauth2/web-server#authorization-errors-redirect-uri-mismatch).

The operator requested help finding this setting and was given these steps. A subsequent live check using the same configured client/callback reached Google's **`/v3/signin/identifier`** page with HTTP 200 and no OAuth error. The earlier `redirect_uri_mismatch` blocker is therefore resolved. The operator was asked to choose Gmail from `http://localhost:8000/login` and confirm the resulting profile/dashboard screen. No authenticated browser surface was available to edit Google Cloud or complete Gmail consent on the operator's behalf; actual completed end-to-end Gmail login remains unconfirmed.

### Follow-up: real callback failure

The operator confirmed starting from **http://localhost:8000/login** and reported returning to the login page with the former generic expiry message. Local application logs showed a provider client exception during an actual callback. A controlled request to Google's token endpoint, using the configured client credentials and a deliberately invalid nonuser code, returned **HTTP 401 / `invalid_client`**. No token, code, credential or provider error description was printed or stored by this probe. The client credential pair is being rejected; reaching the Google account chooser alone had not verified the client secret.

On the same Web OAuth Client, obtain a valid secret or use **Client secrets → Add secret**, then copy the newly displayed value directly into local `.env` as `GOOGLE_CLIENT_SECRET`. Keep the Client ID and already-correct callback. Do not send the secret in chat. Google only displays newly created secrets at creation time; see [Google's client management instructions](https://support.google.com/cloud/answer/15549257). No Google credential was reset or disabled by the agent.

On 21 October, the replacement secret was applied to `.env` and `php artisan optimize:clear` succeeded. The repeated live token probe returned **HTTP 400 / `invalid_grant`** for the deliberately invalid code, replacing the earlier `invalid_client`. This is consistent with rejection of the dummy code rather than client authentication; it is not proof of an actual successful login. Only a real authorized callback reaching the local profile/dashboard establishes end-to-end success. `.env.example` remains a template with blank credentials.

The UI now distinguishes rejected application credentials, invalid/expired codes, callback configuration and connection failures. Logs record only the exception class and a strictly allowlisted error category; unknown provider values and raw descriptions remain private. Error text also has an explicit accessible danger color. State/PKCE, callback expiry, secure linking and all authorization checks remain enforced.

Follow-up verification: **105 Auth/Settings/account-design cases passed, 906 assertions, 19.620 seconds**. This includes two new regressions for rejected client credentials and malicious/unknown provider error fields. Pint passed, PHPStan on the two changed PHP files passed with zero errors, the production build passed (31 modules, 8.05 seconds), and `git diff --check` passed. Error classification uses the installed Guzzle 8 response-exception API. No user record, role, database schema or existing credential was modified by this follow-up. This earlier run remained blocked by the credential pair; the 21 October replacement and live probe below supersede that blocker.

## Authentication and linking

### Login simplification, 21 October 2026

At the operator's request, the passkey control was removed from the login view. The page now offers Google and the ordinary email/password form, retaining remember-me, password recovery and registration. Existing passkey records, security settings and confirmed two-factor authentication remain intact. No schema, seeder, permissions or user records were changed. The account-design regression now explicitly asserts both intended login choices and the absence of the passkey login control.

Local HTTP verification after updating the secret and clearing caches: `/login` returned **200**, with the Google button and password form present and the passkey button absent. A nonignored repository scan found **zero occurrences** of the replacement secret; `.env` remains ignored. Personal Google account selection and callback completion remain a manual browser check.

Final Auth/Settings/account-design rerun: **105 tests passed, 908 assertions, 66.873 seconds** on isolated SQLite. The initial run passed 104/105: one dashboard round-trip encountered a Windows compiled-view rename/access-denied error while local cache clearing and browser-serving activity shared that directory. The final run used a separate temporary `VIEW_COMPILED_PATH` and passed all cases; no assertions, permissions or database configuration were weakened. Pint passed for the changed login view and account-design test. Live `/auth/google` returned **302** to `accounts.google.com` with state, PKCE S256 and the exact localhost callback.

The final production build passed: **31 modules, 11.85 seconds**; the existing optional Fontaine notice is nonblocking. `git diff --check` passed. This follow-up changed only the login view, its regression, this document and the ignored local secret; no new files, migrations, seeders or permissions were introduced.

- Laravel Socialite **5.31.0** provides Google's maintained OAuth implementation; Composer resolved PHP 8.4/Laravel 13 compatible dependencies without advisory findings. See [Socialite documentation](https://laravel.com/framework/docs/socialite).
- `GET /auth/google` starts guest sign-in. `GET /auth/google/callback` checks session-bound, single-use state and a ten-minute expiry before exchanging a code. Socialite performs its own state validation too. PKCE is enabled; `stateless()` is never used. A fresh provider is built per request so long-lived workers do not reuse a previous user's identity object.
- Only `openid`, `email` and `profile` scopes are requested, with account selection. The Google userinfo response must contain a verified email and valid opaque subject. No OAuth access/refresh/ID token or Google avatar is stored.
- Existing provider `google` + subject resolves by the Phase 9 portable identity hash/unique constraint. Known mapped users sign in by subject; remote changes to name/email do not silently rewrite their local record.
- A new verified Google identity with no local email collision creates an active **mahasiswa** with a cryptographically random hashed local password and verified Google email. No supplied role/division/permission claim is accepted. Google-only users can use the existing email password-reset flow if they want a known local password for password-confirmed settings.
- Matching a local email does **not** attach or authenticate the account. A ten-minute, server-side pending identity is bound to that local user. The user must sign in locally (including existing 2FA), confirm the local password and explicitly submit the CSRF-protected **Setujui penautan Google** form. A different local user, changed email, expired/cancelled pending proof or posted user ID cannot redirect ownership. Linking retains the existing password, role, email-verification state and profile.
- Existing authenticated users can start the same consent flow through Profil → Akun Google → Hubungkan akun Google, with password confirmation before OAuth. This self-linking accepts the same local/Google email. No automatic unlink, role assignment for existing accounts or account switching is introduced.
- Inactive, retained/deleted and invalid-division accounts cannot authenticate. Confirmed Fortify 2FA is still required after Google and is checked again against active-account/expiry rules during the pending challenge. Starting a normal password login clears an abandoned Google challenge so legacy login keeps working.
- Authentication rotates the session and reuses Fortify's login response/intended destination and the existing role-aware dashboard. Google login does not count as password confirmation.
- A Google-linked mahasiswa missing NIM is directed to the existing profile page. The subsequent [account settings refinement](ACCOUNT_SETTINGS_V1.md) requires NIM and the other student profile fields when any student saves their profile, with database NIM uniqueness; academic fields are not required for internal roles. This remains self-reported identity rather than SIAKAD verification. Role/division cannot be edited through self-service. Google status/linking now lives on Keamanan, with Fortify email password setup for accounts without a known local password.

All Google routes retain web/CSRF, private/no-store/no-referrer/noindex headers and request throttling. Account/link writes are transactional, including their existing safe `USER_CREATED`/`EXTERNAL_IDENTITY_LINKED` audit events. Successful authentication records the existing `LOGIN` event. Provider errors produce controlled messages and log only the exception class plus an allowlisted error category; provider bodies, authorization codes, tokens and secrets are not reflected to users or copied into application error logs.

If login auditing fails after the guard starts authentication, the partial guest-origin Google login is explicitly logged out and its session invalidated. Existing authenticated account-link sessions are preserved on a linking failure.

## Schema and scope

**No migration, seeder, role or permission added.** Existing `external_identities` already stores provider/opaque subject, a deterministic unique identity key, user and creator references. The mapping model remains immutable. No existing user is linked, activated, promoted, reset or rewritten by installation. A real successful new Google registration is the only path that creates its intended new student account.

Proposal/LPJ H+7, service configuration, configurable approvals, private storage and all unrelated modules are unchanged. Credentials are not added to application source, documentation or build assets.

## Verification

Provider HTTP is simulated through Guzzle responses in isolated SQLite tests while exercising the real Socialite state, PKCE and userinfo mapping code. Real Gmail consent is a separate operator check and cannot be inferred from these tests.

| Check | Final result |
| --- | --- |
| Auth, Settings, Integration foundation/schema, account design and Proposal–LPJ selection | **PASS: 186 tests, 1,450 assertions, 46.213 seconds**, zero failures/errors |
| New Google-specific coverage | **34 cases included above**: real Socialite state/PKCE exchange, registration/mapping for four roles, local password/consent linking, replay/expiry/cancellation, inactive/deleted/division denial, NIM completion, 2FA completion/revocation/expiry, rollback and redacted failures/partial-login cleanup |
| All JavaScript tests | PASS: 46 tests, zero failures/skips |
| Pint | PASS |
| PHPStan | PASS, zero errors, no new ignores or baseline; all files analyzed sequentially with `--debug` and CLI OPcache disabled |
| Production build (`npm.cmd run build`) | PASS: 31 modules, 8.22 seconds; existing optional Fontaine notice is nonblocking |
| `php artisan optimize:clear` | PASS |
| Routes | Six Google routes registered; guest/auth/password-confirmation boundaries, private headers and throttling verified |
| Repository credential scan / Git | `.env` ignored and untracked; supplied Client Secret found in zero tracked/untracked nonignored repository files; `git diff --check` passed |
| Local HTTP | `/login` HTTP 200, Google button and local form both rendered; `/auth/google` HTTP 302 with exact callback/state/PKCE S256 |
| Live Google authorization | Callback accepted; sign-in identifier page HTTP 200, no OAuth error |
| Existing local foundation | `lpka_umtas` verified as local; identity-key column and mahasiswa role present; no migration needed |
| Personal Gmail → real callback → profile/dashboard | **MANUAL CHECK PENDING**: replacement secret resolves the earlier client-authentication rejection; live dummy-code probe returns 400 / invalid_grant |

The initial selected run passed 175/180. Five new preservation comparisons used an in-memory factory instance against a freshly loaded row (attribute order, database default fields and boolean storage type differed). The baseline now also reads a fresh row, retaining strict before/after comparisons; those cases pass without changing application behavior. Additional negative cases and partial-session cleanup bring the final selection to 186. Existing tests were not deleted, disabled or skipped. The previous design assertion that Google was unsupported now checks the real supported route conditionally.

Windows exhausted paging/shared-memory resources during concurrent checks. Final checks ran sequentially; PHP CLI OPcache was disabled for parent/child tests, and PHPStan `--debug` disabled parallel workers. No analysis rule, assertion, memory safety check or authorization was bypassed. The test database remains isolated SQLite. Full application regression/MySQL-suite results from earlier tasks are not presented as results of this selection.

Sanitized output remains outside Git in `%TEMP%/lpka-google-*.log`. Development server logs use Laravel's router path logging, which omits query strings. No dummy user or mapping was inserted into the working database; a read-only foundation probe before personal Gmail testing found zero Google mappings.

## File inventory

Created: `app/DTOs/Integrations/GoogleIdentity.php`, `app/Services/Integrations/GoogleOAuth.php`, `app/Actions/Integrations/ResolveGoogleAccountAction.php`, `app/Http/Controllers/Auth/GoogleAuthController.php`, `app/Http/Middleware/ValidateGoogleTwoFactorChallenge.php`, `routes/google-auth.php`, `resources/views/components/google-sign-in.blade.php`, `resources/views/livewire/auth/google-link.blade.php`, `tests/Feature/Auth/GoogleAuthenticationTest.php`, this document.

Modified: ignored local `.env`; safe `.env.example` placeholders; `composer.json`/`composer.lock`; `config/services.php`; web route registration and bootstrap middleware; the existing profile component/view; login/register views; `resources/css/account.css`; the prior account-design test's no-Google assumption (replaced with conditional checks for the now-supported route). Existing tests are retained.

## Operator acceptance checks

### Local callback connection refused — 21 October 2026

An operator screenshot showed `ERR_CONNECTION_REFUSED` at `localhost:8000/auth/google/callback`. The local check confirmed no listening server on port 8000. Existing APP_URL/callback both matched `http://localhost:8000`, credentials were configured, and session settings were appropriate for local HTTP. No OAuth code, secret or user record was changed. The development PHP server was restarted on loopback with Laravel's router and CLI OPcache disabled. HTTP checks then passed: login 200, Google start 302 to accounts.google.com, exact callback, session state and PKCE S256 present. This proves local availability/authorization startup, not a completed personal Gmail login.

After a server interruption, reopen `/login` and start Google sign-in again instead of refreshing the old callback. For a terminal-managed server, run `php -d opcache.enable_cli=0 artisan serve --host=127.0.0.1 --port=8000` from the project and leave that terminal running. Continue using `http://localhost:8000/login` consistently. Do not replay or copy callback authorization codes into diagnostics.

1. Save the exact callback on the correct Web OAuth Client, then open the local login page in a normal browser and select Gmail. Observe success or record the exact visible Google error; never copy secrets/codes.
2. New Gmail: mahasiswa only, own profile/NIM completion, then role-aware dashboard. Returning mapped Gmail: same account with no duplicate identity/user.
3. Existing local email: still guest after OAuth, local password/2FA, password confirmation, explicit linking consent, then subsequent Google login. Declining/expiring consent creates no mapping.
4. Existing confirmed 2FA: valid code/recovery required; inactive/deleted/invalid-division accounts denied. Email/password remains usable. The login page offers Google and email/password only; the passkey login control was removed at the operator's request on 21 October. Existing stored passkeys and account-security settings were not deleted.
5. Review Google button and link consent on desktop/mobile, keyboard focus and reduced motion.

### Local origin repair — 26 October 2026

The active site used `http://lpka-umtas.test`, while the configured callback remained `http://localhost:8000/auth/google/callback`. Nothing was listening on port 8000. The browser therefore either returned to an unavailable server or returned without the host-only cookie containing the OAuth transaction.

`GoogleOAuth::startUrl()` now derives the trusted origin from the configured callback. `GoogleAuthController::redirect()` redirects to that origin **before** invoking Socialite. It retains the route intent: guest login restarts at `/auth/google`, while authenticated linking restarts at `/settings/google/connect` and passes through the destination's authentication and password-confirmation middleware. No user ID, authorization code, state, PKCE verifier, password confirmation or query-supplied redirect destination is forwarded between origins. Relative callbacks, non-HTTP(S) schemes and URLs containing user credentials are rejected. Existing callback validation, linking consent, roles, account restrictions and two-factor authentication are unchanged.

The loopback development server was started using the existing runtime:

```powershell
php -d opcache.enable_cli=0 artisan serve --host=127.0.0.1 --port=8000 --tries=1 --no-reload
```

Keep that server running while using the localhost callback. Restart it after stopping the terminal/session; this repair does not install an operating-system service or alter Google Console registration. No credential, environment file, user record, migration, seeder, role or permission was changed.

Live checks: Herd start **302** to the localhost start route; localhost login **200**; Socialite start **302** to `accounts.google.com` with the exact configured callback, session state, PKCE **S256** and `no-referrer`; Google sign-in identifier page **200**. A deliberately invalid nonuser authorization code returned **400 / invalid_grant**, rather than `invalid_client`; the probe printed only an allowlisted error code/status. This is a configuration diagnostic, not proof of a completed personal Google login. Account selection, consent and arrival at the profile/dashboard still require the user's fresh sign-in.

Seven origin regression cases were added to `GoogleAuthenticationTest.php`: Herd and numeric-loopback entry, authenticated linking, HTTPS/nondefault-port callbacks, query parameter isolation, credential-bearing callback URLs, non-web schemes and relative callbacks. The Google authentication selection passed **43 tests / 391 assertions**. No existing assertion was removed or bypassed.

Final Auth, Settings and account-design regression selection: **134 tests / 1,201 assertions passed** using isolated compiled views. One pre-existing account-navigation assertion expected two links for every role despite the already-installed Kepala LPKA signing tab. It now compares the exact authorized route list for each role, preserving the existing signing-access rules. Pint and `git diff --check` passed. PHPStan passed on both changed application classes with zero errors; its initial worker exceeded the local 128 MB limit, so the successful run used the command's `--memory-limit=512M` option without editing runtime configuration.
