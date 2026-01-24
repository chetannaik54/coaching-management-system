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
        // Add indexes for frequently queried columns
        
        // Students table optimizations
        Schema::table('students', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'idx_students_status_created');
            $table->index(['branch_id', 'status', 'created_at'], 'idx_students_branch_status_created');
            $table->index(['phone'], 'idx_students_phone');
            $table->index(['guardian_phone'], 'idx_students_guardian_phone');
        });

        // Batches table optimizations
        Schema::table('batches', function (Blueprint $table) {
            $table->index(['teacher_id', 'status'], 'idx_batches_teacher_status');
            $table->index(['branch_id', 'status', 'start_date'], 'idx_batches_branch_status_start');
            $table->index(['status', 'start_date', 'end_date'], 'idx_batches_status_dates');
            $table->index(['start_time', 'end_time'], 'idx_batches_time_slot');
        });

        // Attendances table optimizations
        Schema::table('attendances', function (Blueprint $table) {
            $table->index(['student_id', 'date', 'status'], 'idx_attendances_student_date_status');
            $table->index(['batch_id', 'date', 'status'], 'idx_attendances_batch_date_status');
            $table->index(['date', 'status', 'batch_id'], 'idx_attendances_date_status_batch');
            $table->index(['created_at'], 'idx_attendances_created_at');
        });

        // Enrollments table optimizations
        Schema::table('enrollments', function (Blueprint $table) {
            $table->index(['status', 'enrolled_at'], 'idx_enrollments_status_enrolled');
            $table->index(['student_id', 'status', 'enrolled_at'], 'idx_enrollments_student_status_enrolled');
            $table->index(['batch_id', 'status', 'enrolled_at'], 'idx_enrollments_batch_status_enrolled');
        });

        // Fee records table optimizations
        Schema::table('fee_records', function (Blueprint $table) {
            $table->index(['student_id', 'payment_date'], 'idx_fee_records_student_payment_date');
            $table->index(['payment_date', 'amount_paid'], 'idx_fee_records_payment_date_amount');
            $table->index(['created_at'], 'idx_fee_records_created_at');
        });

        // Fees table optimizations
        Schema::table('fees', function (Blueprint $table) {
            $table->index(['student_id', 'status'], 'idx_fees_student_status');
            $table->index(['status', 'due_date'], 'idx_fees_status_due_date');
            $table->index(['due_date', 'amount'], 'idx_fees_due_date_amount');
        });

        // Users table optimizations
        Schema::table('users', function (Blueprint $table) {
            $table->index(['branch_id', 'created_at'], 'idx_users_branch_created');
            $table->index(['email_verified_at'], 'idx_users_email_verified');
        });

        // Leads table optimizations
        Schema::table('leads', function (Blueprint $table) {
            $table->index(['branch_id', 'status'], 'idx_leads_branch_status');
            $table->index(['status', 'created_at'], 'idx_leads_status_created');
            $table->index(['phone'], 'idx_leads_phone');
            $table->index(['source', 'status'], 'idx_leads_source_status');
        });

        // Messages table optimizations (if exists)
        if (Schema::hasTable('messages')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->index(['created_at', 'status'], 'idx_messages_created_status');
                $table->index(['branch_id', 'created_at'], 'idx_messages_branch_created');
            });
        }

        // Message recipients table optimizations (if exists)
        if (Schema::hasTable('message_recipients')) {
            Schema::table('message_recipients', function (Blueprint $table) {
                $table->index(['message_id', 'status'], 'idx_message_recipients_message_status');
                $table->index(['recipient_type', 'recipient_id'], 'idx_message_recipients_recipient');
                $table->index(['status', 'sent_at'], 'idx_message_recipients_status_sent');
            });
        }

        // Assignments table optimizations (if exists)
        if (Schema::hasTable('assignments')) {
            Schema::table('assignments', function (Blueprint $table) {
                $table->index(['batch_id', 'status'], 'idx_assignments_batch_status');
                $table->index(['due_date', 'status'], 'idx_assignments_due_date_status');
                $table->index(['created_at'], 'idx_assignments_created_at');
            });
        }

        // Assignment submissions table optimizations (if exists)
        if (Schema::hasTable('assignment_submissions')) {
            Schema::table('assignment_submissions', function (Blueprint $table) {
                $table->index(['assignment_id', 'student_id'], 'idx_assignment_submissions_assignment_student');
                $table->index(['student_id', 'submitted_at'], 'idx_assignment_submissions_student_submitted');
                $table->index(['graded_at'], 'idx_assignment_submissions_graded_at');
            });
        }

        // Tests table optimizations (if exists)
        if (Schema::hasTable('tests')) {
            Schema::table('tests', function (Blueprint $table) {
                $table->index(['batch_id', 'status'], 'idx_tests_batch_status');
                $table->index(['test_date', 'status'], 'idx_tests_date_status');
            });
        }

        // Test attempts table optimizations (if exists)
        if (Schema::hasTable('test_attempts')) {
            Schema::table('test_attempts', function (Blueprint $table) {
                $table->index(['test_id', 'student_id'], 'idx_test_attempts_test_student');
                $table->index(['student_id', 'started_at'], 'idx_test_attempts_student_started');
                $table->index(['completed_at'], 'idx_test_attempts_completed_at');
            });
        }

        // Study materials table optimizations (if exists)
        if (Schema::hasTable('study_materials')) {
            Schema::table('study_materials', function (Blueprint $table) {
                $table->index(['batch_id', 'created_at'], 'idx_study_materials_batch_created');
                $table->index(['type', 'created_at'], 'idx_study_materials_type_created');
            });
        }

        // Doubts table optimizations (if exists)
        if (Schema::hasTable('doubts')) {
            Schema::table('doubts', function (Blueprint $table) {
                $table->index(['batch_id', 'status'], 'idx_doubts_batch_status');
                $table->index(['student_id', 'status'], 'idx_doubts_student_status');
                $table->index(['status', 'created_at'], 'idx_doubts_status_created');
            });
        }

        // Calendar events table optimizations (if exists)
        if (Schema::hasTable('calendar_events')) {
            Schema::table('calendar_events', function (Blueprint $table) {
                $table->index(['batch_id', 'start_date'], 'idx_calendar_events_batch_start');
                $table->index(['start_date', 'end_date'], 'idx_calendar_events_date_range');
                $table->index(['event_type', 'start_date'], 'idx_calendar_events_type_start');
            });
        }

        // Notifications table optimizations (if exists)
        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->index(['notifiable_type', 'notifiable_id'], 'idx_notifications_notifiable');
                $table->index(['read_at'], 'idx_notifications_read_at');
                $table->index(['created_at'], 'idx_notifications_created_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the indexes in reverse order
        
        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->dropIndex('idx_notifications_notifiable');
                $table->dropIndex('idx_notifications_read_at');
                $table->dropIndex('idx_notifications_created_at');
            });
        }

        if (Schema::hasTable('calendar_events')) {
            Schema::table('calendar_events', function (Blueprint $table) {
                $table->dropIndex('idx_calendar_events_batch_start');
                $table->dropIndex('idx_calendar_events_date_range');
                $table->dropIndex('idx_calendar_events_type_start');
            });
        }

        if (Schema::hasTable('doubts')) {
            Schema::table('doubts', function (Blueprint $table) {
                $table->dropIndex('idx_doubts_batch_status');
                $table->dropIndex('idx_doubts_student_status');
                $table->dropIndex('idx_doubts_status_created');
            });
        }

        if (Schema::hasTable('study_materials')) {
            Schema::table('study_materials', function (Blueprint $table) {
                $table->dropIndex('idx_study_materials_batch_created');
                $table->dropIndex('idx_study_materials_type_created');
            });
        }

        if (Schema::hasTable('test_attempts')) {
            Schema::table('test_attempts', function (Blueprint $table) {
                $table->dropIndex('idx_test_attempts_test_student');
                $table->dropIndex('idx_test_attempts_student_started');
                $table->dropIndex('idx_test_attempts_completed_at');
            });
        }

        if (Schema::hasTable('tests')) {
            Schema::table('tests', function (Blueprint $table) {
                $table->dropIndex('idx_tests_batch_status');
                $table->dropIndex('idx_tests_date_status');
            });
        }

        if (Schema::hasTable('assignment_submissions')) {
            Schema::table('assignment_submissions', function (Blueprint $table) {
                $table->dropIndex('idx_assignment_submissions_assignment_student');
                $table->dropIndex('idx_assignment_submissions_student_submitted');
                $table->dropIndex('idx_assignment_submissions_graded_at');
            });
        }

        if (Schema::hasTable('assignments')) {
            Schema::table('assignments', function (Blueprint $table) {
                $table->dropIndex('idx_assignments_batch_status');
                $table->dropIndex('idx_assignments_due_date_status');
                $table->dropIndex('idx_assignments_created_at');
            });
        }

        if (Schema::hasTable('message_recipients')) {
            Schema::table('message_recipients', function (Blueprint $table) {
                $table->dropIndex('idx_message_recipients_message_status');
                $table->dropIndex('idx_message_recipients_recipient');
                $table->dropIndex('idx_message_recipients_status_sent');
            });
        }

        if (Schema::hasTable('messages')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->dropIndex('idx_messages_created_status');
                $table->dropIndex('idx_messages_branch_created');
            });
        }

        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex('idx_leads_branch_status');
            $table->dropIndex('idx_leads_status_created');
            $table->dropIndex('idx_leads_phone');
            $table->dropIndex('idx_leads_source_status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_branch_created');
            $table->dropIndex('idx_users_email_verified');
        });

        Schema::table('fees', function (Blueprint $table) {
            $table->dropIndex('idx_fees_student_status');
            $table->dropIndex('idx_fees_status_due_date');
            $table->dropIndex('idx_fees_due_date_amount');
        });

        Schema::table('fee_records', function (Blueprint $table) {
            $table->dropIndex('idx_fee_records_student_payment_date');
            $table->dropIndex('idx_fee_records_payment_date_amount');
            $table->dropIndex('idx_fee_records_created_at');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropIndex('idx_enrollments_status_enrolled');
            $table->dropIndex('idx_enrollments_student_status_enrolled');
            $table->dropIndex('idx_enrollments_batch_status_enrolled');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex('idx_attendances_student_date_status');
            $table->dropIndex('idx_attendances_batch_date_status');
            $table->dropIndex('idx_attendances_date_status_batch');
            $table->dropIndex('idx_attendances_created_at');
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->dropIndex('idx_batches_teacher_status');
            $table->dropIndex('idx_batches_branch_status_start');
            $table->dropIndex('idx_batches_status_dates');
            $table->dropIndex('idx_batches_time_slot');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('idx_students_status_created');
            $table->dropIndex('idx_students_branch_status_created');
            $table->dropIndex('idx_students_phone');
            $table->dropIndex('idx_students_guardian_phone');
        });
    }
};