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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_id')->constrained('fees')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->string('razorpay_order_id')->nullable();
            $table->string('razorpay_payment_id')->nullable();
            $table->string('razorpay_signature')->nullable();
            $table->decimal('amount', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->string('currency', 3)->default('INR');
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'refunded'])->default('pending');
            $table->enum('payment_method', ['razorpay', 'cash', 'bank_transfer', 'cheque'])->default('razorpay');
            $table->json('payment_details')->nullable(); // Store additional payment info
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('receipt_number')->unique()->nullable();
            $table->timestamps();
            
            // Indexes for better performance
            $table->index(['student_id', 'status']);
            $table->index(['fee_id', 'status']);
            $table->index(['razorpay_order_id']);
            $table->index(['razorpay_payment_id']);
            $table->index(['receipt_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
