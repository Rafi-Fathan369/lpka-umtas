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
        if ($schema->hasTable('letter_dispositions')) {
            return;
        }
        $schema->create('letter_dispositions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('letter_detail_id')->constrained()->restrictOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recipient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_role', 30);
            $table->foreignId('division_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('note')->nullable();
            $table->text('processing_note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('handled_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('current_letter_id')->nullable()->storedAs('CASE WHEN is_active = 1 THEN letter_detail_id ELSE NULL END')->unique();
            $table->timestamps();
            $table->index(['recipient_id', 'is_active', 'created_at']);
            $table->index(['division_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->getConnection() ?? DB::getDefaultConnection())->dropIfExists('letter_dispositions');
    }
};
