# Phase 10 — Assistive AI

Phase 10 adds bounded, source-grounded assistance over the completed Phase 1–9 application at commit `4332cb8`. Local authentication, roles, permissions, division ownership, submission confidentiality snapshots, workflow decisions, histories, questionnaires, reporting, and audit remain authoritative. AI cannot approve/reject, advance steps, change status, edit accounts or permissions, execute SQL, read arbitrary files, or modify audit/business records. Administrative knowledge eligibility and indexing are the only new management mutations.

AI is disabled by default. No key, model, paid call, new dependency, permission, role, or seeder is required. `.env` is unchanged. There is no final global visual redesign.

## Capabilities and readiness

| Capability | Without a real provider | With an institution-configured provider |
| --- | --- | --- |
| Public FAQ/information | Clearly labelled lexical excerpts and authorized source links; safe no-match message | Grounded Indonesian answer with validated source references |
| Service recommendation | Keyword candidates from eligible, currently available service definitions | Provider can select only supplied candidates; displayed names/divisions/requirements remain server-sourced facts |
| Knowledge management/indexing | Explicit public-source approval, deactivation, bounded queued text indexing, freshness checks | Same source/authorization checks; no external indexing service required |
| Semantic/vector retrieval | Embedding/retrieval contracts and typed test vectors; actual retrieval remains lexical | Production embedding adapter/vector store are not implemented; configuring an embedding model alone does not activate them |
| Document summary/checker | Safe disabled state; fake provider exercises authorized DOCX processing in tests | Bounded ordinary DOCX assistance, additionally requiring `AI_PRIVATE_CONTENT_ENABLED=true` |
| Reporting assistant | Safe disabled state; Phase 8 reports remain fully usable | Describes only precomputed, authorized, non-identifying aggregates |
| Questionnaire summary | Safe disabled state; Phase 7 results remain usable | Authorized Super Admin distributions; approved text sample needs explicit request, three responses, and private-content enablement |

No live provider connection or quality evaluation was performed. Test fake drivers cannot activate in local/production environments.

## Contracts, providers, and configuration

`AiProvider::generate(AiRequest): AiGeneration`, `EmbeddingProvider::embed(string): ?EmbeddingVector`, and `KnowledgeRetriever::search(string, bool): list<KnowledgeSnippet>` are registered through `AiServiceProvider`. Controllers use application services rather than vendor SDKs. Readonly DTOs describe requests, generations, results, knowledge documents/snippets, source references, and vectors.

`DisabledAiProvider` performs no HTTP requests. `FakeAiProvider` holds test inputs only in memory and provides deterministic results/failures. `FakeEmbeddingProvider` returns bounded deterministic test vectors; these are not semantic embeddings. The production resolver fails closed for missing configuration, unknown drivers, and fake drivers outside `testing`.

