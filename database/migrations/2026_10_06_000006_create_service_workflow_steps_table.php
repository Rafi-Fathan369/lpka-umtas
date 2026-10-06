<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_type_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('step_order');
            $table->enum('role_key', ['super_admin', 'kepala_bagian', 'kepala_lpka']);
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(true);
            $table->timestamps();
            $table->unique(['service_type_id', 'step_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_workflow_steps');
    }
};
