# Design V4 — Authentication and account settings

**IMPLEMENTED / AUTOMATICALLY VERIFIED** for the completed checks below. **MANUAL QA PENDING** for browser, device, keyboard and visual acceptance. This is a presentation change on **design/v4**; authentication and application business behavior are retained. No commit, push or merge is performed.

## Baseline and scope

The starting branch was **design/v3** at **e1050c6**, `fix: finalize Design V3 dashboards and responsive mobile layout`. Its working tree was clean, and the committed checkpoint contains the V3 mobile refinements and critical shell repair. The new branch was created from that checkpoint. The brief reports the user's manual approval of the final V3 dashboard; this is prior user-reported verification, not new V4 browser evidence.

The existing AGENTS, PRD, ERD, implementation plan and Design V1–V3/Revision V2 documentation guided the scope. Existing Fortify routes, provider views, configured features, Livewire settings, public layout, repaired dashboard shell and security tests were inspected before editing. V4 changes only account presentation, a small shared page-title correction, a new CSS module and presentation tests. Public content, operational pages and the V3 shell remain recognizable and their source templates/styles are retained.

## Authentication composition and supported pages

The canonical `layouts/auth.blade.php` now owns a native institutional shell. The existing simple, card and split entry points delegate to it. Desktop has a restrained navy identity column and a white form column, with a maximum 28rem form width. Below 1024px the shell becomes one column; the navy area places the logo beside the identity, and the form uses the available width. The identity note is omitted on smaller screens.

The original `public/images/branding/lpka-logo.png` is used directly with intrinsic 1881×1881 dimensions, automatic height and object containment. It is neither cropped nor regenerated. Its SHA-256 remains **8D65E838C25717429B737FCA29B86CA18B37BE517D51D68CF9A96949F9054A97**. Display width is 112px on desktop, 80px below 1024px and 72px below 480px. The full LPKA name and Universitas Muhammadiyah Tasikmalaya appear beside/below it.

| Existing screen | Presentation change | Preserved operation |
| --- | --- | --- |
| `/login` | Masuk ke LPKA, labelled email/password, normal-flow recovery link, remember control, supported passkey action, registration and website links. | Existing `login.store` POST, CSRF, old email/remember state, session, redirects, validation and throttles. |
| `/register` | Required indicators, readable spacing, unique-password guidance and confirmation field. | Exactly name, email, password and password_confirmation; existing registration rules and mahasiswa assignment. |
| `/forgot-password` | Clear email/inbox instructions and announced status feedback. | Existing reset-link POST and responses. See the separate pre-existing response finding below. |
| `/reset-password/{token}` | Shared composition and associated email/password fields. | Token remains in its intended hidden control, supplied email and password rules unchanged. |
| `/email/verify` | One page heading, clear resend feedback and accessible actions. | Existing verification notification and logout POST forms, CSRF and verification boundary. |
| `/user/confirm-password` | Comfortable password form and supported passkey confirmation. | Existing password confirmation and actual passkey routes. |
| `/two-factor-challenge` | One page heading, visible OTP/recovery labels, recovery mode switched by a native button. | Existing challenge POST, session, code clearing, focus logic and recovery validation. |

Passkey login/confirmation UI is rendered only when the existing feature and both named routes are available; its existing client support check still determines browser availability. Registration and recovery links also respect existing feature configuration. No feature is enabled to make a button appear. Passkey enrollment remains in the existing authorized security screen.

The two-factor challenge and both passkey components retain their original client-state blocks byte-for-byte. WebAuthn requests, challenge/session state and credential handling are unchanged. Password visibility uses the installed Flux control.

## Profile, security and appearance

The existing dashboard shell wraps all three settings screens. The account subnavigation uses the existing named routes and current-page state. On phones it becomes wrapping horizontal navigation above the content; the repaired off-canvas dashboard sidebar is retained.

- **Profile:** native associated name/email labels, required indicators and a clear save action. Existing Livewire values and methods are retained; email changes still require verification. An unverified account retains its resend action.
- **Security:** password, two-factor and passkey sections have a clear heading hierarchy and dividers. Real QR/setup controls remain; only their decorative frame and rigid dimensions are reduced. Setup/copy and passkey removal actions have accessible labels. Passkey metadata/actions can wrap, and account modals no longer request a desktop minimum width.
- **Recovery codes:** the existing authorized visibility/regeneration flow is retained with a simpler bordered section.
- **Appearance:** the existing Light/Dark/System preference is still saved by Flux. The interface explains that the approved account/workspace remains light.
- **Account deletion:** the existing verified-profile condition, password confirmation, modal and deletion action are retained. V4 adds no deletion capability or role editor.

Some existing security headings, dynamic modal text, validation/toast messages and vendor control labels remain in English. The established security tests were preserved unchanged, including their existing labels. V4 supplies Indonesian page titles, field labels and navigation without changing security responses or translating backend behavior.

## Shared visual and accessibility rules

