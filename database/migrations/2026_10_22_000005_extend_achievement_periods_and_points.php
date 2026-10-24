<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievement_point_policies', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('version')->unique();
            $table->unsignedInteger('revision')->default(1);
            $table->string('name', 160);
            $table->string('status', 10)->default('DRAFT');
            $table->date('effective_on');
            $table->string('group_method', 10)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('activated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
        });
        Schema::create('achievement_point_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('policy_id')->constrained('achievement_point_policies')->restrictOnDelete();
            $table->string('level_code', 30);
            $table->string('rank_code', 30);
            $table->unsignedInteger('points');
            $table->unique(['policy_id', 'level_code', 'rank_code'], 'achievement_policy_cell_unique');
        });
        Schema::create('achievement_academic_years', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->unsignedInteger('revision')->default(1);
            $table->date('starts_on')->index();
            $table->date('ends_on')->index();
            $table->boolean('is_active')->default(false);
            $table->unsignedTinyInteger('active_key')->nullable()->storedAs('CASE WHEN is_active THEN 1 ELSE NULL END')->unique();
            $table->boolean('is_closed')->default(false);
            $table->boolean('student_publication')->default(false);
            $table->string('identity_mode', 10)->default('ALIAS');
            $table->foreignId('policy_id')->nullable()->constrained('achievement_point_policies')->restrictOnDelete();
            $table->unsignedInteger('score_generation')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::table('achievements', function (Blueprint $table): void {
            $table->foreignId('academic_year_id')->nullable()->constrained('achievement_academic_years')->restrictOnDelete();
            $table->string('award_subtype', 160)->nullable();
            $table->boolean('correction_required')->default(false)->index();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['academic_year_id', 'status']);
        });
        Schema::table('achievement_participants', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unique(['achievement_id', 'user_id'], 'achievement_member_account_unique');
        });
        Schema::create('achievement_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('achievement_id')->constrained('achievements')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('achievement_academic_years')->restrictOnDelete();
            $table->foreignId('policy_id')->constrained('achievement_point_policies')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('generation');
            $table->unsignedInteger('revision');
            $table->string('participant_nim', 60);
            $table->string('participant_name', 160);
            $table->string('study_program', 160);
            $table->unsignedInteger('base_points');
            $table->unsignedBigInteger('points_cents');
            $table->string('group_method', 10);
            $table->timestamp('created_at');
            $table->unique(['achievement_id', 'academic_year_id', 'policy_id', 'generation', 'revision', 'participant_nim'], 'achievement_score_snapshot_unique');
            $table->index(['academic_year_id', 'generation', 'user_id']);
        });
        Schema::create('achievement_setting_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject_type', 30);
            $table->unsignedBigInteger('subject_id');
            $table->string('event', 30);
            $table->text('reason');
            $table->json('snapshot');
            $table->timestamp('created_at')->index();
            $table->index(['subject_type', 'subject_id']);
        });
        // No policy activation, academic dates, ownership links or historical score backfill.
    }

    public function down(): void
    {
        Schema::dropIfExists('achievement_setting_histories');
        Schema::dropIfExists('achievement_scores');
        Schema::table('achievement_participants', function (Blueprint $table): void {
            $table->dropUnique('achievement_member_account_unique');
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('achievements', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('academic_year_id');
            $table->dropConstrainedForeignId('updated_by');
            $table->dropColumn(['award_subtype', 'correction_required']);
        });
        Schema::dropIfExists('achievement_academic_years');
        Schema::dropIfExists('achievement_point_rules');
        Schema::dropIfExists('achievement_point_policies');
    }
};
