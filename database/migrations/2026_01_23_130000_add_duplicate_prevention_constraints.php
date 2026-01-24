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
        // Add unique constraints for students
        Schema::table('students', function (Blueprint $table) {
            // Composite unique constraint for phone within branch
            $table->unique(['branch_id', 'phone'], 'students_branch_phone_unique');
            
            // Add index for guardian phone for faster duplicate detection
            $table->index(['guardian_phone'], 'students_guardian_phone_index');
            
            // Add composite index for name + guardian phone fuzzy matching
            $table->index(['name', 'guardian_phone'], 'students_name_guardian_phone_index');
        });

        // Add unique constraints for batches
        Schema::table('batches', function (Blueprint $table) {
            // Composite unique constraint for batch name within branch
            $table->unique(['branch_id', 'name'], 'batches_branch_name_unique');
            
            // Add indexes for schedule conflict detection
            $table->index(['teacher_id', 'start_time', 'end_time'], 'batches_teacher_schedule_index');
            $table->index(['branch_id', 'room', 'start_time', 'end_time'], 'batches_room_schedule_index');
        });

        // Add unique constraints for leads
        Schema::table('leads', function (Blueprint $table) {
            // Composite unique constraint for phone within branch (only for active leads)
            // Note: This will be enforced at application level due to status filtering
            $table->index(['branch_id', 'phone', 'status'], 'leads_branch_phone_status_index');
            
            // Add index for email duplicate detection
            $table->index(['branch_id', 'email', 'status'], 'leads_branch_email_status_index');
        });

        // Add unique constraints for enrollments
        Schema::table('enrollments', function (Blueprint $table) {
            // Composite unique constraint for active enrollments
            $table->unique(['student_id', 'batch_id', 'status'], 'enrollments_student_batch_status_unique');
        });

        // Add unique constraints for branches
        Schema::table('branches', function (Blueprint $table) {
            // Unique constraint for branch name
            $table->unique(['name'], 'branches_name_unique');
            
            // Add index for phone and email
            $table->index(['phone'], 'branches_phone_index');
            $table->index(['email'], 'branches_email_index');
        });

        // Add additional indexes for performance
        Schema::table('users', function (Blueprint $table) {
            // Add index for phone if it exists
            if (Schema::hasColumn('users', 'phone')) {
                $table->index(['phone'], 'users_phone_index');
            }
            
            // Add composite index for branch and role filtering
            $table->index(['branch_id', 'status'], 'users_branch_status_index');
        });

        // Add indexes for attendance duplicate prevention
        Schema::table('attendances', function (Blueprint $table) {
            // Composite unique constraint for attendance records
            $table->unique(['student_id', 'batch_id', 'date'], 'attendances_student_batch_date_unique');
        });

        // Add indexes for fee records
        Schema::table('fee_records', function (Blueprint $table) {
            // Add index for duplicate payment detection
            $table->index(['student_id', 'fee_id', 'payment_date'], 'fee_records_student_fee_date_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove constraints and indexes for students
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique('students_branch_phone_unique');
            $table->dropIndex('students_guardian_phone_index');
            $table->dropIndex('students_name_guardian_phone_index');
        });

        // Remove constraints and indexes for batches
        Schema::table('batches', function (Blueprint $table) {
            $table->dropUnique('batches_branch_name_unique');
            $table->dropIndex('batches_teacher_schedule_index');
            $table->dropIndex('batches_room_schedule_index');
        });

        // Remove indexes for leads
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex('leads_branch_phone_status_index');
            $table->dropIndex('leads_branch_email_status_index');
        });

        // Remove constraints for enrollments
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropUnique('enrollments_student_batch_status_unique');
        });

        // Remove constraints for branches
        Schema::table('branches', function (Blueprint $table) {
            $table->dropUnique('branches_name_unique');
            $table->dropIndex('branches_phone_index');
            $table->dropIndex('branches_email_index');
        });

        // Remove indexes for users
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'phone')) {
                $table->dropIndex('users_phone_index');
            }
            $table->dropIndex('users_branch_status_index');
        });

        // Remove constraints for attendances
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_student_batch_date_unique');
        });

        // Remove indexes for fee records
        Schema::table('fee_records', function (Blueprint $table) {
            $table->dropIndex('fee_records_student_fee_date_index');
        });
    }
};