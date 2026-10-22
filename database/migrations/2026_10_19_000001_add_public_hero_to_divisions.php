<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('divisions', function (Blueprint $table): void {
            $table->string('hero_image')->nullable();
            $table->string('hero_alt')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('divisions', fn (Blueprint $table) => $table->dropColumn(['hero_image', 'hero_alt']));
    }
};
