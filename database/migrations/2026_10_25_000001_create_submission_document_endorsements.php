<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submission_document_endorsements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained()->restrictOnDelete();
            $table->foreignId('submission_file_id')->constrained()->restrictOnDelete();
            $table->foreignId('submission_approval_id')->constrained()->restrictOnDelete();
            $table->foreignId('signer_id')->constrained('users')->restrictOnDelete();
            $table->uuid('request_key')->unique();
            $table->char('request_hash', 64);
            $table->char('source_sha256', 64);
            $table->char('file_sha256', 64);
            $table->string('file_path')->unique();
            $table->unsignedBigInteger('file_size');
            $table->string('signature_path');
            $table->string('stamp_path')->nullable();
            $table->json('placements');
            $table->timestamp('created_at');
            $table->unique(['submission_file_id', 'submission_approval_id'], 'submission_endorsement_source_decision_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_document_endorsements');
    }
};
