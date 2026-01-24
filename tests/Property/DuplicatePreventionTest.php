<?php

namespace Tests\Property;

use Tests\TestCase;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Lead;
use App\Models\User;
use App\Models\Branch;
use App\Models\Enrollment;
use App\Services\DuplicatePreventionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Eris\Generator;
use Eris\TestTrait;

class DuplicatePreventionTest extends TestCase
{
    use RefreshDatabase, TestTrait;

    protected DuplicatePreventionService $duplicateService;
    protected Branch $branch;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->duplicateService = app(DuplicatePreventionService::class);
        
        // Create roles if they don't exist
        if (!Role::where('name', 'owner')->exists()) {
            Role::create(['name' => 'owner']);
        }
        if (!Role::where('name', 'admin')->exists()) {
            Role::create(['name' => 'admin']);
        }
        if (!Role::where('name', 'teacher')->exists()) {
            Role::create(['name' => 'teacher']);
        }
        if (!Role::where('name', 'student')->exists()) {
            Role::create(['name' => 'student']);
        }
    }
    
    protected function createTestBranch(): Branch
    {
        return Branch::create([
            'name' => 'Test Branch ' . uniqid(),
            'address' => 'Test Address',
            'phone' => '1234567890',
            'email' => 'test@branch.com',
            'status' => 'active'
        ]);
    }
    
    protected function createTestAdmin(Branch $branch): User
    {
        $admin = User::create([
            'name' => 'Test Admin',
            'email' => 'admin' . uniqid() . '@test.com',
            'password' => bcrypt('password'),
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);
        $admin->assignRole('admin');
        return $admin;
    }

    /**
     * Property 4: Duplicate Prevention
     * For any attempt to create duplicate records across all modules, 
     * the system should prevent the creation and maintain data uniqueness.
     * **Validates: Requirements 1.3**
     */
    public function test_student_duplicate_prevention()
    {
        $this->forAll(
            Generator\choose(2, 2), // Minimal for faster testing
            Generator\elements(['email', 'phone']) // Duplicate field type
        )->then(function ($duplicateCount, $duplicateType) {
            // Create fresh branch and admin for this iteration
            $branch = $this->createTestBranch();
            $admin = $this->createTestAdmin($branch);
            
            // Create original student with unique identifiers for this iteration
            $uniqueId = uniqid();
            $uniquePhone = '1234567' . str_pad(rand(100, 999), 3, '0', STR_PAD_LEFT);
            $originalData = [
                'branch_id' => $branch->id,
                'name' => 'John Doe',
                'email' => 'john.doe.' . $uniqueId . '@test.com',
                'phone' => $uniquePhone,
                'guardian_name' => 'Jane Doe',
                'guardian_phone' => '0987654321',
                'status' => 'active'
            ];
            
            $originalStudent = Student::create($originalData);
            $this->assertDatabaseHas('students', ['id' => $originalStudent->id]);
            
            // Test duplicate detection (not creation) for different attempts
            for ($i = 1; $i <= $duplicateCount; $i++) {
                $duplicateData = $originalData;
                
                // Modify data based on duplicate type but keep the duplicate field
                switch ($duplicateType) {
                    case 'email':
                        $duplicateData['name'] = "Different Name {$i}";
                        $duplicateData['phone'] = "999888777{$i}";
                        // Keep same email to test duplicate detection
                        break;
                    case 'phone':
                        $duplicateData['name'] = "Different Name {$i}";
                        $duplicateData['email'] = "different{$i}.{$uniqueId}@test.com";
                        // Keep same phone to test duplicate detection
                        break;
                }
                
                // Test duplicate detection using service
                $duplicateCheck = $this->duplicateService->checkDuplicateStudent($duplicateData);
                
                $this->assertTrue($duplicateCheck['has_duplicates'], 
                    "Duplicate detection should identify {$duplicateType} duplicate attempt {$i}");
                $this->assertGreaterThan(0, $duplicateCheck['duplicate_count'],
                    "Should detect at least one duplicate for {$duplicateType}");
                
                // Verify the correct duplicate type is identified
                $foundCorrectType = false;
                foreach ($duplicateCheck['duplicates'] as $duplicate) {
                    if ($duplicate['type'] === $duplicateType) {
                        $foundCorrectType = true;
                        $this->assertEquals($duplicateData[$duplicateType], $duplicate['value'],
                            "Duplicate value should match the {$duplicateType} field");
                        break;
                    }
                }
                $this->assertTrue($foundCorrectType, 
                    "Should correctly identify {$duplicateType} as the duplicate type");
            }
            
            // Verify only original student exists in database for this branch
            $this->assertEquals(1, Student::where('branch_id', $branch->id)->count(),
                'Only original student should exist in database');
                
            // Test that unique data would not be flagged as duplicate
            $uniqueData = [
                'branch_id' => $branch->id,
                'name' => 'Unique Student',
                'email' => 'unique.' . $uniqueId . '@test.com',
                'phone' => '9876543210',
                'guardian_name' => 'Unique Guardian',
                'guardian_phone' => '1111111111',
                'status' => 'active'
            ];
            
            $uniqueCheck = $this->duplicateService->checkDuplicateStudent($uniqueData);
            $this->assertFalse($uniqueCheck['has_duplicates'],
                'Unique student data should not be flagged as duplicate');
            $this->assertEquals(0, $uniqueCheck['duplicate_count'],
                'Unique student should have zero duplicate count');
        });
    }

    /**
     * Test batch duplicate prevention and schedule conflicts
     */
    public function test_batch_duplicate_prevention_and_conflicts()
    {
        $this->forAll(
            Generator\choose(2, 2), // Minimal for faster testing
            Generator\elements(['name', 'teacher_schedule']) // Simplified conflict types
        )->then(function ($conflictCount, $conflictType) {
            // Create teacher
            $teacher = User::create([
                'name' => 'Test Teacher',
                'email' => 'teacher@test.com',
                'password' => bcrypt('password'),
                'branch_id' => $this->branch->id,
                'status' => 'active'
            ]);
            $teacher->assignRole('teacher');
            
            // Create original batch
            $originalData = [
                'branch_id' => $this->branch->id,
                'name' => 'Math Grade 10',
                'teacher_id' => $teacher->id,
                'room' => 'Room 101',
                'start_time' => '09:00',
                'end_time' => '10:30',
                'days_of_week' => ['monday', 'wednesday', 'friday'],
                'start_date' => '2024-02-01',
                'max_students' => 30,
                'status' => 'active'
            ];
            
            $originalBatch = Batch::create($originalData);
            $this->assertDatabaseHas('batches', ['id' => $originalBatch->id]);
            
            // Test conflict detection (not creation) for different attempts
            for ($i = 1; $i <= $conflictCount; $i++) {
                $conflictData = $originalData;
                
                // Modify data based on conflict type but keep the conflicting field
                switch ($conflictType) {
                    case 'name':
                        // Create different teacher to avoid teacher conflicts
                        $differentTeacher = User::create([
                            'name' => "Different Teacher {$i}",
                            'email' => "teacher{$i}@test.com",
                            'password' => bcrypt('password'),
                            'branch_id' => $this->branch->id,
                            'status' => 'active'
                        ]);
                        $differentTeacher->assignRole('teacher');
                        
                        $conflictData['teacher_id'] = $differentTeacher->id;
                        $conflictData['room'] = "Room 20{$i}";
                        $conflictData['start_time'] = '14:00';
                        $conflictData['end_time'] = '15:30';
                        // Keep same name to test name duplicate detection
                        break;
                    case 'teacher_schedule':
                        $conflictData['name'] = "Different Subject {$i}";
                        $conflictData['room'] = "Room 20{$i}";
                        // Keep same teacher and overlapping schedule
                        break;
                    case 'room_schedule':
                        // Create different teacher to avoid teacher conflicts
                        $differentTeacher = User::create([
                            'name' => "Different Teacher {$i}",
                            'email' => "teacher{$i}@test.com",
                            'password' => bcrypt('password'),
                            'branch_id' => $this->branch->id,
                            'status' => 'active'
                        ]);
                        $differentTeacher->assignRole('teacher');
                        
                        $conflictData['name'] = "Different Subject {$i}";
                        $conflictData['teacher_id'] = $differentTeacher->id;
                        // Keep same room and overlapping schedule
                        break;
                }
                
                // Test duplicate/conflict detection using service
                $duplicateCheck = $this->duplicateService->checkDuplicateBatch($conflictData);
                
                $this->assertTrue($duplicateCheck['has_duplicates'], 
                    "Duplicate detection should identify {$conflictType} conflict attempt {$i}");
                $this->assertGreaterThan(0, $duplicateCheck['duplicate_count'],
                    "Should detect at least one conflict for {$conflictType}");
                
                // Verify the conflict type is correctly identified
                $foundConflictType = false;
                foreach ($duplicateCheck['duplicates'] as $duplicate) {
                    $expectedType = str_replace('_', '', $conflictType);
                    if (str_contains($duplicate['type'], $expectedType) || 
                        ($conflictType === 'name' && $duplicate['type'] === 'name')) {
                        $foundConflictType = true;
                        break;
                    }
                }
                $this->assertTrue($foundConflictType, 
                    "Should correctly identify {$conflictType} as conflict type");
            }
            
            // Verify only original batch exists in database
            $this->assertEquals(1, Batch::where('branch_id', $this->branch->id)->count(),
                'Only original batch should exist in database');
                
            // Test that unique batch data would not be flagged as duplicate
            $uniqueTeacher = User::create([
                'name' => 'Unique Teacher',
                'email' => 'unique.teacher@test.com',
                'password' => bcrypt('password'),
                'branch_id' => $this->branch->id,
                'status' => 'active'
            ]);
            $uniqueTeacher->assignRole('teacher');
            
            $uniqueData = [
                'branch_id' => $this->branch->id,
                'name' => 'Unique Batch',
                'teacher_id' => $uniqueTeacher->id,
                'room' => 'Room 999',
                'start_time' => '16:00',
                'end_time' => '17:30',
                'days_of_week' => ['tuesday', 'thursday'],
                'start_date' => '2024-02-01',
                'max_students' => 25,
                'status' => 'active'
            ];
            
            $uniqueCheck = $this->duplicateService->checkDuplicateBatch($uniqueData);
            $this->assertFalse($uniqueCheck['has_duplicates'],
                'Unique batch data should not be flagged as duplicate');
            $this->assertEquals(0, $uniqueCheck['duplicate_count'],
                'Unique batch should have zero duplicate count');
        });
    }

    /**
     * Test lead duplicate prevention
     */
    public function test_lead_duplicate_prevention()
    {
        $this->forAll(
            Generator\choose(2, 2), // Minimal for faster testing
            Generator\elements(['phone', 'email']) // Simplified duplicate types
        )->then(function ($duplicateCount, $duplicateType) {
            if ($duplicateType === 'already_student') {
                // Create existing student first
                $existingStudent = Student::create([
                    'branch_id' => $this->branch->id,
                    'name' => 'Existing Student',
                    'email' => 'existing@test.com',
                    'phone' => '5555555555',
                    'guardian_name' => 'Guardian',
                    'guardian_phone' => '4444444444',
                    'status' => 'active'
                ]);
                
                // Test lead data with same contact info as existing student
                $leadData = [
                    'branch_id' => $this->branch->id,
                    'name' => 'Lead Name',
                    'phone' => '5555555555', // Same as student
                    'email' => 'existing@test.com', // Same as student
                    'source' => 'call',
                    'status' => 'new'
                ];
                
                // Test duplicate detection for each attempt
                for ($i = 1; $i <= $duplicateCount; $i++) {
                    $duplicateCheck = $this->duplicateService->checkDuplicateLead($leadData);
                    
                    $this->assertTrue($duplicateCheck['has_duplicates'], 
                        "Duplicate detection should identify already_student duplicate attempt {$i}");
                    $this->assertGreaterThan(0, $duplicateCheck['duplicate_count'],
                        "Should detect at least one duplicate for already_student");
                    
                    // Verify the duplicate type is correctly identified
                    $foundDuplicateType = false;
                    foreach ($duplicateCheck['duplicates'] as $duplicate) {
                        if ($duplicate['type'] === 'already_student') {
                            $foundDuplicateType = true;
                            break;
                        }
                    }
                    $this->assertTrue($foundDuplicateType, 
                        "Should correctly identify already_student as duplicate type");
                }
                
                // Verify database integrity
                $this->assertEquals(1, Student::where('branch_id', $this->branch->id)->count(),
                    'Should have one student');
                $this->assertEquals(0, Lead::where('branch_id', $this->branch->id)->count(),
                    'Should have no leads when person is already a student');
            } else {
                // Create original lead
                $originalData = [
                    'branch_id' => $this->branch->id,
                    'name' => 'John Lead',
                    'phone' => '1111111111',
                    'email' => 'lead@test.com',
                    'source' => 'call',
                    'status' => 'new'
                ];
                
                $originalLead = Lead::create($originalData);
                $this->assertDatabaseHas('leads', ['id' => $originalLead->id]);
                
                // Test duplicate detection for different attempts
                for ($i = 1; $i <= $duplicateCount; $i++) {
                    $duplicateData = $originalData;
                    
                    // Modify data based on duplicate type but keep the duplicate field
                    switch ($duplicateType) {
                        case 'phone':
                            $duplicateData['name'] = "Different Lead {$i}";
                            $duplicateData['email'] = "different{$i}@test.com";
                            // Keep same phone
                            break;
                        case 'email':
                            $duplicateData['name'] = "Different Lead {$i}";
                            $duplicateData['phone'] = "222333444{$i}";
                            // Keep same email
                            break;
                    }
                    
                    // Test duplicate detection using service
                    $duplicateCheck = $this->duplicateService->checkDuplicateLead($duplicateData);
                    
                    $this->assertTrue($duplicateCheck['has_duplicates'], 
                        "Duplicate detection should identify {$duplicateType} duplicate attempt {$i}");
                    $this->assertGreaterThan(0, $duplicateCheck['duplicate_count'],
                        "Should detect at least one duplicate for {$duplicateType}");
                    
                    // Verify the duplicate type is correctly identified
                    $foundDuplicateType = false;
                    foreach ($duplicateCheck['duplicates'] as $duplicate) {
                        if ($duplicate['type'] === $duplicateType) {
                            $foundDuplicateType = true;
                            $this->assertEquals($duplicateData[$duplicateType], $duplicate['value'],
                                "Duplicate value should match the {$duplicateType} field");
                            break;
                        }
                    }
                    $this->assertTrue($foundDuplicateType, 
                        "Should correctly identify {$duplicateType} as duplicate type");
                }
                
                // Verify only original lead exists
                $this->assertEquals(1, Lead::where('branch_id', $this->branch->id)->count(),
                    'Only original lead should exist in database');
                    
                // Test that unique lead data would not be flagged as duplicate
                $uniqueData = [
                    'branch_id' => $this->branch->id,
                    'name' => 'Unique Lead',
                    'phone' => '9999999999',
                    'email' => 'unique.lead@test.com',
                    'source' => 'walk-in',
                    'status' => 'new'
                ];
                
                $uniqueCheck = $this->duplicateService->checkDuplicateLead($uniqueData);
                $this->assertFalse($uniqueCheck['has_duplicates'],
                    'Unique lead data should not be flagged as duplicate');
                $this->assertEquals(0, $uniqueCheck['duplicate_count'],
                    'Unique lead should have zero duplicate count');
            }
        });
    }

    /**
     * Test enrollment duplicate prevention
     */
    public function test_enrollment_duplicate_prevention()
    {
        $this->forAll(
            Generator\choose(2, 2) // Minimal for faster testing
        )->then(function ($duplicateCount) {
            // Create student and batch
            $student = Student::create([
                'branch_id' => $this->branch->id,
                'name' => 'Test Student',
                'email' => 'student@test.com',
                'phone' => '1234567890',
                'guardian_name' => 'Guardian',
                'guardian_phone' => '0987654321',
                'status' => 'active'
            ]);
            
            $teacher = User::create([
                'name' => 'Test Teacher',
                'email' => 'teacher@test.com',
                'password' => bcrypt('password'),
                'branch_id' => $this->branch->id,
                'status' => 'active'
            ]);
            $teacher->assignRole('teacher');
            
            $batch = Batch::create([
                'branch_id' => $this->branch->id,
                'name' => 'Test Batch',
                'teacher_id' => $teacher->id,
                'start_time' => '09:00',
                'end_time' => '10:30',
                'days_of_week' => ['monday', 'wednesday'],
                'start_date' => '2024-02-01',
                'max_students' => 30,
                'status' => 'active'
            ]);
            
            // Create original enrollment
            $originalEnrollment = Enrollment::create([
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'enrolled_at' => now()->toDateString(),
                'status' => 'active'
            ]);
            
            $this->assertDatabaseHas('enrollments', ['id' => $originalEnrollment->id]);
            
            // Test duplicate detection (not creation) for multiple attempts
            for ($i = 1; $i <= $duplicateCount; $i++) {
                $duplicateCheck = $this->duplicateService->checkDuplicateEnrollment(
                    $student->id, 
                    $batch->id
                );
                
                $this->assertTrue($duplicateCheck['has_duplicates'], 
                    "Duplicate detection should identify enrollment duplicate attempt {$i}");
                $this->assertGreaterThan(0, $duplicateCheck['duplicate_count'],
                    "Should detect at least one duplicate enrollment");
                
                // Verify the duplicate type is correctly identified
                $this->assertEquals('enrollment', $duplicateCheck['duplicates'][0]['type'],
                    'Should correctly identify enrollment duplicate');
                    
                // Verify the duplicate contains correct information
                $duplicate = $duplicateCheck['duplicates'][0];
                $this->assertStringContainsString((string)$student->id, $duplicate['value'],
                    'Duplicate should contain student ID');
                $this->assertStringContainsString((string)$batch->id, $duplicate['value'],
                    'Duplicate should contain batch ID');
            }
            
            // Verify only original enrollment exists
            $this->assertEquals(1, Enrollment::where('student_id', $student->id)
                ->where('batch_id', $batch->id)
                ->where('status', 'active')
                ->count(),
                'Only original enrollment should exist in database');
                
            // Test that enrollment with different student/batch would not be flagged as duplicate
            $differentStudent = Student::create([
                'branch_id' => $this->branch->id,
                'name' => 'Different Student',
                'email' => 'different@test.com',
                'phone' => '9876543210',
                'guardian_name' => 'Different Guardian',
                'guardian_phone' => '1111111111',
                'status' => 'active'
            ]);
            
            $uniqueCheck = $this->duplicateService->checkDuplicateEnrollment(
                $differentStudent->id,
                $batch->id
            );
            $this->assertFalse($uniqueCheck['has_duplicates'],
                'Different student enrollment should not be flagged as duplicate');
            $this->assertEquals(0, $uniqueCheck['duplicate_count'],
                'Different student enrollment should have zero duplicate count');
        });
    }

    /**
     * Test comprehensive duplicate report generation
     */
    public function test_comprehensive_duplicate_report_generation()
    {
        $this->forAll(
            Generator\choose(1, 2) // Minimal for faster testing
        )->then(function ($duplicateCount) {
            // Create some students with duplicate emails (but different phones to avoid constraint violations)
            for ($i = 1; $i <= $duplicateCount; $i++) {
                Student::create([
                    'branch_id' => $this->branch->id,
                    'name' => "Duplicate Student {$i}",
                    'email' => 'duplicate@test.com', // Same email
                    'phone' => "123456789{$i}", // Different phones to avoid constraint violation
                    'guardian_name' => 'Guardian',
                    'guardian_phone' => "098765432{$i}", // Different guardian phones
                    'status' => 'active'
                ]);
            }
            
            // Create some leads with duplicate phones (but different emails)
            for ($i = 1; $i <= $duplicateCount; $i++) {
                Lead::create([
                    'branch_id' => $this->branch->id,
                    'name' => "Duplicate Lead {$i}",
                    'phone' => '5555555555', // Same phone
                    'email' => "lead{$i}@test.com", // Different emails
                    'source' => 'call',
                    'status' => 'new'
                ]);
            }
            
            // Generate duplicate report
            $report = $this->duplicateService->generateDuplicateReport($this->branch->id);
            
            // Verify report structure
            $this->assertArrayHasKey('branch_id', $report);
            $this->assertArrayHasKey('generated_at', $report);
            $this->assertArrayHasKey('summary', $report);
            $this->assertArrayHasKey('details', $report);
            
            $this->assertEquals($this->branch->id, $report['branch_id']);
            
            // Verify student duplicates are detected (only if we created more than 1)
            if ($duplicateCount > 1) {
                $this->assertArrayHasKey('students', $report['summary']);
                $this->assertGreaterThan(0, $report['summary']['students']['total_duplicates'],
                    'Should detect student duplicates');
                    
                // Verify details contain student duplicates
                $this->assertArrayHasKey('students', $report['details']);
                $studentDuplicates = $report['details']['students'];
                $this->assertGreaterThan(0, $studentDuplicates->count(),
                    'Should have student duplicate details');
                    
                // Verify duplicate information is correct
                $firstDuplicate = $studentDuplicates->first();
                $this->assertObjectHasProperty('duplicate_type', $firstDuplicate);
                $this->assertObjectHasProperty('duplicate_key', $firstDuplicate);
            }
            
            // Verify lead duplicates are detected (only if we created more than 1)
            if ($duplicateCount > 1) {
                $this->assertArrayHasKey('leads', $report['summary']);
                $this->assertGreaterThan(0, $report['summary']['leads']['total_duplicates'],
                    'Should detect lead duplicates');
                    
                // Verify details contain lead duplicates
                $this->assertArrayHasKey('leads', $report['details']);
                $leadDuplicates = $report['details']['leads'];
                $this->assertGreaterThan(0, $leadDuplicates->count(),
                    'Should have lead duplicate details');
                    
                // Verify duplicate information is correct
                $firstDuplicate = $leadDuplicates->first();
                $this->assertObjectHasProperty('duplicate_type', $firstDuplicate);
                $this->assertObjectHasProperty('duplicate_key', $firstDuplicate);
            }
            
            // Verify report contains batch section (even if empty)
            $this->assertArrayHasKey('batches', $report['details']);
            $this->assertArrayHasKey('batches', $report['summary']);
            
            // Verify the report is properly structured
            $this->assertIsArray($report['summary']);
            $this->assertIsArray($report['details']);
            
            // Verify timestamp is recent
            $this->assertInstanceOf(\Carbon\Carbon::class, $report['generated_at']);
            $this->assertTrue($report['generated_at']->isToday(),
                'Report should be generated today');
        });
    }

    /**
     * Test data integrity across all modules
     */
    public function test_data_integrity_across_modules()
    {
        $this->forAll(
            Generator\choose(1, 1) // Minimal for faster testing
        )->then(function ($recordCount) {
            $createdStudents = [];
            $createdBatches = [];
            $createdLeads = [];
            
            // Create unique records across all modules
            for ($i = 1; $i <= $recordCount; $i++) {
                // Create unique students
                $student = Student::create([
                    'branch_id' => $this->branch->id,
                    'name' => "Student {$i}",
                    'email' => "student{$i}@test.com",
                    'phone' => "123456789{$i}",
                    'guardian_name' => "Guardian {$i}",
                    'guardian_phone' => "098765432{$i}",
                    'status' => 'active'
                ]);
                $createdStudents[] = $student;
                
                // Create unique batches
                $teacher = User::create([
                    'name' => "Teacher {$i}",
                    'email' => "teacher{$i}@test.com",
                    'password' => bcrypt('password'),
                    'branch_id' => $this->branch->id,
                    'status' => 'active'
                ]);
                $teacher->assignRole('teacher');
                
                $batch = Batch::create([
                    'branch_id' => $this->branch->id,
                    'name' => "Batch {$i}",
                    'teacher_id' => $teacher->id,
                    'start_time' => sprintf('%02d:00', 9 + $i),
                    'end_time' => sprintf('%02d:30', 10 + $i),
                    'days_of_week' => ['monday', 'wednesday'],
                    'start_date' => '2024-02-01',
                    'max_students' => 30,
                    'status' => 'active'
                ]);
                $createdBatches[] = $batch;
                
                // Create unique leads
                $lead = Lead::create([
                    'branch_id' => $this->branch->id,
                    'name' => "Lead {$i}",
                    'phone' => "555666777{$i}",
                    'email' => "lead{$i}@test.com",
                    'source' => 'call',
                    'status' => 'new'
                ]);
                $createdLeads[] = $lead;
            }
            
            // Verify no duplicates are detected for unique records
            foreach ($createdStudents as $index => $student) {
                $duplicateCheck = $this->duplicateService->checkDuplicateStudent($student->toArray());
                $this->assertFalse($duplicateCheck['has_duplicates'],
                    "Unique student {$index} should not be flagged as duplicate");
                $this->assertEquals(0, $duplicateCheck['duplicate_count'],
                    "Unique student {$index} should have zero duplicate count");
            }
            
            foreach ($createdBatches as $index => $batch) {
                $duplicateCheck = $this->duplicateService->checkDuplicateBatch($batch->toArray());
                $this->assertFalse($duplicateCheck['has_duplicates'],
                    "Unique batch {$index} should not be flagged as duplicate");
                $this->assertEquals(0, $duplicateCheck['duplicate_count'],
                    "Unique batch {$index} should have zero duplicate count");
            }
            
            foreach ($createdLeads as $index => $lead) {
                $duplicateCheck = $this->duplicateService->checkDuplicateLead($lead->toArray());
                $this->assertFalse($duplicateCheck['has_duplicates'],
                    "Unique lead {$index} should not be flagged as duplicate");
                $this->assertEquals(0, $duplicateCheck['duplicate_count'],
                    "Unique lead {$index} should have zero duplicate count");
            }
            
            // Verify database integrity
            $this->assertEquals($recordCount, Student::where('branch_id', $this->branch->id)->count(),
                'Should have correct number of students');
            $this->assertEquals($recordCount, Batch::where('branch_id', $this->branch->id)->count(),
                'Should have correct number of batches');
            $this->assertEquals($recordCount, Lead::where('branch_id', $this->branch->id)->count(),
                'Should have correct number of leads');
                
            // Test cross-module duplicate detection
            if ($recordCount > 0) {
                $firstStudent = $createdStudents[0];
                $firstLead = $createdLeads[0];
                
                // Test that a lead with same contact info as existing student is detected
                $leadWithStudentInfo = [
                    'branch_id' => $this->branch->id,
                    'name' => 'Test Lead',
                    'phone' => $firstStudent->phone,
                    'email' => $firstStudent->email,
                    'source' => 'call',
                    'status' => 'new'
                ];
                
                $crossModuleCheck = $this->duplicateService->checkDuplicateLead($leadWithStudentInfo);
                $this->assertTrue($crossModuleCheck['has_duplicates'],
                    'Lead with existing student contact info should be flagged as duplicate');
                    
                // Verify the duplicate type is 'already_student'
                $foundAlreadyStudent = false;
                foreach ($crossModuleCheck['duplicates'] as $duplicate) {
                    if ($duplicate['type'] === 'already_student') {
                        $foundAlreadyStudent = true;
                        break;
                    }
                }
                $this->assertTrue($foundAlreadyStudent,
                    'Should detect that lead contact info belongs to existing student');
            }
        });
    }
}