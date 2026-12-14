<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class AuditRecorder
{
    public const MANAGEMENT_EVENTS = ['ACHIEVEMENT_NIM_CONFIRMED', 'AI_CONFIGURATION_CHANGED', 'SIGNING_ASSET_UPDATED', 'SUBMISSION_PDF_ENDORSED', 'ACHIEVEMENT_CHANGED', 'ACHIEVEMENT_EXPORTED', 'ACHIEVEMENT_MASTER_SAVED', 'ACHIEVEMENT_FILE_VIEWED', 'PDF_REVIEW_DRAFT_SAVED', 'PROPOSAL_ROUTED', 'PDF_REVIEW_SUBMITTED', 'ADMIN_FOLLOW_UP_UPDATED', 'SUBMISSION_CONTACT_SAVED', 'PROPOSAL_V5_CONFIGURED', 'ACTIVITY_COMPLETION_CONFIRMED', 'ACTIVITY_DATE_CORRECTION_REQUESTED', 'ACTIVITY_COMPLETION_VERIFIED', 'PROPOSAL_LPJ_LINKED', 'PROPOSAL_LPJ_CONFIGURED', 'USER_DELETED', 'USER_SOFT_DELETED', 'USER_RETAINED_DEACTIVATED', 'ROLE_PERMISSIONS_UPDATED'];

    public const EVENTS = [...self::MANAGEMENT_EVENTS, 'ACHIEVEMENT_DELETED', 'ACHIEVEMENT_RECOVERED', 'INTERNAL_TASK_FILE_DOWNLOADED', 'ROLE_PERMISSION_GRANTED', 'INTERNAL_TASK_ASSIGNED', 'INTERNAL_TASK_START', 'INTERNAL_TASK_UPLOAD', 'INTERNAL_TASK_SUBMIT', 'INTERNAL_TASK_REVISION', 'INTERNAL_TASK_APPROVE', 'INTERNAL_TASK_DELIVER', 'INTERNAL_TASK_COMPLETE', 'OUTGOING_DOCUMENT_INDEXED', 'BACKUP_STARTED', 'BACKUP_COMPLETED', 'BACKUP_FAILED', 'BACKUP_RESTORE_VERIFIED', 'BACKUP_RESTORE_FAILED', 'LETTER_RECEIVED', 'LETTER_CLASSIFIED', 'LETTER_VERIFIED', 'LETTER_DISPOSITIONED', 'LETTER_PROCESSING', 'LETTER_HANDLED', 'LETTER_COMPLETED', 'LETTER_AGENDA_LINKED', 'AGENDA_CREATED', 'AGENDA_UPDATED', 'AGENDA_STATE_CHANGED', 'AGENDA_VISIBILITY_CHANGED', 'AGENDA_DELETED', 'AGENDA_FILE_UPLOADED', 'AGENDA_FILE_REPLACED', 'AGENDA_ATTACHMENT_PUBLICATION_CHANGED', 'SUBMISSION_OUTPUT_UPLOADED', 'SUBMISSION_OUTPUT_REPLACED', 'SUBMISSION_OUTPUT_RELEASE_CHANGED', 'ADMINISTRATIVE_DOCUMENT_INDEXED', 'ADMINISTRATIVE_DOCUMENT_STATE_CHANGED', 'LOGIN', 'USER_CREATED', 'USER_PROFILE_ADMIN_UPDATED', 'USER_PASSWORD_RESET_REQUESTED', 'USER_ACCOUNT_UPDATED', 'USER_ROLE_CHANGED', 'SERVICE_CONFIGURATION_SAVED', 'SERVICE_CONFIGURATION_DELETED', 'PUBLIC_CONTENT_SAVED', 'PUBLIC_CONTENT_DELETED', 'QUESTIONNAIRE_SAVED', 'QUESTIONNAIRE_BUILDER_UPDATED', 'REPORT_TYPE_SAVED', 'REPORT_ARCHIVE_CREATED', 'REPORT_ARCHIVE_UPDATED', 'REPORT_FILE_UPLOADED', 'REPORT_FILE_REPLACED', 'REPORT_FILE_DOWNLOADED', 'SYSTEM_REPORT_EXPORTED', 'INTEGRATION_SYNC_REQUESTED', 'EXTERNAL_IDENTITY_LINKED', 'AI_KNOWLEDGE_ELIGIBILITY_CHANGED', 'AI_KNOWLEDGE_REINDEX_REQUESTED'];

    /** @param array<string, mixed> $metadata */
    public function record(string $event, ?User $actor = null, ?Model $subject = null, ?int $divisionId = null, array $metadata = []): AuditLog
    {
        if (! in_array($event, self::EVENTS, true)) {
            throw new InvalidArgumentException('Audit event is not registered.');
        }
        $log = new AuditLog;
        $log->actor()->associate($actor);
        $log->fill(['event' => $event, 'subject_type' => $subject === null ? null : class_basename($subject), 'subject_id' => $subject?->getKey(), 'division_id' => $divisionId, 'metadata' => $this->sanitize($metadata), 'created_at' => now()]);
        $log->save();

        return $log;
    }

    /** @param array<string, mixed> $metadata
     * @return array<string, int|bool|string>
     */
    public function sanitize(array $metadata): array
    {
        $safe = [];
        foreach (['version', 'file_size', 'from_division_id', 'to_division_id'] as $key) {
            if (isset($metadata[$key]) && is_int($metadata[$key]) && $metadata[$key] >= 0) {
                $safe[$key] = $metadata[$key];
            }
        }
        if (isset($metadata['is_active']) && is_bool($metadata['is_active'])) {
            $safe['is_active'] = $metadata['is_active'];
        }
        $choices = ['visibility' => ['PUBLIC', 'INTERNAL'], 'integration' => ['siakad', 'sso', 'tracer', 'email', 'whatsapp'], 'to_role' => ['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka'],
            'operation' => ['add-question', 'update-question', 'delete-question', 'add-option', 'update-option', 'delete-option', 'reorder-questions', 'reorder-options'],
            'section' => ['pages', 'organization', 'ormawas', 'faqs', 'settings', 'divisions', 'services-page', 'news', 'categories', 'links', 'downloads']];
        foreach ($choices as $key => $allowed) {
            if (isset($metadata[$key]) && in_array($metadata[$key], $allowed, true)) {
                $safe[$key] = $metadata[$key];
            }
        }

        return $safe;
    }
}
