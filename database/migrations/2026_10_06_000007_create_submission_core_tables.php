<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table): void {
            $table->id();
            // An applicant account cannot be deleted while it owns submissions.
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('service_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('division_id')->constrained()->restrictOnDelete();
            $table->foreignId('current_workflow_step_id')->nullable()->constrained('service_workflow_steps')->restrictOnDelete();
            $table->string('tracking_code', 48)->unique();
            $table->string('document_number')->nullable()->index();
            foreach (['name', 'nim', 'study_program', 'faculty', 'email', 'phone'] as $field) {
                $table->string('guest_'.$field)->nullable();
            }
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_confidential')->default(false);
            $table->enum('status', ['DRAFT', 'SUBMITTED', 'IN_REVIEW', 'REVISION_REQUIRED', 'REVISED', 'APPROVED', 'REJECTED', 'COMPLETED'])->default('DRAFT')->index();
            $table->timestamp('submitted_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('submission_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('service_requirement_id')->constrained()->restrictOnDelete();
            $table->string('document_category');
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('file_path');
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size');
            $table->unsignedInteger('version');
            $table->boolean('is_current')->default(true);
            $table->unsignedBigInteger('current_requirement_id')->nullable()->virtualAs('CASE WHEN is_current = 1 THEN service_requirement_id ELSE NULL END');
            $table->unique(['submission_id', 'current_requirement_id'], 'submission_current_file_unique');
            $table->unique(['submission_id', 'service_requirement_id', 'version'], 'submission_file_version_unique');
            $table->timestamps();
        });
        Schema::create('submission_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('from_status')->nullable();
            $table->string('to_status')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at');
            $table->index(['submission_id', 'created_at']);
        });
        Schema::create('submission_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('visibility', ['APPLICANT', 'INTERNAL']);
            $table->text('body');
            $table->timestamps();
            $table->index(['submission_id', 'visibility']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_comments');
        Schema::dropIfExists('submission_histories');
        Schema::dropIfExists('submission_files');
        Schema::dropIfExists('submissions');
    }
};
