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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->enum('source', ['call', 'walk-in', 'advertisement', 'referral', 'website', 'social-media'])->default('call');
            $table->string('interested_program')->nullable();
            $table->enum('status', ['new', 'contacted', 'interested', 'converted', 'lost'])->default('new');
            $table->text('follow_up_notes')->nullable();
            $table->datetime('last_contacted_at')->nullable();
            $table->datetime('next_follow_up_at')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('converted_to_student_id')->nullable()->constrained('students')->onDelete('set null');
            $table->datetime('converted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'status']);
            $table->index(['phone']);
            $table->index(['source']);
            $table->index(['assigned_to']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
