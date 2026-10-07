# Phase 9 — External Integration Foundation

Phase 9 prepares typed provider boundaries, disabled/test drivers, read-only profile checks, safe identity mapping, queued applicant email, operational logs, and a Super Admin status interface. Phase 1–8 were complete at commit `f505215` and remain intact. Local Laravel/Fortify login, password reset, verification, account activation, permissions, submission decisions, database notifications, questionnaires, archives, and reporting remain authoritative.

Official UMTAS API specifications, SSO protocol/credentials, Tracer Study specifications, WhatsApp provider details, and production integration secrets have not been supplied. No campus HTTP adapter, external login flow, webhook receiver, browser automation, scraping, or guessed endpoint is implemented. No dependency, role, permission, or seeder is added. Phase 10 and final visual redesign are outside this implementation.

## Current readiness

| Integration | Implemented foundation | Current external operation | Required before live use |
| --- | --- | --- | --- |
| SIAKAD | Student lookup contract, optional typed profile fields, disabled/fake drivers, queued read-only lookup | Disabled; no HTTP adapter | Approved API documentation, authentication details, response/data rules, adapter, and tests |
| Campus SSO | Protocol-neutral assertion-verification contract, typed identity, controlled account mapping | Disabled; local login remains unchanged | Official protocol and endpoints, trust/validation rules, credentials, callback/state/replay rules, approved account-linking requirements, and adapter |
| Tracer Study | Alumni lookup contract, optional typed alumni fields, disabled/fake drivers, queued read-only lookup | Disabled; no HTTP adapter | Approved lookup/verification API, credentials, data rules, adapter, and tests |
| Email | Existing Laravel Mail transport, generic applicant mailable, queued dispatch/execution | Workflow email disabled by default; local array mode is available for opt-in development | Approved sender/SMTP configuration, TLS, explicit enablement, asynchronous queue, and workers; live delivery has not been tested |
| WhatsApp | Template-based messaging contract, disabled/fake drivers, delivery idempotency key | Disabled; no automatic WhatsApp notices | Official provider API/template requirements, credentials, approved recipient/consent rules, adapter, and tests |
| Generic APIs/webhooks | Shared registry/execution/log architecture, outbound security requirements, documented inbound pattern | No provider or anonymous mutation endpoint | Provider-specific typed adapter/contracts, approved endpoints and signatures, validation, rate/replay/idempotency rules, and tests |

Supplying environment values alone cannot activate an unimplemented campus provider. The only campus drivers accepted in this phase are disabled and automated-test fakes. Status means configuration/readiness, not a successful network connection. The Phase 8 Tracer Study report type remains a database archive classification and has no integration behavior.

## Architecture and contracts

`IntegrationServiceProvider` registers contract bindings, reusable fake instances for automated tests, administrative gates, and the manual-check limiter. `IntegrationRegistry` selects providers and returns a safe `IntegrationState`; credentials are never part of that state. Unknown drivers, disabled flags, and unsupported configurations fail closed. Fake drivers resolve only in the `testing` application environment, even if enabled in local or production configuration.

Contracts:

- `StudentInformationProvider::findStudentByNim(string): ?StudentData`.
- `AlumniInformationProvider::findAlumniByNim(string): ?AlumniData`.
- `CampusSsoProvider::verifyAssertion(string): ?SsoIdentity`.
- `MessagingProvider::sendMessage(OutboundMessage): IntegrationResult`.

Lookup identifiers, assertions, and outbound message arguments use `SensitiveParameter` at their provider boundaries. The single stateless `DisabledIntegrationProvider` implements all four contracts without network calls: lookups/SSO return null, and messaging returns `SKIPPED / DISABLED`. Four dedicated fake providers keep fixtures only in memory. The messaging fake deduplicates by delivery key, and the SSO fake indexes opaque test assertions by hash. They are test doubles, not production authentication or provider emulators.

Immutable DTOs:

- `StudentData`: NIM, optional name/faculty/study program/academic status/email/cohort. No role or permission claims.
- `AlumniData`: NIM, optional name/study program/graduation year/verified flag.
- `SsoIdentity`: provider, external subject, optional name/email. No password, access token, role, or permission claim.
- `OutboundMessage`: destination, 64-character delivery key, and the fixed `submission_update` template. Arbitrary free-text bodies are not supported.
- `IntegrationState`: safe key/name, requested/effective enabled flags, configured flag, allowlisted driver name, and controlled explanation.
- `IntegrationResult`: SUCCESS/SKIPPED outcome, safe code, optional found flag.

