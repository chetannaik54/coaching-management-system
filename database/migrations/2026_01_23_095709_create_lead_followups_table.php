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
        Schema::create('lead_followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->onDelete('cascade');
            $table->foreignId('assigned_to')->constrained('users')->onDelete('cascade');
            $table->datetime('scheduled_date');
            $table->enum('followup_type', ['call', 'email', 'visit', 'whatsapp', 'sms'])->default('call');
            $table->text('notes')->nullable();
            $table->enum('outcome', ['completed', 'no_response', 'interested', 'not_interested', 'reschedule'])->nullable();
            $table->text('outcome_notes')->nullable();
            $table->enum('next_action', ['call_again', 'send_info', 'schedule_demo', 'convert', 'close'])->nullable();
            $table->datetime('next_followup_date')->nullable();
            $table->enum('status', ['scheduled', 'completed', 'missed', 'cancelled'])->default('scheduled');
            $table->datetime('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['lead_id', 'scheduled_date']);
            $table->index(['assigned_to', 'scheduled_date']);
            $table->index(['status', 'scheduled_date']);
            $table->index(['outcome']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lead_followups');
    }
};
