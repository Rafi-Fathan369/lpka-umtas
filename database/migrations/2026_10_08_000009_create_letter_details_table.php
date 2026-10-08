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
        if ($schema->hasTable('letter_details')) {
            return;
        }
        $schema->create('letter_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->unique()->constrained()->restrictOnDelete();
            $table->string('sender_origin', 30);
            $table->string('organization_name');
            $table->string('category', 30)->nullable()->index();
            $table->char('tracking_secret_hash', 64);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('assigned_division_id')->nullable()->constrained('divisions')->restrictOnDelete();
            $table->timestamps();
            $table->index(['assigned_division_id', 'verified_at']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->getConnection() ?? DB::getDefaultConnection())->dropIfExists('letter_details');
    }
};
