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
        Schema::create('daily_summaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->date('summary_date');
            $table->decimal('attendance_percentage', 5, 2)->default(0);
            $table->decimal('fees_collected_amount', 10, 2)->default(0);
            $table->integer('fees_collected_count')->default(0);
            $table->integer('fees_overdue_count')->default(0);
            $table->decimal('fees_overdue_amount', 10, 2)->default(0);
            $table->integer('students_at_risk_count')->default(0);
            $table->integer('pending_tasks_count')->default(0);
            $table->json('summary_data'); // Additional metrics and breakdowns
            $table->json('comparison_data')->nullable(); // vs yesterday, last week
            $table->boolean('sent_to_owner')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            
            $table->unique(['branch_id', 'summary_date']); // One summary per branch per day
            $table->index(['summary_date', 'sent_to_owner']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_summaries');
    }
};