Provider-specific code is isolated from models, unrelated controllers, and Blade. Future official adapters replace registry selections and must validate provider responses into these DTOs. Adding an adapter does not authorize it to change application roles, protected profiles, or workflow decisions.

## Configuration and secrets

`config/integrations.php` contains separate SIAKAD, SSO, Tracer, WhatsApp, and email settings. `.env.example` supplies false enabled flags, disabled campus drivers, empty URL/token/client/redirect placeholders, and the safe array email transport. `.env` and global PHP settings are unchanged.

Campus setting prefixes are `INTEGRATIONS_SIAKAD_*`, `INTEGRATIONS_SSO_*`, `INTEGRATIONS_TRACER_*`, and `INTEGRATIONS_WHATSAPP_*`. Workflow email uses `INTEGRATIONS_EMAIL_ENABLED` and `INTEGRATIONS_EMAIL_MAILER`. SMTP credentials remain in Laravel's existing environment-backed `mail` configuration. No secret is persisted in either new database table or exposed by the UI.

Email supports `array` outside production or explicitly configured Laravel `smtp`. Log/cloud/failover/custom mailers are not used by the new workflow integration. Array transport is an in-process local sink and cannot appear operational in production. SMTP readiness checks transport, host/port, scheme, bounded timeout, sender address, required TLS, automatic TLS, certificate verification, and the absence of a credential-bearing SMTP URL override. SMTP execution also requires a persistent asynchronous database/Redis/SQS/Beanstalkd queue; sync/null/custom fallback connections cannot trigger network mail through this integration.

Laravel SMTP is configured with a ten-second socket timeout, required TLS, automatic TLS, and peer verification. This preserves the existing mail foundation and avoids a new provider SDK. The default workflow email flag remains false.

The future HTTP policy specifies HTTPS only, ten-second total and three-second connection timeout, at most two HTTP attempts, TLS verification, and no redirects. These are adapter requirements; no HTTP client consumes institutional URLs in this phase. Future adapters must enforce these requirements, use institution-approved hosts/paths, validate responses, minimize data, and avoid logging credentials, authorization headers, or payloads. A provider's retry budget must account for both HTTP and queue retries.

## Schema and model relationships

Migrations: `database/migrations/2026_10_07_000012_create_integration_foundation_tables.php` and `2026_10_07_000013_make_external_identity_uniqueness_portable.php`.

| Table | Fields and safeguards |
| --- | --- |
| `external_identities` | Existing user, canonical provider code, opaque external subject, required unique 64-character SHA-256 `identity_key`, optional administrator creator, timestamps. The key enforces exact provider/subject uniqueness independently of database collation. User deletion is restricted; a removed creator becomes null. No password, assertion, access/refresh token, or secret column. |
| `integration_logs` | Integration/operation, direction, PENDING/SUCCESS/FAILED/SKIPPED status, unique hashed idempotency key, optional safe subject type/ID and requesting user, attempt count, start/finish/reservation timestamps, allowlisted error code, safe metadata, timestamps. Requesting user becomes null on deletion. |

Log indexes cover integration/time, status/time, subject type/ID, and integration/status/finish time. Subject references are historical IDs, not cascading polymorphic records. No provider-specific tables or configuration/secret table is introduced.

`ExternalIdentity` belongs to its user and creator; `User::externalIdentities()` exposes mappings. `IntegrationLog` belongs to its optional requesting user. Integration logs may transition through their operational states via server-side services; ordinary deletion is rejected, and there is no edit/delete UI. External identity mappings reject ordinary Eloquent updates/deletes.

Provider codes retain the existing lowercase ASCII validation (`[a-z][a-z0-9_-]{1,39}`). Subjects are opaque, valid UTF-8 strings of at most 255 characters without ASCII control characters. They are not trimmed, case-folded, or Unicode-normalized. Case, accents, Unicode composition, leading/trailing spaces, and provider namespaces distinguish identities.

