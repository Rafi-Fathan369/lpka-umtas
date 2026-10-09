<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_types', function (Blueprint $table): void {
            $table->unsignedBigInteger('division_id')->nullable()->change();
            $table->boolean('is_public')->default(true);
            $table->timestamp('archived_at')->nullable();
            $table->index(['is_active', 'is_public', 'archived_at']);
        });
        Schema::table('submissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('division_id')->nullable()->change();
        });
        Schema::table('letter_details', function (Blueprint $table): void {
            $table->timestamp('handled_at')->nullable();
            $table->text('processing_note')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('service_types')->whereNull('division_id')->orWhereNotNull('archived_at')->orWhere('is_public', false)->exists()
            || DB::table('submissions')->whereNull('division_id')->exists()
            || DB::table('letter_details')->whereNotNull('handled_at')->orWhereNotNull('processing_note')->exists()) {
            throw new LogicException('Rollback memerlukan peninjauan data institusi, arsip, visibilitas dan penanganan surat.');
        }
        Schema::table('letter_details', fn (Blueprint $table) => $table->dropColumn(['handled_at', 'processing_note']));
        Schema::table('submissions', fn (Blueprint $table) => $table->unsignedBigInteger('division_id')->nullable(false)->change());
        Schema::table('service_types', function (Blueprint $table): void {
            $table->dropIndex(['is_active', 'is_public', 'archived_at']);
            $table->dropColumn(['is_public', 'archived_at']);
            $table->unsignedBigInteger('division_id')->nullable(false)->change();
        });
    }
};
