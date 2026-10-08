<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection() ?? DB::getDefaultConnection());
        foreach (['hero_title', 'greeting_name', 'greeting_position', 'greeting_photo', 'greeting_photo_alt', 'structure_image', 'structure_image_alt', 'greeting_content', 'greeting_is_active'] as $field) {
            if (! $schema->hasColumn('public_site_settings', $field)) {
                $schema->table('public_site_settings', function (Blueprint $table) use ($field): void {
                    match ($field) {
                        'greeting_content' => $table->text($field)->nullable(),
                        'greeting_is_active' => $table->boolean($field)->default(false),
                        default => $table->string($field)->nullable(),
                    };
                });
            }
        }
    }

    public function down(): void
    {
        Schema::connection($this->getConnection() ?? DB::getDefaultConnection())->table('public_site_settings', function (Blueprint $table): void {
            $table->dropColumn(['hero_title', 'greeting_name', 'greeting_position', 'greeting_photo', 'greeting_photo_alt', 'structure_image', 'structure_image_alt', 'greeting_content', 'greeting_is_active']);
        });
    }
};
