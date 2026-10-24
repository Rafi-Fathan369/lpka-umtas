<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('achievement_academic_years', function (Blueprint $table): void {
            // Permission to name students to authenticated peers is not public consent.
            $table->string('public_identity_mode', 10)->default('ALIAS');
        });
    }

    public function down(): void
    {
        Schema::table('achievement_academic_years', fn (Blueprint $table) => $table->dropColumn('public_identity_mode'));
    }
};
