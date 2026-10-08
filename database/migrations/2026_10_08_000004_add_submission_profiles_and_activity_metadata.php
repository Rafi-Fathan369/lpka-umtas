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
        if (! $schema->hasColumn('service_types', 'form_profile')) {
            $schema->table('service_types', fn (Blueprint $table) => $table->string('form_profile', 30)->default('STANDARD'));
        }
        foreach (['form_profile', 'submission_method', 'activity_date', 'submitter_type', 'submitter_label', 'ormawa_id'] as $field) {
            if (! $schema->hasColumn('submissions', $field)) {
                $schema->table('submissions', function (Blueprint $table) use ($field): void {
                    match ($field) {
                        'form_profile' => $table->string($field, 30)->default('STANDARD'),
                        'submission_method' => $table->string($field, 20)->default('INTERNAL'),
                        'activity_date' => $table->date($field)->nullable()->index(),
                        'ormawa_id' => $table->foreignId($field)->nullable()->constrained()->restrictOnDelete(),
                        'submitter_type' => $table->string($field, 30)->nullable(),
                        default => $table->string($field)->nullable(),
                    };
                });
            }
        }
        if (! $schema->hasIndex('submission_files', 'submission_files_owner_id_unique')) {
            $schema->table('submission_files', fn (Blueprint $table) => $table->unique(['submission_id', 'id'], 'submission_files_owner_id_unique'));
        }
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection() ?? DB::getDefaultConnection());
        $schema->table('submission_files', fn (Blueprint $table) => $table->dropUnique('submission_files_owner_id_unique'));
        $schema->table('submissions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('ormawa_id');
            $table->dropColumn(['form_profile', 'submission_method', 'activity_date', 'submitter_type', 'submitter_label']);
        });
        $schema->table('service_types', fn (Blueprint $table) => $table->dropColumn('form_profile'));
    }
};