`ExternalIdentity::keyFor` hashes the byte sequence `pack('N', strlen(provider)) + provider + pack('N', strlen(subject)) + subject` with SHA-256, producing lowercase hexadecimal. The length prefixes make the pair unambiguous. Model creation always derives the key; supplied keys cannot override it. The action queries by this key and compares both stored strings byte-for-byte before accepting a mapping, failing closed on a hash collision or inconsistent stored key. Future identity lookups must use the same key and exact-value check rather than collation-dependent raw subject equality.

Fresh databases run the corrected original migration without a named collation, followed by the portable upgrade. For development MySQL where the original migration already ran, the new migration adds a nullable key, validates/backfills retained mappings, installs the unique/non-null key guard, then removes the old composite constraint and resets the subject column to the database's normal string definition. No Phase 1–8 table or historical mapping field is rewritten or deleted. All schema operations use Laravel's portable schema builder; no database-specific hashing function or collation is needed.

The upgrade can resume after partial DDL/backfill and rejects invalid legacy records or inconsistent keys without deleting them. Apply it with `php artisan migrate` while mapping writes are paused. This security migration intentionally refuses rollback: reinstating the previous constraint could reject valid case/space-distinct mappings. Corrections use another forward migration. Development verification compared checksums of all existing columns in 44 tables before/after and confirmed every existing value was preserved.

## Account mapping and SSO boundary

The SSO contract is protocol-neutral. A future adapter must verify the official provider's assertion, issuer/audience/signature and protocol-specific state/nonce/replay rules before returning `SsoIdentity`. No OAuth/OIDC/SAML protocol, authorization URL, callback route, login button, or automatic account match is chosen here.

`LinkExternalIdentityAction` is a backend foundation for a verified identity and an existing account. It requires an active, verified Super Admin with both `manage-settings` and `manage-users`. It validates provider/subject shape, locks the target account, requires that account to remain active, inserts the unique mapping transactionally, and records `EXTERNAL_IDENTITY_LINKED` with safe user/actor references. Repeating the same link is idempotent; a subject already mapped to another user is rejected. Different-case opaque subjects remain distinct.

No user is created, logged in, promoted, given permissions, or matched merely because an external email/claim resembles a local account. Profile, division, active state, verification state, and roles are not modified. No public/manual string-link endpoint is registered. Reassignment and unlinking await approved institutional account-recovery rules.

## Read-only profile checks

`RequestProfileSyncAction` authorizes the Super Admin, requires an enabled supported provider, an active account with a locally stored NIM, and a valid request UUID. It creates a scoped idempotency key, a PENDING operational log, and one `INTEGRATION_SYNC_REQUESTED` audit event in a transaction. Repeated identical requests do not add jobs or audit events. The job is dispatched after commit; queue failure records a safe failure code.

`SyncExternalProfile` reloads the log, validates its operation, rechecks provider availability and the requesting administrator's active/verified/capability state, then reloads the subject's current NIM. Missing/revoked subjects or identifiers produce safe SKIPPED codes. A completed lookup records only whether the typed profile exists. An unknown student/alumnus is a successful lookup with `found: false`, not a crash or identity disclosure to an applicant.

Despite the synchronization job name, this phase performs a read-only check. It never saves the returned name/email/academic state, assigns roles, approves submissions, or writes external profile payloads. The production interface does not offer these actions while campus adapters are unavailable. Future prefill or synchronization must have explicit institution-approved field ownership and conflict rules.

## Email behavior

The existing `SubmissionWorkflowNotifier` still sends all existing database notifications. It additionally asks `SubmissionEmailDispatcher` to schedule an opt-in email for authenticated applicants on only four meaningful events: submitted, revision requested, completed, and rejected. Intermediate workflow/reviewer notifications are not duplicated into email. Guests retain their existing tracking behavior and receive no unverified-address email.

Scheduling uses `DB::afterCommit` and a deterministic key based on the history event, applicant, and event name. Rollback discards scheduling. Repeated scheduling for the same event reuses its operational record. Queue envelopes contain only the integration log ID, not a submission model, recipient address, NIM, title, comment, file, assertion, or configuration secret.

`SendSubmissionEmail` rechecks email configuration and reloads the current submission/applicant when it executes. The recipient must have a verified address and retain resource authorization. Revoked, inactive, unverified, missing, or no-longer-authorized recipients are skipped. Changes to configuration before execution are also respected.

`SubmissionUpdateMail` is deliberately generic for both ordinary and confidential services: a notice that an application update is available and an authenticated dashboard link. It contains no title, service name, outcome, tracking code, student identifier, reviewer note, internal comment, questionnaire answer, or attachment. The required destination address is used only by Laravel Mail during delivery.

