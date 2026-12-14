<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_site_settings', function (Blueprint $table): void {
            $table->string('services_hero_image')->nullable();
            $table->string('services_hero_alt')->nullable();
            $table->unsignedTinyInteger('services_hero_x')->default(50);
            $table->unsignedTinyInteger('services_hero_y')->default(50);
            $table->unsignedTinyInteger('services_hero_shade')->default(30);
        });
    }

    public function down(): void
    {
        Schema::table('public_site_settings', function (Blueprint $table): void {
            $table->dropColumn(['services_hero_image', 'services_hero_alt', 'services_hero_x', 'services_hero_y', 'services_hero_shade']);
        });
    }
};
