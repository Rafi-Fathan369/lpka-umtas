<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_types', function (Blueprint $table): void {
            $table->boolean('proposal_v5_enabled')->default(false);
            $table->boolean('proposal_direct_allowed')->default(true);
            $table->boolean('proposal_division_allowed')->default(true);
        });
        Schema::table('submissions', function (Blueprint $table): void {
            $table->boolean('proposal_v5')->default(false);
            $table->boolean('proposal_direct_allowed')->default(false);
            $table->boolean('proposal_division_allowed')->default(false);
            $table->string('proposal_route', 20)->nullable();
            $table->unsignedInteger('review_epoch')->default(0);
        });
        Schema::create('submission_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained()->restrictOnDelete();
            $table->foreignId('submission_file_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('request_key')->unique();
            $table->char('request_hash', 64);
            $table->char('file_sha256', 64);
            $table->string('operation', 30);
            $table->string('visibility', 20);
            $table->text('applicant_message')->nullable();
            $table->text('admin_instruction')->nullable();
            $table->dateTime('meeting_at')->nullable();
            $table->string('meeting_place')->nullable();
            $table->string('hardcopy_document')->nullable();
            $table->unsignedSmallInteger('hardcopy_copies')->nullable();
            $table->timestamp('created_at');
            $table->index(['submission_id', 'submission_file_id', 'created_at'], 'submission_reviews_version_idx');
        });
        Schema::create('submission_pdf_annotations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_review_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('page');
            $table->string('tool', 15);
            $table->json('geometry');
            $table->text('comment')->nullable();
            $table->timestamp('created_at');
        });
        Schema::create('submission_admin_follow_ups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained()->restrictOnDelete();
            $table->foreignId('submission_review_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('submission_approval_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('kind', 30);
            $table->string('status', 35)->default('PENDING');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->unsignedInteger('revision')->default(0);
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
        Schema::create('submission_contact_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_contact_settings');
        Schema::dropIfExists('submission_admin_follow_ups');
        Schema::dropIfExists('submission_pdf_annotations');
        Schema::dropIfExists('submission_reviews');
        Schema::table('submissions', fn (Blueprint $table) => $table->dropColumn(['proposal_v5', 'proposal_direct_allowed', 'proposal_division_allowed', 'proposal_route', 'review_epoch']));
        Schema::table('service_types', fn (Blueprint $table) => $table->dropColumn(['proposal_v5_enabled', 'proposal_direct_allowed', 'proposal_division_allowed']));
    }
};
