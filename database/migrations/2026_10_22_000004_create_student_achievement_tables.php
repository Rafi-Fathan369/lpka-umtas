<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_types', function (Blueprint $table): void {
            $table->boolean('achievement_register_enabled')->default(false);
        });
        Schema::create('achievement_options', function (Blueprint $table): void {
            $table->id();
            $table->string('group', 30);
            $table->string('code', 50);
            $table->string('name', 160);
            $table->string('classification', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['group', 'code']);
        });
        Schema::create('achievements', function (Blueprint $table): void {
            $table->id();
            $table->uuid('entry_token')->unique();
            $table->foreignId('owner_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('source', ['STUDENT', 'ADMIN']);
            $table->string('competition', 255);
            $table->string('field', 255);
            $table->string('organizer', 255);
            $table->foreignId('level_id')->constrained('achievement_options')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('achievement_options')->restrictOnDelete();
            $table->foreignId('rank_id')->constrained('achievement_options')->restrictOnDelete();
            $table->foreignId('participation_id')->constrained('achievement_options')->restrictOnDelete();
            $table->foreignId('format_id')->constrained('achievement_options')->restrictOnDelete();
            $table->unsignedInteger('university_count')->nullable();
            $table->unsignedSmallInteger('year')->index();
            $table->date('activity_date')->nullable();
            $table->date('certificate_date')->nullable();
            $table->string('competition_url', 2048)->nullable();
            $table->string('certificate_url', 2048)->nullable();
            $table->string('photo_url', 2048)->nullable();
            $table->string('invitation_url', 2048)->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['PENDING', 'VERIFIED'])->default('PENDING')->index();
            $table->unsignedInteger('revision')->default(1);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->boolean('is_reported')->default(false);
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reported_at')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
            $table->index(['owner_id', 'status']);
            $table->index(['level_id', 'category_id', 'year']);
        });
        Schema::create('achievement_participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('achievement_id')->constrained()->restrictOnDelete();
            $table->string('nim', 60);
            $table->string('name', 160);
            $table->string('study_program', 160)->index();
            $table->unique(['achievement_id', 'nim']);
            $table->index('nim');
        });
        Schema::create('achievement_advisers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('achievement_id')->constrained()->restrictOnDelete();
            $table->uuid('key');
            $table->string('identifier', 60)->nullable();
            $table->string('name', 160);
            $table->string('assignment_url', 2048)->nullable();
            $table->unique(['achievement_id', 'key']);
        });
        Schema::create('achievement_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('achievement_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('slot', 60);
            $table->unsignedInteger('version');
            $table->boolean('is_current');
            $table->string('current_slot', 60)->nullable()->storedAs('CASE WHEN is_current THEN slot ELSE NULL END');
            $table->string('original_name', 255);
            $table->string('file_path', 255)->unique();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->char('sha256', 64);
            $table->timestamps();
            $table->unique(['achievement_id', 'slot', 'version'], 'achievement_file_version_unique');
            $table->unique(['achievement_id', 'current_slot'], 'achievement_file_current_unique');
        });
        Schema::create('achievement_verifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('achievement_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('revision');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('created_at');
            $table->unique(['achievement_id', 'revision']);
        });
        Schema::create('achievement_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('achievement_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 30);
            $table->unsignedInteger('revision');
            $table->text('reason')->nullable();
            $table->json('snapshot');
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        foreach (['achievement_histories', 'achievement_verifications', 'achievement_files', 'achievement_advisers', 'achievement_participants', 'achievements', 'achievement_options'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('service_types', fn (Blueprint $table) => $table->dropColumn('achievement_register_enabled'));
    }
};
