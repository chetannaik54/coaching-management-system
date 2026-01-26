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
        Schema::create('class_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('users')->onDelete('cascade');
            $table->date('class_date');
            $table->string('topic_covered');
            $table->json('subtopics_completed')->nullable();
            $table->text('homework_given')->nullable();
            $table->text('student_participation')->nullable();
            $table->integer('attendance_count')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('curriculum_progress', 5, 2)->nullable();
            $table->timestamps();

            // Indexes for performance
            $table->index(['batch_id', 'class_date']);
            $table->index(['teacher_id', 'class_date']);
            $table->unique(['batch_id', 'teacher_id', 'class_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('class_logs');
    }
};