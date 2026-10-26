<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Replace the existing trial copy without overwriting later CMS edits.
        DB::table('public_site_settings')
            ->where('key', 'institution')
            ->where('greeting_content', 'Uji Coba')
            ->update([
                'greeting_content' => trim(file_get_contents(database_path('seeders/content/sambutan-kepala-lpka.txt'))),
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Published editorial content must not be reverted to trial copy.
    }
};
