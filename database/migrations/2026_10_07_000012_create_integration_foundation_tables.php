<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_identities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('provider', 40);
            $table->string('external_subject');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['provider', 'external_subject']);
        });
        Schema::create('integration_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('integration', 20);
            $table->string('operation', 40);
            $table->enum('direction', ['INBOUND', 'OUTBOUND']);
            $table->enum('status', ['PENDING', 'SUCCESS', 'FAILED', 'SKIPPED'])->default('PENDING');
            $table->string('idempotency_key', 64)->unique();
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('attempt_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('reserved_until')->nullable();
            $table->string('error_code', 40)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['integration', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
            $table->index(['integration', 'status', 'finished_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('external_identities');
    }
};