A delivery/provider exception is sanitized by the execution runner; a queue/logging failure after commit is caught by the dispatcher with a controlled application event. Completed decisions, approval records, histories, and database notifications are preserved. Live SMTP delivery is not claimed or tested without approved institutional configuration.

## Execution, retries, and idempotency

`IntegrationRunner` uses a short row-locked transaction to claim a PENDING execution, increment its attempt count, and reserve it for 45 seconds. Provider work occurs outside the database transaction. Active reservations and terminal records prevent duplicate execution. Result/failure writes are conditioned on the same attempt count so an older execution cannot replace a newer attempt's state. The idempotency recorder rejects reuse of a key for a different operation, subject, or actor.

Both jobs use the `integrations` queue, three attempts, a 30-second timeout, and 30/120-second retry backoff. Provider errors leave PENDING until the final allowed attempt, which becomes FAILED. Timeouts fail terminally through `failOnTimeout`; failure callbacks store a fixed `JOB_FAILED` code. SUCCESS/SKIPPED/FAILED records are not retried by duplicate job delivery.

The framework's existing queue/failed-job tables are reused. Deployment requires workers, for example:

```shell
php artisan queue:work --queue=integrations,default --tries=3 --timeout=30
```

The queue's reservation/retry interval must exceed the job timeout and execution lease; the existing database queue default is 90 seconds. The UI reports the configured connection and explicitly does not claim workers are running. No worker/service is started by this implementation.

Email delivery is at least once when a provider accepts a message but execution stops before recording success. Database keys and leases prevent ordinary repeats but cannot promise exactly-once SMTP delivery. Future messaging/API providers must receive the same delivery key where their official API supports idempotency. The fake messaging provider demonstrates that contract without making external calls.

## Operational logging and audit

`IntegrationLogRecorder` registers operations for each integration, validates keys and subject types, and keeps only `found` booleans and the four allowed applicant event names in metadata. Error codes map to controlled Indonesian explanations; raw exception messages and causes are discarded. `IntegrationExecutionFailed` does not chain the provider exception, so normal failed-job exception storage receives a sanitized failure rather than provider credentials/payloads.

No request/response body, email, NIM, phone, assertion, token, API key, authorization header, document, questionnaire answer, private note, IP address, or user agent is stored in the operational log. The views sanitize metadata again, whitelist integration/operation names, and render controlled error explanations instead of raw JSON/error strings.

`AuditRecorder` adds only `INTEGRATION_SYNC_REQUESTED` and `EXTERNAL_IDENTITY_LINKED`; it allowlists the integration key for administrative request metadata. Technical retries/deliveries do not produce duplicate audit events. `SubmissionHistory`, `SubmissionApproval`, and Phase 8 `AuditLog` remain separate and authoritative in their existing domains.

## Authorization, routes, and UI

Integration administration requires the existing Super Admin role, an active verified account, and `manage-settings`. Mixed mahasiswa or kepala_bagian assignments retain the restrictive denial. Mapping additionally requires `manage-users`. Directly granting configuration permissions to another role does not grant integration access. Guests, students, division heads, and Kepala LPKA cannot access status, logs, or action URLs.

All routes use authentication, verified-email middleware, and the existing private/no-store/noindex/no-referrer middleware. Policies/gates and requests enforce access server-side, including individual log URLs. Manual checks use web CSRF protection and a five-request-per-minute account limiter. No raw URL, token, NIM, role, permissions, or payload can be submitted to the manual-check form.

| Method and path | Name / purpose |
| --- | --- |
| `GET /dashboard/integrations` | `integrations.index`: safe readiness, last execution, last success, recent failure, and paginated/filterable logs |
| `GET /dashboard/integrations/logs/{log}` | `integrations.logs.show`: authorized read-only safe execution detail |
| `POST /dashboard/integrations/sync` | `integrations.sync`: authorized configured read-only profile check |

The sidebar shows Integrasi only when its gate allows access. The institutional interface uses compact tables, restrained borders, explicit unavailable/local-test messages, and thirty-row log pagination. Filters cover integration, operation, status, and validated dates. Status queries are bounded to the five registered integrations and use indexed latest/aggregate queries rather than loading all logs. No fake connected badge, credentials editor, decorative marketplace, or health-check network call is added.

