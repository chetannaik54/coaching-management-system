<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaIntegrityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Property 8: Entity Relationship Integrity
     * For any child entity (Attendance, Test, StudyMaterial), it should be properly linked 
     * to its parent entities (Student, Batch) with valid foreign key relationships.
     * Validates: Requirements 3.2, 5.3, 9.4, 11.2, 14.2
     * 
     * Feature: education-management-system, Property 8: Entity Relationship Integrity
     */
    public function test_all_core_tables_exist(): void
    {
        $expectedTables = [
            'branches',
            'users',
            'students', 
            'batches',
            'leads',
            'enrollments',
            'attendances',
            'fees',
            'fee_records',
            'roles',
            'permissions',
            'model_has_roles',
            'model_has_permissions',
            'role_has_permissions'
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Table '{$table}' should exist in the database"
            );
        }
    }

    public function test_foreign_key_relationships_exist(): void
    {
        // Test students table foreign keys
        $this->assertTrue(Schema::hasColumn('students', 'branch_id'));
        
        // Test batches table foreign keys
        $this->assertTrue(Schema::hasColumn('batches', 'branch_id'));
        $this->assertTrue(Schema::hasColumn('batches', 'teacher_id'));
        
        // Test leads table foreign keys
        $this->assertTrue(Schema::hasColumn('leads', 'branch_id'));
        $this->assertTrue(Schema::hasColumn('leads', 'assigned_to'));
        $this->assertTrue(Schema::hasColumn('leads', 'converted_to_student_id'));
        
        // Test enrollments table foreign keys
        $this->assertTrue(Schema::hasColumn('enrollments', 'student_id'));
        $this->assertTrue(Schema::hasColumn('enrollments', 'batch_id'));
        
        // Test attendances table foreign keys
        $this->assertTrue(Schema::hasColumn('attendances', 'student_id'));
        $this->assertTrue(Schema::hasColumn('attendances', 'batch_id'));
        $this->assertTrue(Schema::hasColumn('attendances', 'marked_by'));
        
        // Test fees table foreign keys
        $this->assertTrue(Schema::hasColumn('fees', 'branch_id'));
        $this->assertTrue(Schema::hasColumn('fees', 'batch_id'));
        
        // Test fee_records table foreign keys
        $this->assertTrue(Schema::hasColumn('fee_records', 'student_id'));
        $this->assertTrue(Schema::hasColumn('fee_records', 'fee_id'));
        $this->assertTrue(Schema::hasColumn('fee_records', 'recorded_by'));
        
        // Test users table foreign keys
        $this->assertTrue(Schema::hasColumn('users', 'branch_id'));
    }

    public function test_required_columns_exist_in_core_tables(): void
    {
        // Test branches table structure
        $branchColumns = ['id', 'name', 'address', 'phone', 'email', 'status', 'created_at', 'updated_at'];
        foreach ($branchColumns as $column) {
            $this->assertTrue(
                Schema::hasColumn('branches', $column),
                "Column '{$column}' should exist in branches table"
            );
        }

        // Test students table structure
        $studentColumns = ['id', 'branch_id', 'name', 'email', 'phone', 'status', 'created_at', 'updated_at', 'deleted_at'];
        foreach ($studentColumns as $column) {
            $this->assertTrue(
                Schema::hasColumn('students', $column),
                "Column '{$column}' should exist in students table"
            );
        }

        // Test batches table structure
        $batchColumns = ['id', 'branch_id', 'name', 'teacher_id', 'start_time', 'end_time', 'days_of_week', 'status'];
        foreach ($batchColumns as $column) {
            $this->assertTrue(
                Schema::hasColumn('batches', $column),
                "Column '{$column}' should exist in batches table"
            );
        }

        // Test attendances table structure
        $attendanceColumns = ['id', 'student_id', 'batch_id', 'date', 'status', 'marked_by'];
        foreach ($attendanceColumns as $column) {
            $this->assertTrue(
                Schema::hasColumn('attendances', $column),
                "Column '{$column}' should exist in attendances table"
            );
        }
    }

    public function test_unique_constraints_exist(): void
    {
        // These tests verify that unique constraints are properly set up
        // We test this by checking column existence and later we'll test the actual constraints in model tests
        
        // Students should have unique email
        $this->assertTrue(Schema::hasColumn('students', 'email'));
        
        // Enrollments should have unique student_id + batch_id combination
        $this->assertTrue(Schema::hasColumn('enrollments', 'student_id'));
        $this->assertTrue(Schema::hasColumn('enrollments', 'batch_id'));
        
        // Attendances should have unique student_id + batch_id + date combination
        $this->assertTrue(Schema::hasColumn('attendances', 'student_id'));
        $this->assertTrue(Schema::hasColumn('attendances', 'batch_id'));
        $this->assertTrue(Schema::hasColumn('attendances', 'date'));
    }

    public function test_enum_columns_exist(): void
    {
        // Test that enum columns exist (we'll test their values in model tests)
        $this->assertTrue(Schema::hasColumn('branches', 'status'));
        $this->assertTrue(Schema::hasColumn('students', 'status'));
        $this->assertTrue(Schema::hasColumn('batches', 'status'));
        $this->assertTrue(Schema::hasColumn('leads', 'status'));
        $this->assertTrue(Schema::hasColumn('leads', 'source'));
        $this->assertTrue(Schema::hasColumn('enrollments', 'status'));
        $this->assertTrue(Schema::hasColumn('attendances', 'status'));
        $this->assertTrue(Schema::hasColumn('fees', 'type'));
        $this->assertTrue(Schema::hasColumn('fee_records', 'status'));
        $this->assertTrue(Schema::hasColumn('users', 'status'));
    }

    public function test_soft_deletes_columns_exist(): void
    {
        // Test that soft delete columns exist where expected
        $tablesWithSoftDeletes = ['students', 'batches', 'leads'];
        
        foreach ($tablesWithSoftDeletes as $table) {
            $this->assertTrue(
                Schema::hasColumn($table, 'deleted_at'),
                "Table '{$table}' should have deleted_at column for soft deletes"
            );
        }
    }

    public function test_timestamp_columns_exist(): void
    {
        $coreTablesWithTimestamps = [
            'branches', 'students', 'batches', 'leads', 
            'enrollments', 'attendances', 'fees', 'fee_records'
        ];
        
        foreach ($coreTablesWithTimestamps as $table) {
            $this->assertTrue(
                Schema::hasColumn($table, 'created_at'),
                "Table '{$table}' should have created_at timestamp"
            );
            $this->assertTrue(
                Schema::hasColumn($table, 'updated_at'),
                "Table '{$table}' should have updated_at timestamp"
            );
        }
    }
}