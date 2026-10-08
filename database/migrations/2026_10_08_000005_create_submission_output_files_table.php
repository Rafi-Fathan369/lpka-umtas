<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection() ?? DB::getDefaultConnection());
        if (! $schema->hasTable('submission_output_files')) {
            $schema->create('submission_output_files', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('submission_id')->constrained()->restrictOnDelete();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('output_code', 40);
                $table->string('document_number');
                $table->date('document_date');
                $table->string('original_name');
                $table->string('stored_name');
                $table->string('file_path')->unique();
                $table->string('mime_type', 100);
                $table->unsignedBigInteger('file_size');
                $table->unsignedInteger('version');
                $table->boolean('is_current');
                $table->boolean('is_released')->default(false);
                $table->unsignedBigInteger('current_submission_id')->nullable()->storedAs('CASE WHEN is_current = 1 THEN submission_id ELSE NULL END')->unique();
                $table->timestamps();
                $table->unique(['submission_id', 'version']);
                $table->unique(['submission_id', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::connection($this->getConnection() ?? DB::getDefaultConnection())->dropIfExists('submission_output_files');
    }
};