## Future generic API and webhook pattern

No provider-independent anonymous webhook endpoint is registered. Before implementing one, an official provider must define the signature algorithm and raw-byte canonicalization, secret rotation, timestamp tolerance, replay/event ID handling, and strict event payload schema. A receiver must verify the signature first, apply rate limiting, enforce replay/idempotency constraints, validate the minimal typed payload, and queue authorized business work. Transport receipt must never directly grant roles, edit protected student data, or approve/reject submissions. Technical logs must retain safe IDs/codes rather than raw payloads.

Outbound provider adapters must accept only approved configured HTTPS endpoints, enforce TLS/timeouts/retry/redirect rules, validate responses, and log safe results through the same operational domain. Authentication headers and secrets remain in environment-backed configuration. A real health action is allowed only for a configured registered provider that explicitly supports it and only for an authorized administrator. No current provider has a network health-check endpoint.

## File inventory

Created (45 files):

- `config/integrations.php`.
- `database/migrations/2026_10_07_000012_create_integration_foundation_tables.php`.
- `database/migrations/2026_10_07_000013_make_external_identity_uniqueness_portable.php`.
- `app/Contracts/Integrations/StudentInformationProvider.php`, `AlumniInformationProvider.php`, `CampusSsoProvider.php`, `MessagingProvider.php`.
- `app/DTOs/Integrations/StudentData.php`, `AlumniData.php`, `SsoIdentity.php`, `OutboundMessage.php`, `IntegrationState.php`, `IntegrationResult.php`.
- `app/Integrations/DisabledIntegrationProvider.php`.
- `app/Integrations/Fakes/FakeStudentInformationProvider.php`, `FakeAlumniInformationProvider.php`, `FakeCampusSsoProvider.php`, `FakeMessagingProvider.php`.
- `app/Providers/IntegrationServiceProvider.php`.
- `app/Models/ExternalIdentity.php`, `IntegrationLog.php`.
- `app/Policies/IntegrationLogPolicy.php`.
- `app/Actions/Integrations/RequestProfileSyncAction.php`, `LinkExternalIdentityAction.php`.
- `app/Services/Integrations/IntegrationAccess.php`, `IntegrationRegistry.php`, `IntegrationLogRecorder.php`, `IntegrationRunner.php`, `SubmissionEmailDispatcher.php`, `IntegrationQuery.php`.
- `app/Exceptions/IntegrationExecutionFailed.php`.
- `app/Jobs/Integrations/SyncExternalProfile.php`, `SendSubmissionEmail.php`.
- `app/Mail/SubmissionUpdateMail.php`.
- `app/Http/Controllers/Integrations/IntegrationController.php`.
- `app/Http/Requests/Integrations/IntegrationIndexRequest.php`, `RequestProfileSyncRequest.php`.
- `resources/views/integrations/index.blade.php`, `show.blade.php`, `log-summary.blade.php`.
- `resources/views/mail/submission-update.blade.php`.
- `routes/integrations.php`.
- `tests/Feature/Integrations/IntegrationFoundationTest.php`.
- `tests/Feature/Integrations/ExternalIdentitySchemaTest.php`.
- `docs/PHASE_9_INTEGRATIONS.md`.

Modified (8 files):

- `.env.example`: safe disabled settings and empty institutional secret/URL placeholders.
- `bootstrap/providers.php`: integration provider registration.
- `app/Models/User.php`: external identity relationship.
- `app/Services/Audit/AuditRecorder.php`: two administrative events and safe integration-key metadata.
- `app/Services/Submissions/SubmissionWorkflowNotifier.php`: opt-in applicant email scheduling alongside unchanged database notifications.
- `config/mail.php`: bounded SMTP timeout and TLS/verification requirements.
- `routes/web.php`: internal integration route inclusion.
- `resources/views/layouts/app/sidebar.blade.php`: authorized Integrasi entry.

## Tests and verification

