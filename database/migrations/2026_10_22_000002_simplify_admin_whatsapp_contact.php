<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submission_contact_settings', function (Blueprint $table): void {
            $table->text('default_message')->nullable();
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('submission_contact_settings', fn (Blueprint $table) => $table->dropColumn(['default_message', 'is_active']));
    }
};
