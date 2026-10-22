<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table): void {
            $table->date('planned_end_date')->nullable();
            $table->string('activity_location')->nullable();
            $table->string('proposer_category', 30)->nullable();
            $table->string('proposer_name')->nullable();
            $table->foreignId('review_resume_step_id')->nullable()->constrained('service_workflow_steps')->restrictOnDelete();
        });
        Schema::create('submission_review_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained()->restrictOnDelete();
            $table->foreignId('submission_file_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('review_epoch');
            $table->char('file_sha256', 64);
            $table->json('payload');
            $table->unsignedInteger('revision')->default(1);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['submission_file_id', 'reviewer_id', 'review_epoch'], 'submission_review_draft_owner_cycle_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_review_drafts');
        Schema::table('submissions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('review_resume_step_id');
            $table->dropColumn(['planned_end_date', 'activity_location', 'proposer_category', 'proposer_name']);
        });
    }
};
