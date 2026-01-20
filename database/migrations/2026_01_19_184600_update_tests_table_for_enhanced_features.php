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
        Schema::table('tests', function (Blueprint $table) {
            // Add new columns for enhanced test management
            $table->text('instructions')->nullable()->after('description');
            $table->integer('passing_marks')->default(0)->after('total_marks');
            $table->integer('max_attempts')->default(1)->after('passing_marks');
            $table->boolean('show_results_immediately')->default(false)->after('max_attempts');
            $table->boolean('randomize_questions')->default(false)->after('show_results_immediately');
            $table->json('settings')->nullable()->after('randomize_questions');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tests', function (Blueprint $table) {
            $table->dropColumn([
                'instructions',
                'passing_marks',
                'max_attempts',
                'show_results_immediately',
                'randomize_questions',
                'settings'
            ]);
        });
    }
};