`OpenAiProvider` is an optional Laravel HTTP adapter for the official Responses endpoint. It sends JSON-encoded question/source data separately from fixed instructions, requests strict structured output, sets `store=false`, and offers no tools or conversation state. These request fields follow the [official Responses API migration guide](https://developers.openai.com/api/docs/guides/migrate-to-responses) and [Responses reference](https://developers.openai.com/api/reference/typescript/resources/responses). The model must be explicitly configured and support the requested structured-output format; model-name validation is not a provider availability check.

Transport uses the fixed `https://api.openai.com/v1/responses` URL, TLS peer verification, disabled redirects, a three-second connection timeout, and a fifteen-second total timeout. There is one provider call per operation and no automatic HTTP retry. Refusals, incomplete results, malformed output, unsupported tool items, HTTP errors, and transport exceptions become a controlled unavailable result. No raw provider exception or cause is returned/stored.

`config/ai.php` and `.env.example` provide:

```dotenv
AI_ENABLED=false
AI_PROVIDER=disabled
AI_API_KEY=
AI_MODEL=
AI_PRIVATE_CONTENT_ENABLED=false
AI_EMBEDDING_PROVIDER=disabled
AI_EMBEDDING_MODEL=
AI_DAILY_CALLS=200
AI_ACCOUNT_DAILY_CALLS=20
AI_PUBLIC_DAILY_CALLS=10
```

Keys remain environment-backed configuration, never database/UI/log fields. There is no browser credential editor. Safe status shows a registered provider and validated model label; unknown configuration strings are hidden. Enabling `openai` requires a key and model, institutional authorization for external processing, and review of the provider's data controls. `store=false` is an application-state setting, not a claim that all provider retention is eliminated; see [official data controls](https://developers.openai.com/api/docs/guides/your-data?popup=false).

## Schema and relationships

Migration: `database/migrations/2026_10_07_000014_create_ai_assistance_tables.php`. The schema uses Laravel portable types/constraints on SQLite and MySQL and leaves existing tables/data intact.

| Table | Data and safeguards |
| --- | --- |
| `knowledge_sources` | Allowlisted source type/historical source ID, public title, visibility, explicit eligibility (`is_active`, default false), checksum, indexing status/time, timestamps. Unique type/ID; visibility/eligibility/status index. |
| `knowledge_chunks` | Source FK, ordered chunk number, bounded public text, timestamps. Unique source/chunk; deleting a source would remove derived chunks. Application source deletion is refused; normal operation deactivates it. |
| `ai_usage_logs` | Nullable actor FK, registered feature/provider, validated model, technical status, optional provider token units, bounded duration/source count, allowlisted error code, creation time. Actor deletion leaves the log. Feature/user/status time indexes. No raw prompt, output, document, answer, IP, credential, or payload column. |

`KnowledgeSource::chunks()` and `KnowledgeChunk::source()` connect derived text. Source IDs are historical references resolved against an explicit catalog rather than unrestricted polymorphic access. Usage rows are append-only through ordinary Eloquent operations and have no update/delete route. These protections do not make privileged database changes tamper-evident.

## Knowledge eligibility, indexing, and retrieval

`KnowledgeCatalog` resolves only published public pages with existing supported slugs, active FAQs/divisions, available service definitions and their configured requirements, and published news posts. Citations use the corresponding existing public routes. It never reads submissions/files, comments, reviewer notes, questionnaire answers, accounts, archives, audits, or integration logs for indexing. Internal policy/file indexing is unavailable until a separate approved eligibility/access/extraction domain exists.

No existing content is automatically opted in. A verified active Super Admin with `manage-settings` selects a currently public catalog record. `SaveKnowledgeSourceAction` locks existing eligibility records, refuses substitutions/private source types/client content or URLs, stores eligibility, and records safe audit events transactionally. Deactivation immediately removes derived chunks and checksum; the historical source row remains.

Active approval/reindex requests dispatch `IndexKnowledgeSource` after commit. Jobs contain only source/actor IDs, run on queue `ai`, use two attempts, a thirty-second timeout, thirty-second backoff, and terminal timeout handling. The worker reloads the administrator/capabilities, eligibility, visibility, and live public origin; revoked or unavailable sources lose their chunks and receive a safe failure status. Index replacement is transactional and repeatable. Raw indexing exceptions are replaced without a chained cause; dispatch failures retain a safe FAILED status. Rollback cancels dispatch and audit writes.

```shell
php artisan queue:work --queue=ai,integrations,default --tries=2 --timeout=30
```

Use separately configured workers if the existing Phase 9 queue requires its three-attempt worker setting. Queue retry intervals must exceed worker timeout. This implementation starts no worker/background service.

Indexing bounds each public source to 20,000 characters and splits it into 1,500-character chunks. Retrieval is explicitly lexical: up to ten significant query words, up to one hundred candidate chunks, ranked by matching terms, returning at most five. Every origin is re-resolved and its checksum compared at retrieval time, so stale, unpublished, removed, inactive, or private sources are excluded immediately. Retrieval is repeated before displaying a generated public answer; changed or withdrawn sources cause the answer and citations to be withheld. Index-status counts describe stored indexing metadata; administrators reindex changed sources manually. There is no global automatic content-change indexer.

`EmbeddingProvider`/`KnowledgeRetriever` permit a future production backend. No vector database, embedding API call, similarity-quality claim, or semantic-search connected badge is introduced. Production vectors will need version/model/dimension tracking, database-specific indexing reviewed separately, and the same current eligibility checks before returning text.

## Answers, citations, and service recommendations

Public and authenticated FAQ help use the same public catalog. Lack of relevant eligible material returns information-unavailable without a generation call. Disabled mode shows literal source excerpts labelled keyword search. No hidden submission/report tool can be selected by public prompt content.

Provider output contains text, source indices, and optional bounded suggestions. The runner accepts only indices of the supplied snippets; references are rebuilt from server-owned titles/types/URLs. Missing/out-of-range references, generated HTTP links, excessive text/suggestions, and invalid output fail safely. Plain Blade escaping prevents generated HTML/script execution. No raw database IDs are included in public citations.

Recommendations retrieve only service sources whose current service and division are active. Provider-selected references must be service references; service names, division/requirement excerpts, and the displayed recommendation text are rebuilt from actual source facts. Invented provider service names/requirements are discarded. The reason is explicitly a match between the user's need and available service information, not a compliance/confidence verdict. Multiple candidates can be shown, and existing service pages lead to the existing application flow. No submission is created/submitted automatically.

## Document assistance

Document routes require authentication, verified email, the AI-use gate, and the existing `SubmissionFilePolicy::download`/`SubmissionPolicy::view`. Students retain ownership boundaries; division heads retain their division boundary; other reviewers retain the existing ordinary/confidential rules. Resource and actor authorization are rechecked before returning generated private results.

Summaries use only existing authorized file records on the private `submissions` disk. The checker additionally requires the applicant's current editable draft or authorized revision and a current file version, rechecked after generation. It uses the service's configured requirement names/descriptions and advisory wording. It never writes a decision, history, status, workflow step, revision flag, or approval. Technical FAILED/BLOCKED states describe AI execution, never document pass/fail decisions. The reviewer-verification notice accompanies results.

Confidentiality is evaluated through `Submission::confidential()`, covering both its snapshot and current service flag. All confidential documents are refused, including an otherwise authorized owner/division head. Other private document transmission requires the additional deployment flag and the authorized user's explicit operation.

`DocumentTextExtractor` supports text-bearing DOCX only, up to five MB with exact stored/actual size agreement and a constrained existing storage namespace. The original upload must have a DOCX extension; the randomized stored extension may be DOCX or ZIP because the existing validated upload flow can detect an Office container as ZIP. Both cases still require the permitted MIME and Word container markers. It validates entry counts/expanded sizes/compression ratios, rejects macros/active content/embedded objects/unsafe paths, and reads only bounded `word/document.xml`. XML rejects DTD/entities, uses `LIBXML_NONET`, and does not resolve external references or extract archive files. PDF/images/scans and malformed/missing/encrypted/oversized/unsupported inputs receive a safe unsupported state. No new parser or malware-scanner dependency is installed.

Known applicant/guest names, emails, NIM and phone-like identifiers are removed from extracted text; filenames, private paths, tracking codes, internal comments, and reviewer notes are not included. Redaction is best effort and cannot guarantee removal of every person/entity from prose. External private processing remains an institution-controlled opt-in. Short bounded operations run synchronously outside business workflows; long-document processing/storage is not implemented.

## Reporting and questionnaire assistance

The report request inherits Phase 8 filter validation. The service authorizes `viewSystemReports` again, validates direct service calls/date ranges/division/service/status, and reuses `ReportStatisticsQuery`. A natural-language question cannot select SQL or widen the validated filters. Scope and periods are explicit evidence. Total/status/month/decision aggregates retain Phase 8 non-identifying confidentiality rules; ordinary-service groups exclude confidential snapshots/current services. Division/service breakdowns are limited to twenty rows and labelled as such. Separately authorized questionnaire totals retain Phase 8 restrictions. Applicant identity, title, tracking code, files, comments, notes, underlying submission IDs/links, and confidential service names are never sent. Actor capability/division boundaries are rechecked before returning the result.

Questionnaire assistance requires `QuestionnairePolicy::viewResults`, the Super Admin role, and the restrictive mixed-role checks. `QuestionnaireResultsQuery` supplies authorized distributions. Payloads contain total responses and up to twenty question/option groups, with rating/choice counts rather than response identities. Default mode includes no text answers. Explicit text inclusion requires three responses and, for an external provider, private-content enablement. At most thirty answer samples of two hundred characters are selected and redacted against known respondent/account identity values. Samples remain ephemeral and never enter knowledge chunks, audit metadata, usage rows, or queue payloads. Results are descriptive, not personal-trait inference or disciplinary decisions. Authorization is checked again before returning them.

## Tool boundaries and prompt-injection defense

The feature service exposes only FAQ/recommendation, authorized document summary/check, authorized aggregate reports, and authorized questionnaire summary. There is no generic SQL/filesystem/command interface or approval/account/audit mutation tool. Request clients cannot supply tools, SQL, system instructions, source content/URLs, private file paths, or credentials. All sensitive gates/policies run server-side even when a button is hidden.

Indexed content, document text, answers, and user questions are treated as untrusted data. Fixed provider instructions state their data role; context is JSON-encoded separately. Provider function/tool-call output is rejected rather than executed. References and recommendation facts are constrained server-side; output is escaped and bounded. These controls enforce access/mutation boundaries, but cannot prove factual accuracy or completely eliminate model hallucination/prompt injection. Human review and source inspection remain necessary.

## Rate, context, and cost controls

Minute limits: anonymous assistant five; authenticated assistant ten; document operations three; reporting/questionnaire operations five; source management five. Limit responses use clear Indonesian feedback and private/no-store headers. Anonymous bucket keys are hashed IP values, not persisted usage metadata.

The runner reserves daily budgets under a shared cache lock before calling a provider: two hundred institution-wide calls, twenty per account, ten per anonymous scope by default. Failure consumes its reservation to prevent retry-driven spending. A shared persistent production cache/lock backend is required across web nodes; cache resets/rotating IPs affect per-scope accounting, while the institution budget provides an additional ceiling. These are call/token bounds, not a monetary billing ledger.

Default limits: 1,000 question characters; 12,000 source-context characters; 800 output tokens; 6,000 returned characters; five retrieved chunks; one generation call per operation. Hard ceilings and positive minimums prevent an invalid setting from creating unlimited work. Oversized material is refused. Actual optional token counts are technical provider telemetry; no pricing/model-cost assumption is fabricated.

## Usage logging and audit

`AiRunner` writes allowlisted features/states/providers/models and error codes, source counts, duration, and optional bounded token counts. No conversation history or result persistence exists. Raw provider errors, prompts, documents, response bodies, questionnaire answers, keys, authorization headers, and private recipient metadata are excluded. Validation errors for AI/source forms do not flash rejected input into the session. Technical log failures cannot affect existing business transactions. Normal inference does not flood administrative audit.

`AuditRecorder` registers only `AI_KNOWLEDGE_ELIGIBILITY_CHANGED` and `AI_KNOWLEDGE_REINDEX_REQUESTED`, with existing actor/subject references and boolean eligibility metadata. These writes are atomic with source management. Existing submission histories, decisions, Phase 8 audits, and Phase 9 integration logs retain their roles.

## Routes and interface

| Route | Purpose / boundary |
| --- | --- |
| `GET/POST /asisten` | Public knowledge assistant; POST rate-limited/CSRF-protected |
| `GET/POST /dashboard/assistant` | Authenticated public-knowledge help |
| `POST /dashboard/assistant/documents/{file}` | Policy-authorized summary or applicant checker |
| `POST /dashboard/assistant/reports` | Authorized validated Phase 8 aggregates |
| `POST /dashboard/assistant/questionnaires/{questionnaire}` | Authorized Super Admin summary |
| `GET /dashboard/ai` | Super Admin safe status, sources, indexing status, and thirty-row read-only usage list |
| `POST /dashboard/ai/sources` | Approve a public catalog source |
| `PUT /dashboard/ai/sources/{source}` | Deactivate or request reindex of the same approved source |

All AI routes use private/no-store/noindex/no-referrer headers; internal routes additionally require authentication/verification. Forms/results use restrained typography, tables, dividers, plain submit states, source references, and advisory notices. FAQ links to the public helper; authorized sidebar entries expose help/management; submission, report, and questionnaire views offer their constrained operations. JSON responses contain the same safe result/citations/notice. No decorative AI branding, typing animation, model-controlled navigation, public log viewer, or global redesign is added.

## File inventory

Created: 50 files.

- `config/ai.php`; `database/migrations/2026_10_07_000014_create_ai_assistance_tables.php`.
- `app/Contracts/Ai/{AiProvider,EmbeddingProvider,KnowledgeRetriever}.php`.
- `app/DTOs/Ai/{AiRequest,AiGeneration,AiResult,EmbeddingVector,KnowledgeDocument,KnowledgeSnippet,SourceReference}.php`.
- `app/Integrations/Ai/{DisabledAiProvider,FakeAiProvider,FakeEmbeddingProvider,OpenAiProvider}.php`.
- `app/Models/{KnowledgeSource,KnowledgeChunk,AiUsageLog}.php`; `app/Providers/AiServiceProvider.php`.
- `app/Actions/Ai/SaveKnowledgeSourceAction.php`; `app/Jobs/Ai/IndexKnowledgeSource.php`.
- `app/Services/Ai/{AiAssistance,AiBudget,AiDataMinimizer,AiLimits,AiRegistry,AiRunner,DocumentTextExtractor,KnowledgeCatalog,KnowledgeSearch}.php`.
- `app/Http/Requests/Ai/{AiPromptRequest,AiDocumentRequest,AiReportRequest,AiQuestionnaireRequest,KnowledgeSourceRequest,RejectsAiValidation}.php`.
- `app/Http/Controllers/Ai/{AiAssistantController,AiManagementController}.php`; `routes/ai.php`.
- `resources/views/ai/{public,assistant,prompt,result,management,documents,report-form,questionnaire-form}.blade.php`.
- `tests/Feature/Ai/AiAssistanceTest.php`; `docs/PHASE_10_AI.md`.

Modified: 11 files.

- `.env.example`: disabled AI placeholders and call budgets.
- `bootstrap/providers.php`, `routes/web.php`: provider/routes registration.
- `app/Services/Audit/AuditRecorder.php`: two safe knowledge-management events.
- `app/Models/Division.php`, `Submission.php`: accurate annotations for existing fields only.
- `resources/views/layouts/app/sidebar.blade.php`, `public/faq.blade.php`: authorized/helper navigation.
- `resources/views/submissions/show.blade.php`, `reporting/statistics.blade.php`, `questionnaires/manage/results.blade.php`: contextual assistance forms. One pre-existing Windows-1252 byte in the submission view was converted to its UTF-8 equivalent, preserving the character.

No existing file is deleted; no package, role, permission, or seeder is added.

## Tests and final verification

The Phase 10 suite adds 72 cases covering disabled/missing/fake isolation; typed vectors; eligible/public/current/stale/withdrawn sources and citations; no-match/recommendation facts; injection/tool rejection; own/reviewer/division/confidential documents; extraction/path/MIME/container/macro/entity/size rejection; documents stored through the existing validated upload action; checker version/status/advisory constraints; identity minimization; private-provider opt-in; report scopes/confidential aggregates/SQL rejection; questionnaire role/distribution/text thresholds/redaction; quotas/rates; safe logs/immutability; source authorization/audit/rollback/dispatch/worker revocation; provider structured requests/refusal/error/tool handling; safe rendered HTML/headers; and resource scope changes during generation. All provider tests use fakes, never paid calls. The full regression suite uses unchanged SQLite `:memory:` configuration.

Final verification on 7 October 2026 used Herd PHP 8.4. SQLite and MySQL test runs were executed sequentially because Laravel's fake disks share a local testing directory. No test, policy, confidentiality rule, or analysis configuration was disabled or weakened. Development data and `.env` secrets were preserved.

| Check | Final result |
| --- | --- |
| Development migration | Succeeded: `000014` ran in batch 11. All migrations are marked Ran; no previous table or data was replaced. |
| `php vendor/bin/pint --test` | Passed. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | Passed, zero errors. |
| `php artisan test`, SQLite `:memory:` | Passed: 447 tests, 447 passed, zero failed; 2,532 assertions; 91.876 seconds. Includes all 375 Phase 1–9 cases and 72 Phase 10 cases. |
| Additional Phase 10 suite, MySQL | Passed: 72 tests, 72 passed, zero failed; 287 assertions; 40.583 seconds, using the separate `lpka_umtas_testing` database. |
| `npm.cmd run build` | Passed: 22 modules transformed; 7.16 seconds. The existing optional Fontaine notice is non-blocking. `npm.cmd` runs the same build script while avoiding PowerShell's `npm.ps1` execution restriction. |
| `git diff --check` | Passed after the final documentation update. |
| `git status` | 50 new files, 11 modified files, zero deletions; changes remain uncommitted. |

## Assumptions and remaining limitations

- Live generation requires institution-approved external processing, environment key/model selection, quota/cache configuration, and provider access. The adapter is tested with HTTP fakes, not a live connection. Credentials alone do not verify model support or answer quality.
- Semantic production retrieval, a production embedding adapter/vector store, internal policy indexing, private archive search, PDF/OCR extraction, long-document processing, and durable generated-result storage are not implemented. Lexical retrieval is explicitly labelled and bounded; it is not semantic search.
- Sources are approved/reindexed manually; source text and retrieval candidates are bounded, so excerpts may omit details. Stale/ineligible origins fail closed. Large source collections need production retrieval/index tuning.
- All confidential documents are refused. Private ordinary content and opted-in questionnaire text require additional external-processing enablement. Free-text redaction is best effort, not a guarantee of anonymization or a malware scan.
- Reports retain Phase 8 current-status/date semantics and decision-volume rules. Division/service narrative groups stop at twenty rows. Questionnaire question/option groups and text samples are bounded, descriptive samples rather than a full qualitative analysis.
- Provider instructions/citations/structural checks do not prove correctness. AI results remain advisory and require human source review. No official institutional policy or decision is delegated to AI.
- Index dispatch is after-commit, not a durable outbox. Abrupt termination can leave a pending record; no automatic reconciliation, retention/purge, replay, bulk scheduler, worker monitor, or provider billing ledger is added. Configure workers/shared cache operationally.
- Application guards do not prevent privileged database edits. Existing deployment/server logging and provider retention policies require institutional review independently of the application's minimal logs.
- Rendered HTML/JSON is tested; interactive browser/device visual QA has not been performed. Stop after Phase 10. The next step is review and institution-approved configuration/knowledge eligibility, not another automatic phase or global redesign.