`IntegrationFoundationTest.php` adds 42 cases covering disabled/no-HTTP defaults, missing/unknown configuration, fake environment isolation, typed optional/unknown student/alumni data, SSO non-escalation and local login, unique/case-sensitive/idempotent identity mapping, mapping permissions, messaging template/key behavior, status/log secret redaction, all roles/direct URLs/guests/mixed/revoked/inactive accounts, manual lookup idempotency/audit/read-only behavior, queued authorization rechecks, safe skipped/success/failure states, bounded retry/timeouts/leases/failure callbacks, readonly logs and filters/pagination/query bounds, default email/database notification behavior, after-commit and rollback scheduling, all four applicant events, confidential email content/attachments/queue payloads, recipient verification/revocation, queue and mail failure isolation, SMTP/TLS/asynchronous-queue readiness, rate limiting, and cross-operation idempotency conflicts.

`ExternalIdentitySchemaTest.php` adds seven regression cases for exact-byte/provider uniqueness, case/accent/Unicode/space distinctions, derived keys, database duplicate/non-null constraints, invalid provider/subject rejection, inconsistent-key denial, populated legacy migration preservation, resumable backfill, restrictive foreign keys, and safe refusal of invalid legacy data or rollback. Legacy-schema tests use a separate temporary SQLite memory connection and leave the primary test database intact.

Final verification on 7 October 2026 uses Herd PHP 8.4. The full suite and focused integration suite use the repository's unchanged `phpunit.xml` SQLite `:memory:` configuration, with no database environment override. An additional targeted schema run uses the existing separate MySQL `lpka_umtas_testing` database to verify the same identity semantics under its normal case-insensitive collation. Global PHP settings, `.env`, and application secrets are unchanged. No test, policy, or analysis rule is weakened, skipped, or disabled.

| Check | Result |
| --- | --- |
| Development migration | Original Phase 9 migration retained in batch 9; portable identity upgrade succeeded in batch 10. All migrations are marked Ran. Existing data checksums match in all 44 tables. No seeder is required. |
| `php vendor/bin/pint --test` | Passed. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | Passed, zero errors. |
| Focused integration suite, SQLite | Passed: 49 cases, 379 assertions; 28.299 seconds. |
| Additional schema suite, MySQL | Passed: 7 cases, 67 assertions; 14.721 seconds. Uses the separate testing database, never development data. |
| `php artisan test`, SQLite `:memory:` | Passed: 375 tests, zero failed/skipped, 2,245 assertions; 67.994 seconds. Includes all Phase 1–8 regressions and 49 Phase 9 cases. |
| `npm.cmd run build` | Passed: 22 modules, 10.31 seconds. The existing optional Fontaine notice is non-blocking; the Windows command shim runs the build script. |
| `git diff --check` | Passed after the final document update. |
| `git status` | Phase 9 changes remain uncommitted: 45 created files and 8 modified files; no deletions. This correction adds the portable upgrade and schema test file and updates the original migration, identity model/action, and this document. |

## Assumptions and limitations

- Live campus integrations require institution-provided specifications/credentials and explicitly implemented approved adapters; environment placeholders are not an implemented production integration.
- Profile checks are deliberately read-only until approved field ownership, synchronization conflicts, student verification, alumni verification, and prefill rules exist. Lookup DTOs do not confer authority.
- SSO has no production protocol or callback flow. Mapping supports controlled insert-only links to existing active users; automatic signup, email matching, reassignment, unlinking, and external role claims are not enabled.
- Email supplements only authenticated applicant events. Guests and internal reviewer/intermediate notifications retain existing behavior. Every email is generic, including confidential cases.
- Workflow email is opt-in and no live SMTP delivery or external provider health was tested. Existing local authentication mail behavior continues through Laravel's prior mail configuration.
- Operational logs are read-only through application routes but are not tamper-evident. Privileged database edits can bypass model guards. External subjects are identifiers, not stored authentication tokens.
- Row keys/leases prevent normal duplicate work; SMTP cannot guarantee exactly-once delivery. After-commit scheduling is not a durable transactional outbox: abrupt termination between commit/log creation/queue dispatch can lose a notice or leave a pending log. No replay, reconciliation, retention/purge, bulk sync, or worker-monitoring UI is added.
- Workers must be deployed separately. Timeout failure is terminal; transient provider failures use finite retries. Pending/exhausted records need operational review. No queue worker or background service was started here.
- Generic HTTP/webhook security requirements are documented, not a live generic API client or receiver. Provider-specific signature, replay, idempotency, and response schema code await official documentation.
- Feature tests render the interface; interactive browser/device visual QA has not been performed. No final redesign, external scraping, unofficial messaging, or AI functionality is included. Stop after Phase 9; the next action is review and collection of approved integration documentation/configuration.
