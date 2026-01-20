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
        Schema::create('fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');
            $table->string('name'); // e.g., "Monthly Fee", "Registration Fee", "Exam Fee"
            $table->text('description')->nullable();
            $table->decimal('amount', 10, 2);
            $table->enum('type', ['monthly', 'quarterly', 'yearly', 'one-time'])->default('monthly');
            $table->enum('applicable_to', ['batch', 'student'])->default('batch'); // Can be applied to batch or individual student
            $table->foreignId('batch_id')->nullable()->constrained()->onDelete('cascade'); // If applicable to specific batch
            $table->boolean('is_mandatory')->default(true);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->index(['branch_id', 'status']);
            $table->index(['batch_id']);
            $table->index(['type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fees');
    }
};
