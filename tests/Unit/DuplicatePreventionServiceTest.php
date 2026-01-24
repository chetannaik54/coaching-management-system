<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Lead;
use App\Models\User;
use App\Models\Branch;
use App\Services\DuplicatePreventionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class DuplicatePreventionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected DuplicatePreventionService $duplicateService;
    protected Branch $branch;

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
        
        // Create test branch
        $this->branch = Branch::create([
            'name' => 'Test Branch',
            'address' => 'Test Address',
            'phone' => '1234567890',
            'email' => 'test@branch.com',
            'status' => 'active'
        ]);
    }

    /** @test */
    public function it_detects_student_email_duplicates()
    {
        // Create original student
        $originalStudent = Student::create([
            'branch_id' => $this->branch->id,
            'name' => 'John Doe',
            'email' => 'john.doe@test.com',
            'phone' => '1234567890',
            'guardian_name' => 'Jane Doe',
            'guardian_phone' => '0987654321',
            'status' => 'active'
        ]);

        // Try to create duplicate with same email
        $duplicateData = [
            'branch_id' => $this->branch->id,
            'name' => 'Different Name',
            'email' => 'john.doe@test.com', // Same email
            'phone' => '9999999999',
            'guardian_name' => 'Different Guardian',
            'guardian_phone' => '8888888888',
            'status' => 'active'
        ];

        $result = $this->duplicateService->checkDuplicateStudent($duplicateData);

        $this->assertTrue($result['has_duplicates']);
        $this->assertEquals(1, $result['duplicate_count']);
        $this->assertEquals('email', $result['duplicates'][0]['type']);
        $this->assertEquals($originalStudent->id, $result['duplicates'][0]['existing_record']->id);
    }

    /** @test */
    public function it_detects_student_phone_duplicates()
    {
        // Create original student
        $originalStudent = Student::create([
            'branch_id' => $this->branch->id,
            'name' => 'John Doe',
            'email' => 'john.doe@test.com',
            'phone' => '1234567890',
            'guardian_name' => 'Jane Doe',
            'guardian_phone' => '0987654321',
            'status' => 'active'
        ]);

        // Try to create duplicate with same phone
        $duplicateData = [
            'branch_id' => $this->branch->id,
            'name' => 'Different Name',
            'email' => 'different@test.com',
            'phone' => '1234567890', // Same phone
            'guardian_name' => 'Different Guardian',
            'guardian_phone' => '8888888888',
            'status' => 'active'
        ];

        $result = $this->duplicateService->checkDuplicateStudent($duplicateData);

        $this->assertTrue($result['has_duplicates']);
        $this->assertEquals(1, $result['duplicate_count']);
        $this->assertEquals('phone', $result['duplicates'][0]['type']);
        $this->assertEquals($originalStudent->id, $result['duplicates'][0]['existing_record']->id);
    }

    /** @test */
    public function it_detects_batch_name_duplicates()
    {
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
        $originalBatch = Batch::create([
            'branch_id' => $this->branch->id,
            'name' => 'Math Grade 10',
            'teacher_id' => $teacher->id,
            'start_time' => '09:00',
            'end_time' => '10:30',
            'days_of_week' => ['monday', 'wednesday', 'friday'],
            'start_date' => '2024-02-01',
            'max_students' => 30,
            'status' => 'active'
        ]);

        // Try to create duplicate with same name
        $duplicateData = [
            'branch_id' => $this->branch->id,
            'name' => 'Math Grade 10', // Same name
            'teacher_id' => null,
            'start_time' => '14:00',
            'end_time' => '15:30',
            'days_of_week' => ['tuesday', 'thursday'],
            'start_date' => '2024-02-01',
            'max_students' => 25,
            'status' => 'active'
        ];

        $result = $this->duplicateService->checkDuplicateBatch($duplicateData);

        $this->assertTrue($result['has_duplicates']);
        $this->assertEquals(1, $result['duplicate_count']);
        $this->assertEquals('name', $result['duplicates'][0]['type']);
        $this->assertEquals($originalBatch->id, $result['duplicates'][0]['existing_record']->id);
    }

    /** @test */
    public function it_detects_teacher_schedule_conflicts()
    {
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
        $originalBatch = Batch::create([
            'branch_id' => $this->branch->id,
            'name' => 'Math Grade 10',
            'teacher_id' => $teacher->id,
            'start_time' => '09:00',
            'end_time' => '10:30',
            'days_of_week' => ['monday', 'wednesday', 'friday'],
            'start_date' => '2024-02-01',
            'max_students' => 30,
            'status' => 'active'
        ]);

        // Try to create conflicting batch with same teacher and overlapping time
        $conflictData = [
            'branch_id' => $this->branch->id,
            'name' => 'Physics Grade 10',
            'teacher_id' => $teacher->id, // Same teacher
            'start_time' => '09:30', // Overlapping time
            'end_time' => '11:00',
            'days_of_week' => ['monday', 'wednesday'], // Overlapping days
            'start_date' => '2024-02-01',
            'max_students' => 25,
            'status' => 'active'
        ];

        $result = $this->duplicateService->checkDuplicateBatch($conflictData);

        $this->assertTrue($result['has_duplicates']);
        $this->assertEquals(1, $result['duplicate_count']);
        $this->assertEquals('teacher_schedule_conflict', $result['duplicates'][0]['type']);
        $this->assertEquals($originalBatch->id, $result['duplicates'][0]['existing_record']->id);
    }

    /** @test */
    public function it_detects_lead_phone_duplicates()
    {
        // Create original lead
        $originalLead = Lead::create([
            'branch_id' => $this->branch->id,
            'name' => 'John Lead',
            'phone' => '1111111111',
            'email' => 'lead@test.com',
            'source' => 'call',
            'status' => 'new'
        ]);

        // Try to create duplicate with same phone
        $duplicateData = [
            'branch_id' => $this->branch->id,
            'name' => 'Different Lead',
            'phone' => '1111111111', // Same phone
            'email' => 'different@test.com',
            'source' => 'walk-in',
            'status' => 'new'
        ];

        $result = $this->duplicateService->checkDuplicateLead($duplicateData);

        $this->assertTrue($result['has_duplicates']);
        $this->assertEquals(1, $result['duplicate_count']);
        $this->assertEquals('phone', $result['duplicates'][0]['type']);
        $this->assertEquals($originalLead->id, $result['duplicates'][0]['existing_record']->id);
    }

    /** @test */
    public function it_detects_when_lead_is_already_a_student()
    {
        // Create existing student
        $existingStudent = Student::create([
            'branch_id' => $this->branch->id,
            'name' => 'Existing Student',
            'email' => 'existing@test.com',
            'phone' => '5555555555',
            'guardian_name' => 'Guardian',
            'guardian_phone' => '4444444444',
            'status' => 'active'
        ]);

        // Try to create lead with same contact info
        $leadData = [
            'branch_id' => $this->branch->id,
            'name' => 'Lead Name',
            'phone' => '5555555555', // Same as student
            'email' => 'existing@test.com', // Same as student
            'source' => 'call',
            'status' => 'new'
        ];

        $result = $this->duplicateService->checkDuplicateLead($leadData);

        $this->assertTrue($result['has_duplicates']);
        $this->assertEquals(1, $result['duplicate_count']);
        $this->assertEquals('already_student', $result['duplicates'][0]['type']);
        $this->assertEquals($existingStudent->id, $result['duplicates'][0]['existing_record']->id);
    }

    /** @test */
    public function it_allows_unique_records()
    {
        // Test unique student
        $studentData = [
            'branch_id' => $this->branch->id,
            'name' => 'Unique Student',
            'email' => 'unique@test.com',
            'phone' => '1111111111',
            'guardian_name' => 'Guardian',
            'guardian_phone' => '2222222222',
            'status' => 'active'
        ];

        $result = $this->duplicateService->checkDuplicateStudent($studentData);
        $this->assertFalse($result['has_duplicates']);
        $this->assertEquals(0, $result['duplicate_count']);

        // Test unique lead
        $leadData = [
            'branch_id' => $this->branch->id,
            'name' => 'Unique Lead',
            'phone' => '3333333333',
            'email' => 'uniquelead@test.com',
            'source' => 'call',
            'status' => 'new'
        ];

        $result = $this->duplicateService->checkDuplicateLead($leadData);
        $this->assertFalse($result['has_duplicates']);
        $this->assertEquals(0, $result['duplicate_count']);
    }

    /** @test */
    public function it_generates_comprehensive_duplicate_report()
    {
        // Create some duplicate students
        Student::create([
            'branch_id' => $this->branch->id,
            'name' => 'Duplicate Student 1',
            'email' => 'duplicate@test.com',
            'phone' => '1111111111',
            'guardian_name' => 'Guardian',
            'guardian_phone' => '2222222222',
            'status' => 'active'
        ]);

        Student::create([
            'branch_id' => $this->branch->id,
            'name' => 'Duplicate Student 2',
            'email' => 'duplicate@test.com', // Same email
            'phone' => '3333333333',
            'guardian_name' => 'Guardian',
            'guardian_phone' => '4444444444',
            'status' => 'active'
        ]);

        // Create some duplicate leads
        Lead::create([
            'branch_id' => $this->branch->id,
            'name' => 'Duplicate Lead 1',
            'phone' => '5555555555',
            'email' => 'lead1@test.com',
            'source' => 'call',
            'status' => 'new'
        ]);

        Lead::create([
            'branch_id' => $this->branch->id,
            'name' => 'Duplicate Lead 2',
            'phone' => '5555555555', // Same phone
            'email' => 'lead2@test.com',
            'source' => 'walk-in',
            'status' => 'new'
        ]);

        // Generate report
        $report = $this->duplicateService->generateDuplicateReport($this->branch->id);

        // Verify report structure
        $this->assertArrayHasKey('branch_id', $report);
        $this->assertArrayHasKey('generated_at', $report);
        $this->assertArrayHasKey('summary', $report);
        $this->assertArrayHasKey('details', $report);

        $this->assertEquals($this->branch->id, $report['branch_id']);

        // Verify student duplicates are detected
        $this->assertArrayHasKey('students', $report['summary']);
        $this->assertGreaterThan(0, $report['summary']['students']['total_duplicates']);

        // Verify lead duplicates are detected
        $this->assertArrayHasKey('leads', $report['summary']);
        $this->assertGreaterThan(0, $report['summary']['leads']['total_duplicates']);
    }
}