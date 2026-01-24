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
        Schema::create('announcement_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->onDelete('cascade');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('submitted_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->datetime('review_date')->nullable();
            $table->text('review_notes')->nullable();
            $table->text('submission_notes')->nullable();
            $table->timestamps();

            // Indexes for performance
            $table->index(['announcement_id']);
            $table->index(['status']);
            $table->index(['submitted_by']);
            $table->index(['reviewed_by']);
            $table->index(['review_date']);
            
            // Unique constraint to prevent duplicate approval records for same announcement
            $table->unique(['announcement_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcement_approvals');
    }
};
