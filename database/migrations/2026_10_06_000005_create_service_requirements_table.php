<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_type_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('document_code');
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(true);
            $table->string('allowed_extensions');
            $table->decimal('max_size_mb', 8, 2);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['service_type_id', 'document_code']);
            $table->index(['service_type_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_requirements');
    }
};