`account.css` uses the approved navy **#0B2D59**, institutional blue **#164E80**, soft **#F4F7FB** background, white forms and readable **#303846** text. Gold is restrained to identity focus emphasis. Instrument Sans remains the primary family; Georgia is used for the institutional identity and authentication page heading. Thin borders, 6px controls and a 10px shell replace generic decorative treatment.

The shared head maps existing English settings titles to Indonesian browser titles. If the configured app name is still the starter value `Laravel`, only the rendered title falls back to LPKA UMTAS; a configured institutional name is preserved. No configuration or environment value is changed.

The dark utility variant now excludes both the existing dashboard and the new authentication scope. Account forms remain light with a saved dark preference; public theme behavior and Flux's stored appearance feature are retained. There is no global removal of the framework's theme feature. V3 dashboard/public CSS, navigation JS and shell templates are unchanged.

New account input presentation uses a native label, stable input ID, field error container and `aria-describedby`. Descriptions and required indicators are readable; the existing Flux error handling supplies invalid state and announced escaped messages. Password input values are never restored from old input. Correct autocomplete attributes, native recovery buttons, explicit non-submit passkey actions, focus-visible rings, 44px form actions/navigation and a skip link improve keyboard access. The original OTP component and password toggle remain.

At narrow widths the form shell has one track, 16px input text, flexible buttons/navigation and no dashboard grid hooks. The minimum content widths and responsive QR/modal limits are source-reviewed. These measures and automated rendered-response tests do **not** establish actual browser geometry, mobile overflow or visual correctness.

## Authorization and application boundaries

All four existing roles retain their own dashboard and account journeys: mahasiswa, super_admin, kepala_bagian and kepala_lpka. Website return links use the named home route, not browser history. Authentication chrome exposes Dashboard only for an authenticated verified account passing the existing dashboard gate. Logout remains the existing CSRF POST; settings links use existing routes.

Guests still redirect from all settings screens. An unverified account may access the existing profile screen, while security/appearance still require verification; security retains configured password confirmation. Division isolation, confidential services, private downloads and every operational action remain governed by their existing backend.

No application PHP, route, config, schema, migration, seeder, permission, dependency, production JavaScript, private file or official logo changes were made. Existing authentication/settings security tests are unchanged. No development database migration or setup seeder was required or run.

## Tests and final verification

New `tests/Feature/Design/AccountDesignTest.php` adds **39 cases** covering supported guest forms, real endpoints and CSRF, original logo/chrome, native field associations, supported/disabled features, reset token placement, verification boundaries, actual invalid recovery-code feedback, escaped status/error output, preserved Livewire values, Livewire profile error rendering, settings for every role, login/dashboard/public/settings/logout round trips, guest denial and all three layout aliases.

Initial presentation checks identified native-label and test fixture assumptions. The final input component uses real labels. The new tests match Flux's existing checkbox and Livewire's snapshot-based field state. JSON-session error fixtures match the application's actual serialization; a real failed two-factor POST and Livewire validation additionally verify error rendering. No legacy security assertion was changed, removed or skipped.

Checks use Herd PHP **8.4.26**, the existing default **SQLite** test environment and a 512MB test-child limit. Feature suites run sequentially. There is no MySQL acceptance rerun or live-data reset for this UI-only change.

| Final check | Result |
| --- | --- |
| Focused Design + Auth + Settings + Foundation suite | **PASS: 218 tests, 1,934 assertions, 58.638 seconds.** Includes all 39 new presentation cases and existing authentication/settings security checks. |
| Full `php artisan test --compact -d memory_limit=512M` | **PASS: 1,030 tests, zero failed, 7,167 assertions, 168.472 seconds.** |
| `node --test tests/Frontend/*.mjs` | **PASS: 23 tests, zero failed/skipped, 248.6253ms.** |
| `php vendor/bin/pint --test` | **PASS.** |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | **PASS: zero errors.** |
| `npm.cmd run build` | **PASS: 25 modules transformed, 4.70 seconds.** Existing optional Fontaine notice and plugin timing notice are non-blocking; no dependency added. |
| `git diff --check` | **PASS after final documentation.** |
| Source preservation audit | PASS: original logo hash, three authentication/passkey client-state blocks, backend/routes/config/schema/dependencies, existing security tests and V1–V3 public/dashboard shell sources unchanged. |
| Browser/device visual QA | **PENDING**, runtime initialization failed as described below. |

The production manifest and stylesheet include the account shell/field rules, retained public/dashboard scopes and the authentication/dashboard dark-utility exclusion. Generated assets were rebuilt; the existing Vite hot marker is retained. This is asset verification, not browser visual QA. `npm.cmd` invokes the normal build script without PowerShell's `npm.ps1` restriction.

Final Git review remains on **design/v4** at **e1050c6**: **24 modified tracked files, 5 new files, zero deleted or staged files**. All changes are scoped to resources, the new presentation test and this documentation. No automatic commit, push or merge occurred.

