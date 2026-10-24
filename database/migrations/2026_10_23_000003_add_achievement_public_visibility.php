<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('achievement_academic_years', function (Blueprint $table): void {
            // Existing public projections were enabled independently of student access.
            // Preserve that behavior; the unified form defaults new periods to private.
            $table->boolean('public_publication')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('achievement_academic_years', fn (Blueprint $table) => $table->dropColumn('public_publication'));
    }
};
