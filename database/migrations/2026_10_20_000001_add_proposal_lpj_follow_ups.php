<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_types', function (Blueprint $table): void {
            $table->boolean('proposal_lpj_enabled')->default(false);
            $table->foreignId('lpj_service_type_id')->nullable()->constrained('service_types')->restrictOnDelete();
            $table->unsignedSmallInteger('lpj_deadline_days')->default(7);
        });
        // No historical backfill: only newly created opted-in submissions get a row.
        Schema::create('proposal_follow_ups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proposal_id')->unique()->constrained('submissions')->restrictOnDelete();
            $table->foreignId('lpj_service_type_id')->constrained('service_types')->restrictOnDelete();
            $table->unsignedSmallInteger('deadline_days');
            $table->string('confirmation_status', 20)->default('WAITING');
            $table->date('actual_end_date')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('due_at')->nullable()->index();
            $table->text('correction_reason')->nullable();
            $table->foreignId('lpj_submission_id')->nullable()->unique()->constrained('submissions')->restrictOnDelete();
            $table->timestamps();
            $table->index(['confirmation_status', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposal_follow_ups');
        Schema::table('service_types', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('lpj_service_type_id');
            $table->dropColumn(['proposal_lpj_enabled', 'lpj_deadline_days']);
        });
    }
};
