<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questionnaires', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->enum('access_type', ['PUBLIC', 'AUTHENTICATED']);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->index(['is_active', 'starts_at', 'ends_at']);
        });
        Schema::create('questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('questionnaire_id')->constrained()->restrictOnDelete();
            $table->text('question_text');
            $table->enum('question_type', ['text', 'textarea', 'radio', 'checkbox', 'select', 'rating']);
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order');
            $table->unsignedTinyInteger('rating_min')->nullable();
            $table->unsignedTinyInteger('rating_max')->nullable();
            $table->timestamps();
            $table->unique(['questionnaire_id', 'sort_order']);
        });
        Schema::create('question_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->string('option_text');
            $table->unsignedInteger('sort_order');
            $table->timestamps();
            $table->unique(['question_id', 'sort_order']);
            $table->unique(['id', 'question_id']);
        });
        Schema::create('questionnaire_responses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('questionnaire_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('respondent_name')->nullable();
            $table->string('respondent_email')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->index(['questionnaire_id', 'submitted_at']);
        });
        Schema::create('answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('response_id')->constrained('questionnaire_responses')->restrictOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('option_id')->nullable();
            $table->text('answer_text')->nullable();
            $table->unsignedBigInteger('answer_key')->storedAs('COALESCE(option_id, 0)');
            $table->timestamps();
            $table->foreign(['option_id', 'question_id'])->references(['id', 'question_id'])->on('question_options')->restrictOnDelete();
            $table->unique(['response_id', 'question_id', 'answer_key'], 'answers_response_question_choice_unique');
        });
    }

    public function down(): void
    {
        foreach (['answers', 'questionnaire_responses', 'question_options', 'questions', 'questionnaires'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
