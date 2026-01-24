<?php

namespace Tests\Unit\Controllers;

use Tests\TestCase;
use App\Models\Test;
use App\Models\TestAttempt;
use App\Models\Student;
use App\Models\User;
use App\Models\Branch;
use App\Models\Batch;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

/**
 * Test Result Access Control Tests
 * 
 * Tests different role access to test results and result visibility restrictions
 * Requirements: 9.3
 */
class TestResultAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected $branch1, $branch2;
    protected $owner, $admin1, $admin2, $teacher1, $teacher2, $student1, $student2;
    protected $batch1, $batch2;
    protected $test1, $test2;
    protected $attempt1, $attempt2;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        Role::create(['name' => 'owner']);
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'teacher']);
        Role::create(['name' => 'student']);

        // Create branches
        $this->branch1 = Branch::factory()->create(['name' => 'Branch 1']);
        $this->branch2 = Branch::factory()->create(['name' => 'Branch 2']);

        // Create users
        $this->owner = User::factory()->create(['branch_id' => null]);
        $this->owner->assignRole('owner');

        $this->admin1 = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->admin1->assignRole('admin');

        $this->admin2 = User::factory()->create(['branch_id' => $this->branch2->id]);
        $this->admin2->assignRole('admin');

        $this->teacher1 = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->teacher1->assignRole('teacher');

        $this->teacher2 = User::factory()->create(['branch_id' => $this->branch2->id]);
        $this->teacher2->assignRole('teacher');

        // Create students with matching emails
        $this->student1 = Student::factory()->create([
            'branch_id' => $this->branch1->id,
            'email' => 'student1@test.com'
        ]);
        $studentUser1 = User::factory()->create([
            'branch_id' => $this->branch1->id,
            'email' => 'student1@test.com'
        ]);
        $studentUser1->assignRole('student');

        $this->student2 = Student::factory()->create([
            'branch_id' => $this->branch2->id,
            'email' => 'student2@test.com'
        ]);
        $studentUser2 = User::factory()->create([
            'branch_id' => $this->branch2->id,
            'email' => 'student2@test.com'
        ]);
        $studentUser2->assignRole('student');

        // Create batches
        $this->batch1 = Batch::factory()->create([
            'branch_id' => $this->branch1->id,
            'teacher_id' => $this->teacher1->id,
        ]);

        $this->batch2 = Batch::factory()->create([
            'branch_id' => $this->branch2->id,
            'teacher_id' => $this->teacher2->id,
        ]);

        // Enroll students in batches
        Enrollment::create([
            'student_id' => $this->student1->id,
            'batch_id' => $this->batch1->id,
            'status' => 'active',
        ]);

        Enrollment::create([
            'student_id' => $this->student2->id,
            'batch_id' => $this->batch2->id,
            'status' => 'active',
        ]);

        // Create tests
        $this->test1 = Test::factory()->create([
            'batch_id' => $this->batch1->id,
            'teacher_id' => $this->teacher1->id,
            'show_results_immediately' => true,
        ]);

        $this->test2 = Test::factory()->create([
            'batch_id' => $this->batch2->id,
            'teacher_id' => $this->teacher2->id,
            'show_results_immediately' => false,
        ]);

        // Create test attempts
        $this->attempt1 = TestAttempt::factory()->create([
            'test_id' => $this->test1->id,
            'student_id' => $this->student1->id,
            'status' => 'submitted',
            'marks_obtained' => 85,
        ]);

        $this->attempt2 = TestAttempt::factory()->create([
            'test_id' => $this->test2->id,
            'student_id' => $this->student2->id,
            'status' => 'submitted',
            'marks_obtained' => 75,
        ]);
    }

    /** @test */
    public function owner_can_view_all_test_results()
    {
        $this->actingAs($this->owner);

        // Owner can view test results from any branch
        $response1 = $this->get(route('test-results.show', $this->test1));
        $response1->assertStatus(200);

        $response2 = $this->get(route('test-results.show', $this->test2));
        $response2->assertStatus(200);

        // Owner can view individual student results from any branch
        $response3 = $this->get(route('test-results.student-result', [$this->test1, $this->attempt1]));
        $response3->assertStatus(200);

        $response4 = $this->get(route('test-results.student-result', [$this->test2, $this->attempt2]));
        $response4->assertStatus(200);
    }

    /** @test */
    public function admin_can_only_view_results_from_their_branch()
    {
        $this->actingAs($this->admin1);

        // Admin1 can view results from their branch
        $response1 = $this->get(route('test-results.show', $this->test1));
        $response1->assertStatus(200);

        // Admin1 cannot view results from other branches
        $response2 = $this->get(route('test-results.show', $this->test2));
        $response2->assertStatus(403);

        // Admin1 can view student results from their branch
        $response3 = $this->get(route('test-results.student-result', [$this->test1, $this->attempt1]));
        $response3->assertStatus(200);

        // Admin1 cannot view student results from other branches
        $response4 = $this->get(route('test-results.student-result', [$this->test2, $this->attempt2]));
        $response4->assertStatus(403);
    }

    /** @test */
    public function teacher_can_only_view_results_for_their_tests_and_batches()
    {
        $this->actingAs($this->teacher1);

        // Teacher1 can view results for their own test
        $response1 = $this->get(route('test-results.show', $this->test1));
        $response1->assertStatus(200);

        // Teacher1 cannot view results for other teacher's tests
        $response2 = $this->get(route('test-results.show', $this->test2));
        $response2->assertStatus(403);

        // Teacher1 can view student results for their tests
        $response3 = $this->get(route('test-results.student-result', [$this->test1, $this->attempt1]));
        $response3->assertStatus(200);

        // Teacher1 cannot view student results for other teacher's tests
        $response4 = $this->get(route('test-results.student-result', [$this->test2, $this->attempt2]));
        $response4->assertStatus(403);
    }

    /** @test */
    public function student_can_only_view_their_own_test_results()
    {
        $studentUser1 = User::where('email', 'student1@test.com')->first();
        $this->actingAs($studentUser1);

        // Student1 can view their own test result
        $response1 = $this->get(route('test-results.student-result', [$this->test1, $this->attempt1]));
        $response1->assertStatus(200);

        // Student1 cannot view other student's test results
        $response2 = $this->get(route('test-results.student-result', [$this->test2, $this->attempt2]));
        $response2->assertStatus(403);

        // Student1 cannot view test overview pages
        $response3 = $this->get(route('test-results.show', $this->test1));
        $response3->assertStatus(403);
    }

    /** @test */
    public function test_result_visibility_controls_work_correctly()
    {
        $studentUser1 = User::where('email', 'student1@test.com')->first();
        
        // Test with results visible immediately
        $this->actingAs($studentUser1);
        $response1 = $this->get(route('test-results.student-result', [$this->test1, $this->attempt1]));
        $response1->assertStatus(200);
        $response1->assertSee('Test Result');

        // Test with results hidden
        $studentUser2 = User::where('email', 'student2@test.com')->first();
        $this->actingAs($studentUser2);
        $response2 = $this->get(route('test-results.student-result', [$this->test2, $this->attempt2]));
        
        // Should still allow access but may show pending message
        $response2->assertStatus(200);
    }

    /** @test */
    public function only_authorized_users_can_toggle_result_visibility()
    {
        // Owner can toggle visibility
        $this->actingAs($this->owner);
        $response1 = $this->patch(route('test-results.toggle-visibility', $this->test1));
        $response1->assertRedirect();
        $this->assertFalse($this->test1->fresh()->show_results_immediately);

        // Admin can toggle visibility for tests in their branch
        $this->actingAs($this->admin1);
        $response2 = $this->patch(route('test-results.toggle-visibility', $this->test1));
        $response2->assertRedirect();
        $this->assertTrue($this->test1->fresh()->show_results_immediately);

        // Admin cannot toggle visibility for tests in other branches
        $this->actingAs($this->admin1);
        $response3 = $this->patch(route('test-results.toggle-visibility', $this->test2));
        $response3->assertStatus(403);

        // Teacher can toggle visibility for their own tests
        $this->actingAs($this->teacher1);
        $response4 = $this->patch(route('test-results.toggle-visibility', $this->test1));
        $response4->assertRedirect();

        // Teacher cannot toggle visibility for other teacher's tests
        $this->actingAs($this->teacher1);
        $response5 = $this->patch(route('test-results.toggle-visibility', $this->test2));
        $response5->assertStatus(403);

        // Students cannot toggle visibility
        $studentUser1 = User::where('email', 'student1@test.com')->first();
        $this->actingAs($studentUser1);
        $response6 = $this->patch(route('test-results.toggle-visibility', $this->test1));
        $response6->assertStatus(403);
    }

    /** @test */
    public function bulk_publish_respects_access_control()
    {
        // Owner can bulk publish any tests
        $this->actingAs($this->owner);
        $response1 = $this->post(route('test-results.bulk-publish'), [
            'test_ids' => [$this->test1->id, $this->test2->id]
        ]);
        $response1->assertRedirect();

        // Admin can only bulk publish tests from their branch
        $this->actingAs($this->admin1);
        $response2 = $this->post(route('test-results.bulk-publish'), [
            'test_ids' => [$this->test1->id] // Only their branch
        ]);
        $response2->assertRedirect();

        // Admin cannot bulk publish tests from other branches
        $this->actingAs($this->admin1);
        $response3 = $this->post(route('test-results.bulk-publish'), [
            'test_ids' => [$this->test2->id] // Other branch
        ]);
        $response3->assertStatus(403);

        // Students cannot bulk publish
        $studentUser1 = User::where('email', 'student1@test.com')->first();
        $this->actingAs($studentUser1);
        $response4 = $this->post(route('test-results.bulk-publish'), [
            'test_ids' => [$this->test1->id]
        ]);
        $response4->assertStatus(403);
    }

    /** @test */
    public function test_result_export_respects_branch_scope()
    {
        // Owner can export all results
        $this->actingAs($this->owner);
        $response1 = $this->get(route('test-results.export'));
        $response1->assertStatus(200);
        $response1->assertHeader('content-type', 'application/json');

        // Admin can export results from their branch only
        $this->actingAs($this->admin1);
        $response2 = $this->get(route('test-results.export', ['batch_id' => $this->batch1->id]));
        $response2->assertStatus(200);

        // Teacher can export results for their tests
        $this->actingAs($this->teacher1);
        $response3 = $this->get(route('test-results.export', ['test_id' => $this->test1->id]));
        $response3->assertStatus(200);

        // Students cannot export results
        $studentUser1 = User::where('email', 'student1@test.com')->first();
        $this->actingAs($studentUser1);
        $response4 = $this->get(route('test-results.export'));
        $response4->assertStatus(403);
    }

    /** @test */
    public function test_result_access_requires_enrollment()
    {
        // Create a student not enrolled in any batch
        $unenrolledStudent = Student::factory()->create([
            'branch_id' => $this->branch1->id,
            'email' => 'unenrolled@test.com'
        ]);
        $unenrolledUser = User::factory()->create([
            'branch_id' => $this->branch1->id,
            'email' => 'unenrolled@test.com'
        ]);
        $unenrolledUser->assignRole('student');

        // Unenrolled student cannot view test results
        $this->actingAs($unenrolledUser);
        $response = $this->get(route('test-results.student-result', [$this->test1, $this->attempt1]));
        $response->assertStatus(403);
    }

    /** @test */
    public function test_result_access_requires_active_enrollment()
    {
        // Deactivate student enrollment
        $enrollment = Enrollment::where('student_id', $this->student1->id)
            ->where('batch_id', $this->batch1->id)
            ->first();
        $enrollment->update(['status' => 'inactive']);

        // Student with inactive enrollment cannot view test results
        $studentUser1 = User::where('email', 'student1@test.com')->first();
        $this->actingAs($studentUser1);
        $response = $this->get(route('test-results.student-result', [$this->test1, $this->attempt1]));
        $response->assertStatus(403);
    }

    /** @test */
    public function unauthorized_users_cannot_access_test_results()
    {
        // Create a user without any role
        $unauthorizedUser = User::factory()->create(['branch_id' => $this->branch1->id]);

        $this->actingAs($unauthorizedUser);
        
        // Cannot access test result overview
        $response1 = $this->get(route('test-results.show', $this->test1));
        $response1->assertStatus(403);

        // Cannot access individual student results
        $response2 = $this->get(route('test-results.student-result', [$this->test1, $this->attempt1]));
        $response2->assertStatus(403);

        // Cannot toggle visibility
        $response3 = $this->patch(route('test-results.toggle-visibility', $this->test1));
        $response3->assertStatus(403);
    }

    /** @test */
    public function test_result_policy_methods_work_correctly()
    {
        // Test viewResults policy method
        $this->assertTrue($this->owner->can('viewResults', $this->test1));
        $this->assertTrue($this->admin1->can('viewResults', $this->test1));
        $this->assertFalse($this->admin2->can('viewResults', $this->test1));
        $this->assertTrue($this->teacher1->can('viewResults', $this->test1));
        $this->assertFalse($this->teacher2->can('viewResults', $this->test1));

        // Test viewOwnResults policy method
        $studentUser1 = User::where('email', 'student1@test.com')->first();
        $studentUser2 = User::where('email', 'student2@test.com')->first();
        $this->assertTrue($studentUser1->can('viewOwnResults', $this->test1));
        $this->assertFalse($studentUser2->can('viewOwnResults', $this->test1));

        // Test grade policy method
        $this->assertTrue($this->owner->can('grade', $this->test1));
        $this->assertTrue($this->admin1->can('grade', $this->test1));
        $this->assertFalse($this->admin2->can('grade', $this->test1));
        $this->assertTrue($this->teacher1->can('grade', $this->test1));
        $this->assertFalse($this->teacher2->can('grade', $this->test1));

        // Test publish policy method
        $this->assertTrue($this->owner->can('publish', $this->test1));
        $this->assertTrue($this->admin1->can('publish', $this->test1));
        $this->assertFalse($this->admin2->can('publish', $this->test1));
        $this->assertTrue($this->teacher1->can('publish', $this->test1));
        $this->assertFalse($this->teacher2->can('publish', $this->test1));
    }
}