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
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->datetime('start_date');
            $table->datetime('end_date');
            $table->string('event_type')->default('general'); // general, class, meeting, exam, etc.
            $table->foreignId('batch_id')->nullable()->constrained()->onDelete('cascade');
            $table->boolean('is_all_day')->default(false);
            $table->string('color', 7)->default('#3B82F6'); // Hex color code
            $table->string('location')->nullable();
            $table->timestamps();

            // Indexes for performance
            $table->index(['user_id', 'start_date']);
            $table->index(['batch_id', 'start_date']);
            $table->index(['event_type']);
            $table->index(['start_date', 'end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
