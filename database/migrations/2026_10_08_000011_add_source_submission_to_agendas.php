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
        if (! $schema->hasColumn('agendas', 'source_submission_id')) {
            $schema->table('agendas', function (Blueprint $table): void {
                $table->foreignId('source_submission_id')->nullable()->unique()->constrained('submissions')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection() ?? DB::getDefaultConnection());
        if ($schema->hasColumn('agendas', 'source_submission_id')) {
            $schema->table('agendas', fn (Blueprint $table) => $table->dropConstrainedForeignId('source_submission_id'));
        }
    }
};
