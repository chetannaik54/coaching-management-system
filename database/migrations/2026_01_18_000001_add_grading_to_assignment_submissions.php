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
        // This migration is no longer needed as all columns already exist
        // The assignment_submissions table already has:
        // - marks_obtained (integer)
        // - feedback (text)
        // - graded_at (datetime)
        // - graded_by (foreign key to users)
        
        // Nothing to do here
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Nothing to revert
    }
};
