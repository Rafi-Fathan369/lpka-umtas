<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
        Schema::create('report_archives', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('division_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('year')->index();
            $table->string('period', 100)->nullable();
            $table->enum('reporting_period_type', ['MONTHLY', 'QUARTERLY', 'SEMESTER', 'ANNUAL', 'ACTIVITY', 'OTHER']);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->string('document_number')->nullable()->index();
            $table->date('document_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['division_id', 'year', 'report_type_id']);
            $table->index(['is_active', 'created_at']);
            $table->index(['period_start', 'period_end']);
        });
        Schema::create('report_archive_file_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_archive_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('file_path')->unique();
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size');
            $table->unsignedInteger('version');
            $table->boolean('is_current');
            $table->unsignedBigInteger('current_archive_id')->nullable()->storedAs('CASE WHEN is_current = 1 THEN report_archive_id ELSE NULL END')->unique();
            $table->timestamps();
            $table->unique(['report_archive_id', 'version']);
        });
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 80);
            $table->string('subject_type', 80)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->foreignId('division_id')->nullable()->constrained()->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at');
            $table->index(['event', 'created_at']);
            $table->index(['actor_user_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
            $table->index(['division_id', 'created_at']);
            $table->index('created_at');
        });
        Schema::table('submissions', fn (Blueprint $table) => $table->index(['division_id', 'submitted_at', 'status'], 'submissions_reporting_scope_index'));
        Schema::table('submission_approvals', fn (Blueprint $table) => $table->index(['decided_at', 'decision'], 'approvals_reporting_period_index'));
    }

    public function down(): void
    {
        Schema::table('submission_approvals', fn (Blueprint $table) => $table->dropIndex('approvals_reporting_period_index'));
        Schema::table('submissions', fn (Blueprint $table) => $table->dropIndex('submissions_reporting_scope_index'));
        foreach (['audit_logs', 'report_archive_file_versions', 'report_archives', 'report_types'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
