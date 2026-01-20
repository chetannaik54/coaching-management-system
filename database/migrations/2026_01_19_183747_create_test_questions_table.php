<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('test_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_id')->constrained()->onDelete('cascade');
            $table->foreignId('question_bank_id')->nullable()->constrained()->onDelete('set null');
            $table->text('question');
            $table->enum('type', ['mcq', 'short_answer', 'essay', 'true_false', 'fill_blank'])->default('mcq');
            $table->json('options')->nullable(); // For MCQ options
            $table->json('correct_answers'); // Correct answer(s)
            $table->text('explanation')->nullable();
            $table->integer('marks');
            $table->integer('order_index')->default(0);
            $table->boolean('is_required')->default(true);
            $table->json('settings')->nullable(); // Additional question settings
            $table->timestamps();

            $table->index(['test_id', 'order_index']);
            $table->index(['question_bank_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('test_questions');
    }
};
