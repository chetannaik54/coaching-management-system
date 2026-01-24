<?php

namespace Tests\Property;

use Tests\TestCase;
use App\Services\ExcelImportService;
use App\Imports\StudentsImport;
use App\Imports\BatchesImport;
use App\Imports\FeesImport;
use App\Models\Branch;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Fee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Eris\TestTrait;
use Eris\Generator;

/**
 * **Feature: education-management-system, Property 16: Data Import Validation**
 * 
 * For any Excel import operation, the system should validate data integrity, 
 * reject invalid records, and successfully import valid records while maintaining referential integrity.
 * 
 * **Validates: Requirements 17.1, 17.2**
 */
class ExcelImportValidationTest extends TestCase
{
    use RefreshDatabase, TestTrait;

    protected $importService;
    protected $branch;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->importService = new ExcelImportService();
        
        // Create test branch
        $this->branch = Branch::create([
            'name' => 'Test Branch',
            'address' => 'Test Address',
            'phone' => '1234567890',
            'email' => 'test@branch.com',
            'status' => 'active'
        ]);
    }

    /**
     * Property: Student import validation should correctly identify and reject invalid records
     * while accepting valid ones, maintaining data integrity.
     */
    public function test_student_import_validates_data_integrity()
    {
        $this->forAll(
            Generator\choose(1, 3), // Minimal valid records
            Generator\choose(0, 2),  // Minimal invalid records
            Generator\elements(['active', 'inactive']), // Status
            Generator\elements(['male', 'female']) // Simplified gender
        )->then(function ($validCount, $invalidCount, $status, $gender) {
            // Create valid student data
            $validData = collect(range(1, $validCount))->map(function ($i) use ($status, $gender) {
                return [
                    'name' => "Student {$i}",
                    'email' => "student{$i}@test.com",
                    'phone' => "123456789{$i}",
                    'address' => "Address {$i}",
                    'guardian_name' => "Guardian {$i}",
                    'guardian_phone' => "987654321{$i}",
                    'guardian_email' => "guardian{$i}@test.com",
                    'date_of_birth' => '2000-01-01',
                    'gender' => $gender,
                    'status' => $status,
                    'notes' => "Notes for student {$i}"
                ];
            });

            // Create invalid student data (missing required fields)
            $invalidData = collect(range(1, $invalidCount))->map(function ($i) {
                return [
                    'name' => '', // Invalid: empty name
                    'email' => "invalid-email-{$i}", // Invalid: bad email format
                    'phone' => '', // Invalid: empty phone
                    'address' => "Address {$i}",
                    'status' => 'invalid_status' // Invalid: bad status
                ];
            });

            $allData = $validData->merge($invalidData);
            
            // Create import instance and process data
            $import = new StudentsImport($this->branch->id);
            $import->collection($allData);

            // Verify results
            $this->assertEquals($validCount, $import->getImportedCount(), 
                "Should import exactly {$validCount} valid records");
            $this->assertEquals($invalidCount, $import->getSkippedCount(), 
                "Should skip exactly {$invalidCount} invalid records");
            
            // Verify database integrity
            $this->assertEquals($validCount, Student::count(), 
                "Database should contain exactly {$validCount} students");
            
            // Verify all imported students have valid data
            $students = Student::all();
            foreach ($students as $student) {
                $this->assertNotEmpty($student->name, "Student name should not be empty");
                $this->assertNotEmpty($student->email, "Student email should not be empty");
                $this->assertNotEmpty($student->phone, "Student phone should not be empty");
                $this->assertEquals($this->branch->id, $student->branch_id, 
                    "Student should belong to correct branch");
                $this->assertContains($student->status, ['active', 'inactive'], 
                    "Student status should be valid");
            }
        });
    }

    /**
     * Property: Batch import validation should prevent time conflicts and validate teacher assignments
     * while maintaining referential integrity.
     */
    public function test_batch_import_validates_scheduling_conflicts()
    {
        // Create a test teacher
        $teacher = User::create([
            'name' => 'Test Teacher',
            'email' => 'teacher@test.com',
            'password' => bcrypt('password'),
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);
        $teacher->assignRole('teacher');

        $this->forAll(
            Generator\choose(1, 2), // Minimal batches
            Generator\elements(['09:00', '14:00']), // Simplified start times
            Generator\elements(['Monday', 'Wednesday']) // Simplified days
        )->then(function ($batchCount, $startTime, $day) use ($teacher) {
            $endTime = date('H:i', strtotime($startTime . ' +1 hour'));
            
            // Create batch data with potential conflicts
            $batchData = collect(range(1, $batchCount))->map(function ($i) use ($teacher, $startTime, $endTime, $day) {
                return [
                    'name' => "Batch {$i}",
                    'teacher_email' => $teacher->email,
                    'subject' => "Subject {$i}",
                    'room' => "Room {$i}",
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'days_of_week' => $day,
                    'start_date' => '2024-01-01',
                    'end_date' => '2024-06-30',
                    'max_students' => 30,
                    'fee_amount' => 5000,
                    'status' => 'active',
                    'description' => "Description for batch {$i}"
                ];
            });

            // Process import
            $import = new BatchesImport($this->branch->id);
            $import->collection($batchData);

            // Verify conflict detection
            if ($batchCount > 1) {
                // Should have conflicts for same teacher, time, and day
                $this->assertGreaterThan(0, $import->getSkippedCount(), 
                    "Should detect and skip conflicting batches");
                $this->assertEquals(1, $import->getImportedCount(), 
                    "Should import only the first non-conflicting batch");
            } else {
                $this->assertEquals(1, $import->getImportedCount(), 
                    "Should import single batch without conflicts");
                $this->assertEquals(0, $import->getSkippedCount(), 
                    "Should not skip single batch");
            }

            // Verify database integrity
            $batches = Batch::all();
            foreach ($batches as $batch) {
                $this->assertNotEmpty($batch->name, "Batch name should not be empty");
                $this->assertEquals($teacher->id, $batch->teacher_id, 
                    "Batch should be assigned to correct teacher");
                $this->assertEquals($this->branch->id, $batch->branch_id, 
                    "Batch should belong to correct branch");
                $this->assertNotEmpty($batch->start_time, "Batch should have start time");
                $this->assertNotEmpty($batch->end_time, "Batch should have end time");
            }
        });
    }

    /**
     * Property: Fee import validation should maintain referential integrity and validate amounts
     * while correctly handling different fee types.
     */
    public function test_fee_import_validates_referential_integrity()
    {
        $this->forAll(
            Generator\choose(1, 2), // Minimal fees
            Generator\choose(100, 1000), // Simplified fee amounts
            Generator\elements(['tuition', 'admission']), // Simplified fee types
            Generator\elements(['student', 'batch']) // Applicable to
        )->then(function ($feeCount, $amount, $type, $applicableTo) {
            // Create fee data
            $feeData = collect(range(1, $feeCount))->map(function ($i) use ($amount, $type, $applicableTo) {
                return [
                    'name' => "Fee {$i}",
                    'description' => "Description for fee {$i}",
                    'amount' => $amount + ($i * 100), // Vary amounts
                    'type' => $type,
                    'applicable_to' => $applicableTo,
                    'batch_name' => '', // No batch for this test
                    'is_mandatory' => 'true',
                    'status' => 'active'
                ];
            });

            // Process import
            $import = new FeesImport($this->branch->id, 'fees');
            $import->collection($feeData);

            // Verify all fees imported successfully
            $this->assertEquals($feeCount, $import->getImportedCount(), 
                "Should import all {$feeCount} valid fees");
            $this->assertEquals(0, $import->getSkippedCount(), 
                "Should not skip any valid fees");

            // Verify database integrity
            $this->assertEquals($feeCount, Fee::count(), 
                "Database should contain exactly {$feeCount} fees");

            $fees = Fee::all();
            foreach ($fees as $fee) {
                $this->assertNotEmpty($fee->name, "Fee name should not be empty");
                $this->assertGreaterThan(0, $fee->amount, "Fee amount should be positive");
                $this->assertEquals($this->branch->id, $fee->branch_id, 
                    "Fee should belong to correct branch");
                $this->assertContains($fee->type, ['tuition', 'admission', 'exam', 'library'], 
                    "Fee type should be valid");
                $this->assertContains($fee->applicable_to, ['student', 'batch'], 
                    "Fee applicable_to should be valid");
                $this->assertTrue($fee->is_mandatory, "Fee should be mandatory as specified");
                $this->assertEquals('active', $fee->status, "Fee should be active");
            }
        });
    }

    /**
     * Property: Import operations should handle duplicate detection correctly,
     * preventing duplicate records while maintaining data consistency.
     */
    public function test_import_prevents_duplicate_records()
    {
        $this->forAll(
            Generator\choose(1, 2), // Minimal unique records
            Generator\choose(1, 2)  // Minimal duplicate attempts
        )->then(function ($uniqueCount, $duplicateCount) {
            // Create unique student data
            $uniqueData = collect(range(1, $uniqueCount))->map(function ($i) {
                return [
                    'name' => "Unique Student {$i}",
                    'email' => "unique{$i}@test.com",
                    'phone' => "123456789{$i}",
                    'address' => "Address {$i}",
                    'status' => 'active'
                ];
            });

            // Create duplicate data (same email/phone combinations)
            $duplicateData = collect(range(1, $duplicateCount))->map(function ($i) {
                return [
                    'name' => "Duplicate Student {$i}",
                    'email' => "unique1@test.com", // Same as first unique record
                    'phone' => "1234567891", // Same as first unique record
                    'address' => "Different Address {$i}",
                    'status' => 'active'
                ];
            });

            $allData = $uniqueData->merge($duplicateData);

            // First import - should succeed for unique records
            $import1 = new StudentsImport($this->branch->id);
            $import1->collection($uniqueData);

            $this->assertEquals($uniqueCount, $import1->getImportedCount(), 
                "First import should succeed for all unique records");

            // Second import with duplicates - should detect and skip duplicates
            $import2 = new StudentsImport($this->branch->id);
            $import2->collection($duplicateData);

            $this->assertEquals(0, $import2->getImportedCount(), 
                "Second import should not import any duplicates");
            $this->assertEquals($duplicateCount, $import2->getSkippedCount(), 
                "Second import should skip all duplicate records");

            // Verify database integrity - should still have only unique records
            $this->assertEquals($uniqueCount, Student::count(), 
                "Database should contain only unique records");

            // Verify no duplicate emails exist
            $emails = Student::pluck('email')->toArray();
            $this->assertEquals(count($emails), count(array_unique($emails)), 
                "All student emails should be unique");
        });
    }
}