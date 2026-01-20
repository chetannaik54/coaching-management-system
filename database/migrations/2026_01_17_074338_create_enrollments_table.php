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
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->foreignId('batch_id')->constrained()->onDelete('cascade');
            $table->date('enrolled_at');
            $table->date('completed_at')->nullable();
            $table->enum('status', ['active', 'completed', 'dropped', 'transferred'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'batch_id']);
            $table->index(['batch_id', 'status']);
            $table->index(['enrolled_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
