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
        if (! $schema->hasTable('ormawas')) {
            $schema->create('ormawas', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('abbreviation')->nullable();
                $table->string('slug')->unique();
                $table->string('category', 30);
                $table->string('logo')->nullable();
                $table->string('logo_alt')->nullable();
                $table->text('description')->nullable();
                $table->string('instagram_url', 2048)->nullable();
                $table->boolean('is_active')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->index(['category', 'is_active', 'sort_order']);
                $table->index(['is_active', 'sort_order']);
            });
        }
    }

    public function down(): void
    {
        Schema::connection($this->getConnection() ?? DB::getDefaultConnection())->dropIfExists('ormawas');
    }
};
