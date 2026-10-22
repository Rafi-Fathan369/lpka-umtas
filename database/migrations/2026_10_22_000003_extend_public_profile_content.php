<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            foreach (['goals', 'role_content', 'activities', 'functions', 'programs'] as $field) {
                $table->text($field)->nullable();
            }
            $table->string('banner_image')->nullable();
            $table->string('banner_alt')->nullable();
            $table->unsignedTinyInteger('banner_x')->default(50);
            $table->unsignedTinyInteger('banner_y')->default(50);
        });
        Schema::table('organization_members', function (Blueprint $table): void {
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('photo_x')->default(50);
            $table->unsignedTinyInteger('photo_y')->default(35);
        });
    }

    public function down(): void
    {
        Schema::table('organization_members', fn (Blueprint $table) => $table->dropColumn(['description', 'photo_x', 'photo_y']));
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn(['goals', 'role_content', 'activities', 'functions', 'programs', 'banner_image', 'banner_alt', 'banner_x', 'banner_y']));
    }
};
