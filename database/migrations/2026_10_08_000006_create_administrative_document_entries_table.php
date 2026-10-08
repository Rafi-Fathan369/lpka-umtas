<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $name = $this->getConnection() ?? DB::getDefaultConnection();
        if (Schema::connection($name)->hasTable('administrative_document_entries')) {
            return;
        }
        $connection = DB::connection($name);
        $table = new Blueprint($connection, 'administrative_document_entries');
        $table->create();
        $table->id();
        $table->foreignId('submission_id')->constrained()->restrictOnDelete();
        $table->unsignedBigInteger('submission_file_id')->nullable()->unique();
        $table->unsignedBigInteger('submission_output_file_id')->nullable()->unique();
        $table->foreign(['submission_id', 'submission_file_id'], 'ade_input_owner_fk')->references(['submission_id', 'id'])->on('submission_files')->restrictOnDelete();
        $table->foreign(['submission_id', 'submission_output_file_id'], 'ade_output_owner_fk')->references(['submission_id', 'id'])->on('submission_output_files')->restrictOnDelete();
        $table->string('kind', 40);
        $table->date('document_date');
        $table->boolean('is_active')->default(true);
        $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamps();
        $table->index(['kind', 'document_date']);
        $table->index(['is_active', 'document_date']);
        // Blueprint has no CHECK helper. Attach the same SQL-standard XOR CHECK
        // to its CREATE statement on SQLite and MySQL, preserving all FK grammar.
        foreach ($table->toSql() as $sql) {
            if (str_starts_with(strtolower($sql), 'create table ')) {
                $end = strrpos($sql, ')');
                if ($end === false) {
                    throw new RuntimeException('Invalid generated CREATE statement.');
                }
                $sql = substr($sql, 0, $end).', CONSTRAINT ade_one_source CHECK ((submission_file_id IS NULL) <> (submission_output_file_id IS NULL))'.substr($sql, $end);
            }
            $connection->statement($sql);
        }
    }

    public function down(): void
    {
        Schema::connection($this->getConnection() ?? DB::getDefaultConnection())->dropIfExists('administrative_document_entries');
    }
};
