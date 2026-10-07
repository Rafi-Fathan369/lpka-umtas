<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('source_type', 20);
            $table->unsignedBigInteger('source_id');
            $table->string('title');
            $table->string('visibility', 20)->default('PUBLIC');
            $table->boolean('is_active')->default(false);
            $table->char('checksum', 64)->nullable();
            $table->string('index_status', 20)->default('PENDING');
            $table->timestamp('indexed_at')->nullable();
            $table->timestamps();
            $table->unique(['source_type', 'source_id']);
            $table->index(['visibility', 'is_active', 'index_status']);
        });
        Schema::create('knowledge_chunks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('knowledge_source_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('chunk_index');
            $table->text('content');
            $table->timestamps();
            $table->unique(['knowledge_source_id', 'chunk_index']);
        });
        Schema::create('ai_usage_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('feature', 30);
            $table->string('provider', 20);
            $table->string('model', 80)->nullable();
            $table->string('status', 20);
            $table->unsignedInteger('input_units')->nullable();
            $table->unsignedInteger('output_units')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->unsignedTinyInteger('source_count')->default(0);
            $table->string('error_code', 30)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['feature', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_logs');
        Schema::dropIfExists('knowledge_chunks');
        Schema::dropIfExists('knowledge_sources');
    }
};
