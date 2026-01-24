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
        Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');
            $table->foreignId('batch_id')->constrained()->onDelete('cascade');
            $table->string('structure_name');
            $table->decimal('base_fee', 10, 2);
            $table->json('additional_fees')->nullable(); // Store as JSON: {"registration": 500, "materials": 200}
            $table->json('discount_rules')->nullable(); // Store as JSON: {"early_bird": 10, "sibling": 15}
            $table->decimal('total_fee', 10, 2);
            $table->enum('payment_frequency', ['monthly', 'quarterly', 'semester', 'annual'])->default('monthly');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->enum('status', ['active', 'inactive', 'draft'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Composite unique constraint to prevent duplicate fee structures for same branch-batch
            $table->unique(['branch_id', 'batch_id', 'effective_from'], 'unique_branch_batch_fee');
            $table->index(['branch_id', 'status']);
            $table->index(['batch_id', 'status']);
            $table->index(['effective_from', 'effective_until']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fee_structures');
    }
};
