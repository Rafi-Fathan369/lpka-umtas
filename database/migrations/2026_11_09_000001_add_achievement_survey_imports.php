<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('achievements', fn (Blueprint $table) => $table->boolean('survey_imported')->default(false));
        Schema::create('achievement_survey_imports', function (Blueprint $table): void {
            $table->id();
            $table->char('sha256', 64)->unique();
            $table->string('original_name');
            $table->string('private_path');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
        });
        Schema::create('achievement_survey_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_id')->constrained('achievement_survey_imports')->restrictOnDelete();
            $table->unsignedInteger('row_number');
            $table->foreignId('achievement_id')->constrained()->restrictOnDelete();
            $table->char('fingerprint', 64)->index();
            $table->json('original_cells');
            $table->timestamp('created_at');
            $table->unique(['import_id', 'row_number']);
        });
        Schema::create('achievement_student_identities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('nim', 60)->unique();
            $table->foreignId('confirmed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achievement_student_identities');
        Schema::dropIfExists('achievement_survey_rows');
        Schema::dropIfExists('achievement_survey_imports');
        Schema::table('achievements', fn (Blueprint $table) => $table->dropColumn('survey_imported'));
    }
};
