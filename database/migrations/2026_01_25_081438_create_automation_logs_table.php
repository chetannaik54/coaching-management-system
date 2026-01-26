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
        Schema::create('automation_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rule_id');
            $table->json('trigger_data'); // Data that triggered the automation
            $table->json('executed_actions'); // Actions that were executed
            $table->enum('status', ['pending', 'completed', 'failed', 'retrying']);
            $table->text('error_message')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->integer('retry_count')->default(0);
            $table->timestamp('next_retry_at')->nullable();
            $table->timestamps();

            $table->foreign('rule_id')->references('id')->on('automation_rules')->onDelete('cascade');
            $table->index(['status', 'created_at']);
            $table->index(['rule_id', 'status']);
            $table->index('executed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('automation_logs');
    }
};