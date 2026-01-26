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
        Schema::create('student_risk_scores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->decimal('attendance_risk', 3, 2)->default(0); // 0.00 to 1.00
            $table->decimal('performance_risk', 3, 2)->default(0); // 0.00 to 1.00
            $table->decimal('payment_risk', 3, 2)->default(0); // 0.00 to 1.00
            $table->decimal('overall_risk', 3, 2)->default(0); // 0.00 to 1.00
            $table->json('risk_factors'); // Detailed breakdown of risk factors
            $table->enum('risk_level', ['low', 'medium', 'high', 'critical']);
            $table->boolean('churn_probability_high')->default(false);
            $table->text('recommendations')->nullable();
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            
            $table->unique('student_id'); // One risk score per student (latest)
            $table->index(['overall_risk', 'calculated_at']);
            $table->index(['risk_level', 'churn_probability_high']);
            $table->index('calculated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_risk_scores');
    }
};