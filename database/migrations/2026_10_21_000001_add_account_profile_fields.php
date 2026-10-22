<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('users')->select('nim')->whereNotNull('nim')->groupBy('nim')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Duplicate existing NIM values require administrator review before adding the unique constraint. No data was changed.');
        }
        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar_path')->nullable();
            $table->string('study_program', 150)->nullable();
            $table->string('faculty', 150)->nullable();
            $table->unsignedSmallInteger('entry_year')->nullable();
            $table->foreignId('ormawa_id')->nullable()->constrained('ormawas')->restrictOnDelete();
            $table->boolean('has_local_password')->default(true);
            $table->unique('nim', 'users_nim_unique');
        });
        Schema::table('service_types', function (Blueprint $table): void {
            $table->boolean('requires_complete_profile')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('service_types', fn (Blueprint $table) => $table->dropColumn('requires_complete_profile'));
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('ormawa_id');
            $table->dropUnique('users_nim_unique');
            $table->dropColumn(['avatar_path', 'study_program', 'faculty', 'entry_year', 'has_local_password']);
        });
    }
};
