<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_tasks', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('instructions');
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_to')->constrained('users')->restrictOnDelete();
            $table->string('destination_office');
            $table->date('deadline')->nullable();
            $table->string('status', 40)->default('ASSIGNED');
            $table->unsignedBigInteger('review_file_id')->nullable();
            $table->unsignedBigInteger('approved_file_id')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('handover_note')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['assigned_to', 'status', 'created_at']);
            $table->index(['issued_by', 'status', 'created_at']);
        });
        Schema::create('internal_task_file_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internal_task_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 20);
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('file_path')->unique();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->string('sha256', 64);
            $table->unsignedInteger('version');
            $table->boolean('is_current');
            $table->string('current_kind', 20)->nullable()->storedAs('CASE WHEN is_current = 1 THEN kind ELSE NULL END');
            $table->timestamps();
            $table->unique(['internal_task_id', 'kind', 'version'], 'itfv_version_unique');
            $table->unique(['internal_task_id', 'current_kind'], 'itfv_current_unique');
            $table->unique(['internal_task_id', 'id'], 'itfv_owner_unique');
        });
        Schema::table('internal_tasks', function (Blueprint $table): void {
            $table->foreign(['id', 'review_file_id'], 'it_review_owner_fk')->references(['internal_task_id', 'id'])->on('internal_task_file_versions')->restrictOnDelete();
            $table->foreign(['id', 'approved_file_id'], 'it_approved_owner_fk')->references(['internal_task_id', 'id'])->on('internal_task_file_versions')->restrictOnDelete();
        });
        Schema::create('internal_task_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internal_task_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('operation', 40);
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('file_id')->nullable();
            $table->timestamp('created_at');
            $table->foreign(['internal_task_id', 'file_id'], 'ith_file_owner_fk')->references(['internal_task_id', 'id'])->on('internal_task_file_versions')->restrictOnDelete();
            $table->index(['internal_task_id', 'created_at']);
        });
        Schema::create('outgoing_document_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internal_task_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('approved_file_id')->unique();
            $table->timestamp('created_at');
            $table->foreign(['internal_task_id', 'approved_file_id'], 'ode_file_owner_fk')->references(['internal_task_id', 'id'])->on('internal_task_file_versions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outgoing_document_entries');
        Schema::dropIfExists('internal_task_histories');
        Schema::table('internal_tasks', function (Blueprint $table): void {
            $table->dropForeign('it_review_owner_fk');
            $table->dropForeign('it_approved_owner_fk');
        });
        Schema::dropIfExists('internal_task_file_versions');
        Schema::dropIfExists('internal_tasks');
    }
};
