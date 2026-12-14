<?php

namespace App\Services\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserRetention
{
    public const HISTORICAL_REFERENCES = [
        'achievements' => ['owner_id', 'entered_by', 'verified_by', 'reported_by', 'updated_by', 'deleted_by'],
        'achievement_participants' => ['user_id'], 'achievement_scores' => ['user_id'],
        'achievement_point_policies' => ['created_by', 'activated_by'],
        'achievement_academic_years' => ['updated_by'], 'achievement_setting_histories' => ['actor_id'],
        'achievement_files' => ['uploaded_by'], 'achievement_verifications' => ['actor_id'],
        'achievement_histories' => ['actor_id'],
        'submission_review_drafts' => ['reviewer_id'],
        'submission_reviews' => ['reviewer_id'],
        'submission_document_endorsements' => ['signer_id'],
        'signing_assets' => ['user_id'],
        'submission_admin_follow_ups' => ['handled_by'],
        'submission_contact_settings' => ['updated_by'],
        'proposal_follow_ups' => ['confirmed_by', 'verified_by'],
        'submissions' => ['user_id'], 'submission_files' => ['uploaded_by'],
        'submission_histories' => ['user_id'], 'submission_comments' => ['user_id'],
        'submission_approvals' => ['approver_id'], 'submission_output_files' => ['uploaded_by'],
        'administrative_document_entries' => ['created_by'], 'posts' => ['author_id'],
        'downloads' => ['uploaded_by'], 'questionnaires' => ['created_by'],
        'questionnaire_responses' => ['user_id'], 'report_archives' => ['uploaded_by'],
        'report_archive_file_versions' => ['uploaded_by'], 'audit_logs' => ['actor_user_id'],
        'external_identities' => ['user_id', 'created_by'], 'integration_logs' => ['requested_by'],
        'ai_usage_logs' => ['user_id'], 'agendas' => ['created_by', 'updated_by'],
        'agenda_file_versions' => ['uploaded_by'], 'letter_dispositions' => ['issued_by', 'recipient_id', 'revoked_by'],
        'internal_tasks' => ['issued_by', 'assigned_to'], 'internal_task_file_versions' => ['uploaded_by'],
        'internal_task_histories' => ['actor_id'],
    ];

    // Retain even nullable historical references: deleting must not erase attribution.
    public function hasHistory(User $user): bool
    {
        foreach (self::HISTORICAL_REFERENCES as $table => $columns) {
            if (DB::table($table)->where(function ($query) use ($columns, $user): void {
                foreach ($columns as $column) {
                    $query->orWhere($column, $user->id);
                }
            })->exists()) {
                return true;
            }
        }

        return false;
    }
}
