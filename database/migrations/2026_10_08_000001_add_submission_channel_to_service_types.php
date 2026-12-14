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
        // A forward retry can finish after a partially committed MySQL DDL operation.
        if (! $schema->hasColumn('service_types', 'submission_method')) {
            $schema->table('service_types', function (Blueprint $table): void {
                $table->string('submission_method', 20)->default('INTERNAL');
            });
        }
        if (! $schema->hasColumn('service_types', 'external_url')) {
            $schema->table('service_types', function (Blueprint $table): void {
                $table->string('external_url', 2048)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::connection($this->getConnection() ?? DB::getDefaultConnection())->table('service_types', function (Blueprint $table): void {
            $table->dropColumn(['submission_method', 'external_url']);
        });
    }
};
