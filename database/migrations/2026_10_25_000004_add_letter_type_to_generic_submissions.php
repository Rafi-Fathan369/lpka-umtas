<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_types', function (Blueprint $table): void {
            $table->boolean('collect_letter_type')->default(false);
        });
        Schema::table('submissions', function (Blueprint $table): void {
            $table->boolean('requires_letter_type')->default(false);
            $table->string('letter_type', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table): void {
            $table->dropColumn(['requires_letter_type', 'letter_type']);
        });
        Schema::table('service_types', function (Blueprint $table): void {
            $table->dropColumn('collect_letter_type');
        });
    }
};
