<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leaderboards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->foreignId('batch_id')->constrained()->onDelete('cascade');
            $table->integer('points')->default(0);
            $table->integer('rank')->nullable();
            $table->integer('assignments_completed')->default(0);
            $table->integer('tests_completed')->default(0);
            $table->decimal('average_score', 5, 2)->default(0);
            $table->integer('attendance_percentage')->default(0);
            $table->timestamps();

            $table->unique(['student_id', 'batch_id']);
            $table->index(['batch_id', 'points']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leaderboards');
    }
};