## Visual QA — MANUAL QA PENDING

The computer-use skill was read and browser initialization was attempted with both CUA and the computer-use runtime. Both returned **failed to write kernel assets: The system cannot find the path specified. (os error 3)**. No working browser session, screenshots or measured browser layout were obtained. No V4 page is claimed manually verified. Passing HTTP/rendered HTML, compiled CSS and simulated JavaScript tests cannot establish visual usability.

Use **http://lpka-umtas.test** and controlled QA accounts/data. Test **320, 360, 375, 390, 428, 768, 1024 and 1440px**, portrait/short-height screens, text zoom and saved Light/Dark/System preferences.

1. Inspect login and registration at every width: original logo proportions, full readable identity, light form, labels and focus, recovery/registration links, remember state and password toggle. Submit invalid values and inspect wrapping/field feedback; use keyboard and a screen reader.
2. Exercise real forgot/reset flows with an authorized QA mailbox and valid reset link. Check status/errors, password guidance, token privacy, expiration behavior and return navigation.
3. Use an unverified QA account for email verification/resend/logout, and confirm Dashboard is absent until verification. Exercise required password confirmation and return to security.
4. Exercise an approved QA two-factor setup: actual QR visibility, OTP entry, invalid OTP/recovery feedback, switching modes, recovery code visibility/regeneration and focus. Confirm challenge is never bypassed.
5. On a supporting browser/device, exercise existing passkey enrollment, login, confirmation and removal. Check unsupported/cancelled/error states without treating presentation tests as WebAuthn device verification.
6. For each of the four roles, inspect profile/security/appearance, preserved values, successful/failed saves, existing confirmation dialogs, website/dashboard/account/logout round trips and unauthorized access redirects.
7. Recheck the public homepage and a representative authorized dashboard at phone/tablet/desktop widths. Open/close the V3 drawer, Escape, resize, repeated Livewire navigation, long titles and account modals; main must remain light and usable.
8. Measure `document.documentElement.scrollWidth <= document.documentElement.clientWidth` with navigation/dialogs closed and open. Inspect actual rects, clipping, backgrounds, contrast, touch targets and keyboard focus rather than relying on class names.

## Existing functional finding and deferred work

**Separate pre-existing functional finding:** the installed Fortify reset-link controller returns a success response for a known account and its failed reset-link response exposes the unknown-email error (and JSON 422). This can distinguish whether an unrelated email is registered. V4 introduces no additional account-existence explanation, but it does not claim the existing reset flow is enumeration-resistant. Changing that security response is outside this strict presentation task and requires a separately authorized functional correction; existing responses/security tests were preserved.

Google OAuth/social login, new authentication methods, new profile fields, privileged role editing, permission/schema changes, operational redesign, deployment and release are **DEFERRED**. Browser/mobile visual acceptance remains pending. The existing registration, deletion, 2FA and passkey features are styled only because they already exist.

## Exact file inventory

V4 adds **5 files** and modifies **24 tracked files**, with no deletion. Generated build output remains ignored. No secrets, reset token, private upload, database dump or temporary helper is added to Git.

Created:

- `docs/DESIGN_V4.md`
- `resources/css/account.css`
- `resources/views/components/account-input.blade.php`
- `resources/views/components/auth-brand.blade.php`
- `tests/Feature/Design/AccountDesignTest.php`

Modified:

- `resources/css/app.css`
- `resources/views/components/auth-header.blade.php`
- `resources/views/components/auth-session-status.blade.php`
- `resources/views/components/passkey-registration.blade.php`
- `resources/views/components/passkey-verify.blade.php`
- `resources/views/components/settings/layout.blade.php`
- `resources/views/layouts/auth.blade.php`
- `resources/views/layouts/auth/card.blade.php`
- `resources/views/layouts/auth/simple.blade.php`
- `resources/views/layouts/auth/split.blade.php`
- `resources/views/livewire/auth/confirm-password.blade.php`
- `resources/views/livewire/auth/forgot-password.blade.php`
- `resources/views/livewire/auth/login.blade.php`
- `resources/views/livewire/auth/register.blade.php`
- `resources/views/livewire/auth/reset-password.blade.php`
- `resources/views/livewire/auth/two-factor-challenge.blade.php`
- `resources/views/livewire/auth/verify-email.blade.php`
- `resources/views/livewire/settings/appearance.blade.php`
- `resources/views/livewire/settings/delete-user-form.blade.php`
- `resources/views/livewire/settings/profile.blade.php`
- `resources/views/livewire/settings/security.blade.php`
- `resources/views/livewire/settings/two-factor/recovery-codes.blade.php`
- `resources/views/partials/head.blade.php`
- `resources/views/partials/settings-heading.blade.php`

Proposed commit after visual review: **feat: refine institutional authentication and account settings**.

The next step is the user's visual review and the manual matrix above. Work stops at Design V4; no automatic commit, push, merge or later redesign is performed.
