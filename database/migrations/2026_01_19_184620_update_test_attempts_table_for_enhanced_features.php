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
        Schema::table('test_attempts', function (Blueprint $table) {
            // Add new columns for enhanced test attempt management
            $table->integer('auto_graded_marks')->nullable()->after('marks_obtained');
            $table->integer('manual_graded_marks')->nullable()->after('auto_graded_marks');
            $table->text('feedback')->nullable()->after('manual_graded_marks');
            $table->integer('attempt_number')->default(1)->after('feedback');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('test_attempts', function (Blueprint $table) {
            $table->dropColumn([
                'auto_graded_marks',
                'manual_graded_marks',
                'feedback',
                'attempt_number'
            ]);
        });
    }
};