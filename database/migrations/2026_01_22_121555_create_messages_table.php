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
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');
            $table->foreignId('sender_id')->constrained('users')->onDelete('cascade');
            $table->string('subject');
            $table->text('content');
            $table->enum('type', ['announcement', 'fee_reminder', 'schedule_change', 'general']);
            $table->enum('target_type', ['all', 'batch', 'student', 'role']);
            $table->json('target_ids')->nullable(); // Store batch IDs, student IDs, or role names
            $table->enum('delivery_method', ['system', 'email', 'sms', 'whatsapp'])->default('system');
            $table->enum('status', ['draft', 'scheduled', 'sent', 'failed'])->default('draft');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->integer('total_recipients')->default(0);
            $table->integer('delivered_count')->default(0);
            $table->integer('failed_count')->default(0);
            $table->json('delivery_errors')->nullable();
            $table->timestamps();
            
            $table->index(['branch_id', 'status']);
            $table->index(['sender_id', 'created_at']);
            $table->index(['type', 'target_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
