<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_types', function (Blueprint $table): void {
            $table->string('photo_path')->nullable();
            $table->string('photo_alt', 255)->nullable();
            $table->unsignedTinyInteger('photo_x')->default(50);
            $table->unsignedTinyInteger('photo_y')->default(50);
            $table->unsignedTinyInteger('photo_shade')->default(35);
        });
    }

    public function down(): void
    {
        Schema::table('service_types', fn (Blueprint $table) => $table->dropColumn(['photo_path', 'photo_alt', 'photo_x', 'photo_y', 'photo_shade']));
    }
};
