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
        Schema::create('automation_performance_metrics', function (Blueprint $table) {
            $table->id();
            $table->timestamp('recorded_at');
            $table->json('automation_metrics');
            $table->json('whatsapp_metrics');
            $table->json('database_metrics');
            $table->json('queue_metrics');
            $table->json('system_metrics');
            $table->timestamps();

            // Indexes for performance
            $table->index('recorded_at');
            $table->index(['recorded_at', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('automation_performance_metrics');
    }
};