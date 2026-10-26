<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submission_document_endorsements', function (Blueprint $table): void {
            $table->foreignId('source_endorsement_id')->nullable()->constrained('submission_document_endorsements')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('submission_document_endorsements', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('source_endorsement_id');
        });
    }
};
