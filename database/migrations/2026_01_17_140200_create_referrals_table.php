<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('referred_student_id')->nullable()->constrained('students')->onDelete('set null');
            $table->string('referral_code')->unique();
            $table->string('referred_email');
            $table->decimal('referral_bonus', 10, 2)->default(0);
            $table->enum('status', ['pending', 'converted', 'expired'])->default('pending');
            $table->date('expiry_date');
            $table->timestamps();

            $table->index(['referrer_id', 'status']);
            $table->index(['referral_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};
