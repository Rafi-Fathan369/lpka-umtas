# Phase 7 — Dynamic Questionnaires

Phase 7 adds a database-driven questionnaire builder, public and authenticated response forms, structured answers, and administrator-only results. It uses the existing four roles and the Phase 1 `manage-questionnaires` permission. It does not add archive or system-report features.

## Existing work at resumption

The interrupted session had already created the questionnaire migration, five models, the policy, form requests, actions, validation and results services, public and management controllers, routes, private-response middleware, Blade views, and the questionnaire feature suite. It had also connected the public Kuesioner page, dashboard navigation, user relationships, navigation composer, and response rate limiter. The migration was already applied to development MySQL in batch 7. No Phase 7 seeder or new permission was required.

The initial focused suite had 49 cases, with 28 passing. Public POST requests returned 404 because the store controller did not declare the route-bound `Questionnaire` argument; Laravel therefore left that parameter as a slug when resolving the form request. The results template also contained a short `@php(...)` directive that swallowed subsequent Blade directives during compilation. Both were corrected. The final validation-feedback test follows the redirect to inspect the rendered form and its field error.

## Data and editing rules

`questionnaires` stores creator, title, unique slug, description, `PUBLIC` or `AUTHENTICATED` access, optional start/end dates, and active state. `questions` stores ordered text, type, required flag, and optional rating range. `question_options` stores ordered choices. `questionnaire_responses` stores a nullable user reference, optional public respondent name/email, and server-generated submission time. `answers` stores text or an option reference; checkbox selections create one answer per option. Foreign keys and unique indexes protect ownership of options and duplicate selections.

Supported types are text, textarea, radio, checkbox, select, and rating. Super Admin creates a questionnaire as inactive, adds and orders questions and choices, then activates it. Activation requires at least one question and two options for each choice question. Questions and choices can be changed only while the questionnaire is inactive and has no responses. After the first response, definitions and access type remain fixed so historical answers keep their meaning; title, description, dates, and active state remain editable. Important administrator saves are logged with actor and subject IDs in the application log, following the existing audit approach.

The list includes only active questionnaires inside their configured date window. An authenticated questionnaire redirects guests to login. Public questionnaires permit optional respondent name and email; authenticated responses use the signed-in account and prohibit client-supplied public identity fields. Server-side validation checks required answers, configured options, duplicate checkbox values, rating range, length, foreign question keys, and client-controlled metadata. The submit action rechecks availability under a row lock and saves the response and answers in one transaction.

## Access and results

Management and results routes require authentication, email verification, the `super_admin` role, an active account, and `manage-questionnaires`. `QuestionnairePolicy` also enforces these checks for direct resource access. Public result routes are not registered. Results show total responses, option counts, rating distribution and average, and paginated individual answers with identity only to authorized managers. Public pages do not expose results, answer text, account IDs, or respondent email. Response and management pages use private, no-store, noindex, and no-referrer headers. Submission is limited to five attempts per minute and 60 per hour per user or IP, including invalid attempts.

## Files

Created before resumption: `database/migrations/2026_10_07_000010_create_questionnaire_tables.php`; `app/Models/{Questionnaire,Question,QuestionOption,QuestionnaireResponse,Answer}.php`; `app/Policies/QuestionnairePolicy.php`; `app/Actions/Questionnaires/*`; `app/Services/Questionnaires/*`; `app/Http/Controllers/Questionnaires/*`; `app/Http/Requests/Questionnaires/*`; `app/Http/Middleware/PrivateQuestionnaireResponse.php`; `routes/questionnaires.php`; `resources/views/questionnaires/manage/*`; `resources/views/public/{questionnaire-form,questionnaire-receipt}.blade.php`; and `tests/Feature/Questionnaires/QuestionnaireTest.php`.

Modified before resumption: `app/Http/Controllers/PublicWebsite/PublicWebsiteController.php`, `app/Models/User.php`, `app/Providers/AppServiceProvider.php`, `resources/views/layouts/app/sidebar.blade.php`, `resources/views/public/questionnaires.blade.php`, `routes/public-website.php`, `routes/web.php`, and `tests/Feature/PublicWebsite/PublicWebsiteTest.php`.

Completed after resumption: fixed route model binding in `PublicQuestionnaireController`, repaired Blade compilation in `questionnaires/manage/results.blade.php`, corrected the redirect-following validation-feedback assertion in the questionnaire feature test, and wrote this document. No previous-phase files were reverted.

## Assumptions and limits

- A public respondent may submit anonymously and may leave identity blank; an authenticated response records the account. The PRD does not require one response per account, so repeat responses are permitted subject to rate limits.
- Dates follow the configured application timezone. Blank start/end values mean an open boundary. Results are visible only to Super Admin; no public aggregate report is offered because a disclosure rule has not been approved.
- A questionnaire is deactivated instead of deleted. Submitted responses and answers have no edit/delete UI, and their models reject ordinary Eloquent update/delete operations. Direct privileged database edits remain an operational concern.
- The database audit subsystem belongs to Phase 8. Phase 7 records administrative configuration events in application logs and does not create Phase 8 tables or views.

## Verification

Verified on 7 October 2026 with Herd PHP 8.4 and the existing separate MySQL test database:

| Check | Result |
| --- | --- |
| Development migration status | Phase 7 migration already ran in batch 7; no pending migrations. |
| `php vendor/bin/pint --test` | Passed. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse` | Passed, zero errors. |
| `php artisan test` | 286 passed, zero failed, 1,531 assertions; includes 49 questionnaire cases. |
| `npm.cmd run build` | Passed. PowerShell blocked `npm.ps1`; the command shim ran the same build. The existing optional Fontaine notice remains. |
| `git diff --check` | Passed. |
