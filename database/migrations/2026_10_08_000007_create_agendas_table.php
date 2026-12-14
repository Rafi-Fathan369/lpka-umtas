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
        if ($schema->hasTable('agendas')) {
            return;
        }
        $schema->create('agendas', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('category', 30);
            $table->text('description')->nullable();
            $table->dateTime('start_at');
            $table->dateTime('end_at')->nullable();
            $table->string('location')->nullable();
            $table->string('visibility', 20)->default('INTERNAL');
            $table->boolean('is_active')->default(false);
            $table->boolean('attachment_is_public')->default(false);
            $table->foreignId('division_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['visibility', 'is_active', 'start_at']);
            $table->index(['division_id', 'start_at']);
            $table->index(['category', 'start_at']);
            $table->index('end_at');
        });
    }

    public function down(): void
    {
        Schema::connection($this->getConnection() ?? DB::getDefaultConnection())->dropIfExists('agendas');
    }
};
