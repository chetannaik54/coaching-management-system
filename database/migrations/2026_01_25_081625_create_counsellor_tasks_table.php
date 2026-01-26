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
        Schema::create('counsellor_tasks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->enum('task_type', [
                'attendance_followup', 
                'performance_drop', 
                'fee_overdue', 
                'risk_intervention',
                'parent_meeting',
                'academic_support'
            ]);
            $table->enum('priority', ['low', 'medium', 'high', 'urgent']);
            $table->string('title');
            $table->text('description');
            $table->unsignedBigInteger('assigned_to')->nullable(); // User ID of counsellor
            $table->enum('status', ['pending', 'in_progress', 'completed', 'cancelled']);
            $table->date('due_date');
            $table->boolean('auto_created')->default(false);
            $table->json('context_data')->nullable(); // Additional context for the task
            $table->text('resolution_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('assigned_to')->references('id')->on('users')->onDelete('set null');
            
            $table->index(['status', 'priority', 'due_date']);
            $table->index(['student_id', 'task_type']);
            $table->index(['assigned_to', 'status']);
            $table->index('auto_created');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('counsellor_tasks');
    }
};