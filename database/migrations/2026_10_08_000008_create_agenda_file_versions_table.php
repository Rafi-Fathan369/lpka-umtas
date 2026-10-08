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
        if ($schema->hasTable('agenda_file_versions')) {
            return;
        }
        $schema->create('agenda_file_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agenda_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('file_path')->unique();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->unsignedInteger('version');
            $table->boolean('is_current');
            $table->unsignedBigInteger('current_agenda_id')->nullable()->storedAs('CASE WHEN is_current = 1 THEN agenda_id ELSE NULL END')->unique();
            $table->timestamps();
            $table->unique(['agenda_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->getConnection() ?? DB::getDefaultConnection())->dropIfExists('agenda_file_versions');
    }
};
