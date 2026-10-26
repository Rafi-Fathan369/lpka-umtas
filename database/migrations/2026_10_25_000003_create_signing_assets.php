<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signing_assets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('kind', 20);
            $table->string('original_name');
            $table->string('file_path')->unique();
            $table->string('mime_type', 30);
            $table->unsignedInteger('file_size');
            $table->char('sha256', 64);
            $table->unsignedInteger('version');
            $table->boolean('is_current')->default(true);
            $table->string('current_kind', 20)->nullable()->storedAs('CASE WHEN is_current = 1 THEN kind ELSE NULL END');
            $table->timestamp('created_at');
            $table->unique(['user_id', 'kind', 'version']);
            $table->unique(['user_id', 'current_kind']);
        });
        Schema::table('submission_document_endorsements', function (Blueprint $table): void {
            $table->foreignId('signature_asset_id')->nullable()->constrained('signing_assets')->restrictOnDelete();
            $table->foreignId('stamp_asset_id')->nullable()->constrained('signing_assets')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('submission_document_endorsements', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('signature_asset_id');
            $table->dropConstrainedForeignId('stamp_asset_id');
        });
        Schema::dropIfExists('signing_assets');
    }
};
