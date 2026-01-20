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
        Schema::create('question_banks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->onDelete('cascade');
            $table->string('subject');
            $table->string('topic');
            $table->text('question');
            $table->enum('type', ['multiple_choice', 'short_answer', 'essay', 'true_false']);
            $table->json('options')->nullable(); // For multiple choice options
            $table->string('correct_answer')->nullable();
            $table->integer('marks')->default(1);
            $table->enum('difficulty_level', ['easy', 'medium', 'hard']);
            $table->text('explanation')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            // Indexes for better performance
            $table->index(['teacher_id', 'subject']);
            $table->index(['difficulty_level', 'type']);
            $table->index(['is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('question_banks');
    }
};
