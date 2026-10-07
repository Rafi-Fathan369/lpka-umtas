# Phase 4 — Verification, Revision & Approval Workflow

## Scope

Phase 4 adds configurable workflow execution to the generic Phase 3 submission domain. The workflow remains driven by each service type's ordered `service_workflow_steps`; it does not add service-specific submission tables or role-specific statuses. The four Phase 1 roles remain unchanged.

## Workflow execution

When an applicant submits a complete draft, the application locks the submission and assigns its first configured workflow step. A service with no configured steps cannot accept a submitted request. Existing submitted records are assigned their first configured step by the Phase 4 migration when one exists. The active step and generic submission status determine the only actor who may act.

Super Admin records administrative verification only when the current configured step is `super_admin`. Subsequent configured steps are handled by their assigned role. A `kepala_bagian` reviewer must match the submission's `division_id`. `kepala_lpka` is involved only when the service has a configured step for that role. Approval at the final configured step records the decision and marks the submission `COMPLETED`.

Each decision is stored as an immutable `submission_approvals` record, with its workflow step, approver, decision, notes, and timestamp. History entries record verification, approval, revision request, rejection, and completion. A row lock around each decision prevents two concurrent requests from advancing the same submission step. Stale or unauthorized decisions fail without recording an approval.

## Revisions and terminal decisions

A reviewer must provide a reason and select at least one service requirement when requesting a revision. The decision creates an applicant-visible comment and links the selected requirements to that approval. The submission remains at the requesting step in `REVISION_REQUIRED` until every selected requirement has a replacement file. Uploads use the existing private Phase 3 storage and versioning behavior; earlier files are retained. Once all requested files arrive, the submission becomes `REVISED` and returns to the same review step.

Rejection requires a reason, records an applicant-visible explanation, clears the current workflow step, and sets `REJECTED`. Review decisions cannot be repeated after a step advances, and terminal decisions are not editable through application behavior.

## Notifications and queues

Laravel database notifications are created for the applicant and the next configured reviewer when the workflow advances, and for the applicant after revision requests, rejection, or completion. Guest submissions do not have a notification recipient. Authenticated users can view and mark only their own notifications as read.

The internal workflow queue includes only actionable submissions for the signed-in reviewer's role. Division heads see only their own division. Super Admin and Kepala LPKA queues exclude confidential submissions using both the submission's confidentiality snapshot and the service's current confidentiality flag. This preserves the Phase 3 rule that confidential content is available only to its applicant and responsible division head.

## Configuration and data integrity

Service workflow steps cannot be added, removed, reordered, or reassigned while the service has active submissions (`SUBMITTED`, `IN_REVIEW`, `REVISION_REQUIRED`, or `REVISED`). A step that has approvals or current submissions cannot be deleted. Service workflow configuration continues to validate unique ordering and the three supported reviewer role keys. Confidential services accept only `kepala_bagian` workflow steps.

Migration `2026_10_07_000008_create_submission_workflow_tables` adds `submission_approvals`, `submission_revision_requirements`, Laravel's `notifications` table, and a workflow queue index. It preserves existing service definitions and backfills the current step for submitted records where configuration exists. No new roles, permissions, or seed data are introduced; Phase 2's configured service workflows are used.

## Application surface

- Internal queue: `/dashboard/workflow`.
- Verification and decisions: `/dashboard/submissions/{submission}/verify` and `/dashboard/submissions/{submission}/decision`.
- Notifications: `/dashboard/notifications`.
- Applicant revision uploads and review history appear on the existing submission detail page.

All sensitive actions are enforced through submission policies, form requests, current-step checks, and transactional row locking. The queue is an operational review queue only; it does not add Phase 5 dashboards.

## Tests

`tests/Feature/Workflow/SubmissionWorkflowTest.php` covers configured step advancement, optional Kepala LPKA, division isolation, verification authorization, approval records and history, revision requirement scope and uploads, file version retention, rejection, notifications, confidential services, workflow configuration locking, stale decisions, and database constraints. Phase 1–3 feature tests remain part of the full test suite.

## Assumptions and limitations

- Completion occurs automatically after the final configured step approves; no separate completion action is required from an actor.
- Revision requests must name at least one existing service requirement. Free-form revisions without a document requirement are not supported in this phase.
- Applicants must upload all selected replacement documents before review resumes. The same requesting workflow step reviews the resubmission.
- Guest workflows can be reviewed internally, but guests receive no database notification; they continue to use Phase 3 tracking.
- Workflow configuration is frozen while any submission for its service is active. This avoids changing the meaning of an in-progress submission.
- Database row locks provide decision concurrency protection on the configured MySQL database. SQLite feature tests validate sequential stale requests but do not simulate simultaneous transactions.
