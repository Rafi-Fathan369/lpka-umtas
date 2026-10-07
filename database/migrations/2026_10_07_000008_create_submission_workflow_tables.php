<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table): void {
            $table->index(['current_workflow_step_id', 'status'], 'submissions_workflow_queue_index');
        });

        Schema::create('submission_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained()->restrictOnDelete();
            $table->foreignId('workflow_step_id')->constrained('service_workflow_steps')->restrictOnDelete();
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('decision', ['approved', 'revision_requested', 'rejected']);
            $table->text('notes')->nullable();
            $table->timestamp('decided_at');
            $table->timestamps();
            $table->index(['submission_id', 'workflow_step_id', 'created_at'], 'submission_approvals_timeline_index');
        });

        Schema::create('submission_revision_requirements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('approval_id')->constrained('submission_approvals')->restrictOnDelete();
            $table->foreignId('service_requirement_id')->constrained()->restrictOnDelete();
            $table->foreignId('submission_file_id')->nullable()->constrained('submission_files')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['approval_id', 'service_requirement_id'], 'submission_revision_requirement_unique');
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // Carry already-submitted Phase 3 records into their first configured workflow step.
        DB::table('submissions')->where('status', 'SUBMITTED')->whereNull('current_workflow_step_id')->orderBy('id')->chunkById(100, function ($submissions): void {
            foreach ($submissions as $submission) {
                $firstStep = DB::table('service_workflow_steps')->where('service_type_id', $submission->service_type_id)->orderBy('step_order')->value('id');
                if ($firstStep !== null) {
                    DB::table('submissions')->where('id', $submission->id)->update(['current_workflow_step_id' => $firstStep]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('submission_revision_requirements');
        Schema::dropIfExists('submission_approvals');
        Schema::table('submissions', function (Blueprint $table): void {
            $table->dropIndex('submissions_workflow_queue_index');
        });
    }
};
