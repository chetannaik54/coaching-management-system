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
use App\Models\TestQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

/**
 * Test Result Visibility Restrictions Tests
 * 
 * Tests result visibility controls and restrictions based on test settings
 * Requirements: 9.3
 */
class TestResultVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected $branch;
    protected $admin, $teacher, $student;
    protected $batch;
    protected $immediateResultsTest, $hiddenResultsTest, $manualGradingTest;
    protected $studentUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'teacher']);
        Role::create(['name' => 'student']);

        // Create branch
        $this->branch = Branch::factory()->create();

        // Create users
        $this->admin = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->admin->assignRole('admin');

        $this->teacher = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->teacher->assignRole('teacher');

        $this->student = Student::factory()->create(['branch_id' => $this->branch->id]);
        $this->studentUser = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->studentUser->assignRole('student');
        $this->studentUser->student()->associate($this->student);
        $this->studentUser->save();

        // Create batch
        $this->batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher->id,
        ]);

        // Enroll student
        Enrollment::create([
            'student_id' => $this->student->id,
            'batch_id' => $this->batch->id,
            'status' => 'active',
        ]);

        // Create tests with different visibility settings
        $this->immediateResultsTest = Test::factory()->create([
            'batch_id' => $this->batch->id,
            'teacher_id' => $this->teacher->id,
            'show_results_immediately' => true,
            'total_marks' => 100,
        ]);

        $this->hiddenResultsTest = Test::factory()->create([
            'batch_id' => $this->batch->id,
            'teacher_id' => $this->teacher->id,
            'show_results_immediately' => false,
            'total_marks' => 100,
        ]);

        $this->manualGradingTest = Test::factory()->create([
            'batch_id' => $this->batch->id,
            'teacher_id' => $this->teacher->id,
            'show_results_immediately' => true,
            'total_marks' => 100,
        ]);

        // Add questions to tests
        $this->addQuestionsToTest($this->immediateResultsTest, 'mcq');
        $this->addQuestionsToTest($this->hiddenResultsTest, 'mcq');
        $this->addQuestionsToTest($this->manualGradingTest, 'essay'); // Requires manual grading
    }

    private function addQuestionsToTest($test, $type)
    {
        TestQuestion::factory()->create([
            'test_id' => $test->id,
            'type' => $type,
            'marks' => 100,
            'question' => 'Sample question',
            'correct_answers' => $type === 'mcq' ? ['A'] : [],
            'options' => $type === 'mcq' ? ['A' => 'Option A', 'B' => 'Option B'] : null,
        ]);
    }

    /** @test */
    public function students_can_view_results_when_show_results_immediately_is_true()
    {
        // Create attempt for immediate results test
        $attempt = TestAttempt::factory()->create([
            'test_id' => $this->immediateResultsTest->id,
            'student_id' => $this->student->id,
            'status' => 'submitted',
            'marks_obtained' => 85,
        ]);

        $this->actingAs($this->studentUser);
        
        $response = $this->get(route('student.tests.result', [$this->immediateResultsTest, $attempt]));
        $response->assertStatus(200);
        $response->assertSee('Test Result');
        $response->assertSee('85'); // Should see the score
    }

    /** @test */
    public function students_see_pending_message_when_show_results_immediately_is_false()
    {
        // Create attempt for hidden results test
        $attempt = TestAttempt::factory()->create([
            'test_id' => $this->hiddenResultsTest->id,
            'student_id' => $this->student->id,
            'status' => 'submitted',
            'marks_obtained' => 75,
        ]);

        $this->actingAs($this->studentUser);
        
        $response = $this->get(route('student.tests.result', [$this->hiddenResultsTest, $attempt]));
        
        // Should redirect to pending result view or show pending message
        if ($response->status() === 200) {
            $response->assertSee('pending'); // Should see pending message
        } else {
            $response->assertRedirect(); // Or redirect to pending view
        }
    }

    /** @test */
    public function students_see_pending_message_when_manual_grading_is_required()
    {
        // Create attempt for manual grading test
        $attempt = TestAttempt::factory()->create([
            'test_id' => $this->manualGradingTest->id,
            'student_id' => $this->student->id,
            'status' => 'submitted',
            'marks_obtained' => null, // Not graded yet
            'auto_graded_marks' => 0,
            'manual_graded_marks' => null,
        ]);

        $this->actingAs($this->studentUser);
        
        $response = $this->get(route('student.tests.result', [$this->manualGradingTest, $attempt]));
        
        // Should show pending message since manual grading is required
        if ($response->status() === 200) {
            $response->assertSee('pending'); // Should see pending message
        } else {
            $response->assertRedirect(); // Or redirect to pending view
        }
    }

    /** @test */
    public function teachers_can_always_view_test_results_regardless_of_visibility_settings()
    {
        $attempt1 = TestAttempt::factory()->create([
            'test_id' => $this->immediateResultsTest->id,
            'student_id' => $this->student->id,
            'status' => 'submitted',
            'marks_obtained' => 85,
        ]);

        $attempt2 = TestAttempt::factory()->create([
            'test_id' => $this->hiddenResultsTest->id,
            'student_id' => $this->student->id,
            'status' => 'submitted',
            'marks_obtained' => 75,
        ]);

        $this->actingAs($this->teacher);

        // Teacher can view results for immediate results test
        $response1 = $this->get(route('teacher.tests.results', $this->immediateResultsTest));
        $response1->assertStatus(200);

        // Teacher can view results for hidden results test
        $response2 = $this->get(route('teacher.tests.results', $this->hiddenResultsTest));
        $response2->assertStatus(200);

        // Teacher can view individual student results
        $response3 = $this->get(route('test-results.student-result', [$this->immediateResultsTest, $attempt1]));
        $response3->assertStatus(200);

        $response4 = $this->get(route('test-results.student-result', [$this->hiddenResultsTest, $attempt2]));
        $response4->assertStatus(200);
    }

    /** @test */
    public function admins_can_always_view_test_results_regardless_of_visibility_settings()
    {
        $attempt1 = TestAttempt::factory()->create([
            'test_id' => $this->immediateResultsTest->id,
            'student_id' => $this->student->id,
            'status' => 'submitted',
            'marks_obtained' => 85,
        ]);

        $attempt2 = TestAttempt::factory()->create([
            'test_id' => $this->hiddenResultsTest->id,
            'student_id' => $this->student->id,
            'status' => 'submitted',
            'marks_obtained' => 75,
        ]);

        $this->actingAs($this->admin);

        // Admin can view results for immediate results test
        $response1 = $this->get(route('test-results.show', $this->immediateResultsTest));
        $response1->assertStatus(200);

        // Admin can view results for hidden results test
        $response2 = $this->get(route('test-results.show', $this->hiddenResultsTest));
        $response2->assertStatus(200);

        // Admin can view individual student results
        $response3 = $this->get(route('test-results.student-result', [$this->immediateResultsTest, $attempt1]));
        $response3->assertStatus(200);

        $response4 = $this->get(route('test-results.student-result', [$this->hiddenResultsTest, $attempt2]));
        $response4->assertStatus(200);
    }

    /** @test */
    public function toggling_result_visibility_affects_student_access()
    {
        $attempt = TestAttempt::factory()->create([
            'test_id' => $this->hiddenResultsTest->id,
            'student_id' => $this->student->id,
            'status' => 'submitted',
            'marks_obtained' => 75,
        ]);

        // Initially results are hidden
        $this->assertFalse($this->hiddenResultsTest->show_results_immediately);

        // Student should see pending message
        $this->actingAs($this->studentUser);
        $response1 = $this->get(route('student.tests.result', [$this->hiddenResultsTest, $attempt]));
        
        if ($response1->status() === 200) {
            $response1->assertSee('pending');
        }

        // Teacher toggles visibility
        $this->actingAs($this->teacher);
        $this->patch(route('test-results.toggle-visibility', $this->hiddenResultsTest));

        // Refresh test model
        $this->hiddenResultsTest->refresh();
        $this->assertTrue($this->hiddenResultsTest->show_results_immediately);

        // Now student should be able to see results
        $this->actingAs($this->studentUser);
        $response2 = $this->get(route('student.tests.result', [$this->hiddenResultsTest, $attempt]));
        $response2->assertStatus(200);
        $response2->assertSee('Test Result');
        $response2->assertSee('75'); // Should see the score
    }

    /** @test */
    public function bulk_publish_makes_results_visible_to_students()
    {
        $attempt1 = TestAttempt::factory()->create([
            'test_id' => $this->hiddenResultsTest->id,
            'student_id' => $this->student->id,
            'status' => 'submitted',
            'marks_obtained' => 75,
        ]);

        // Create another hidden test
        $hiddenTest2 = Test::factory()->create([
            'batch_id' => $this->batch->id,
            'teacher_id' => $this->teacher->id,
            'show_results_immediately' => false,
            'total_marks' => 100,
        ]);

        $attempt2 = TestAttempt::factory()->create([
            'test_id' => $hiddenTest2->id,
            'student_id' => $this->student->id,
            'status' => 'submitted',
            'marks_obtained' => 80,
        ]);

        // Initially both tests have hidden results
        $this->assertFalse($this->hiddenResultsTest->show_results_immediately);
        $this->assertFalse($hiddenTest2->show_results_immediately);

        // Admin bulk publishes results
        $this->actingAs($this->admin);
        $response = $this->post(route('test-results.bulk-publish'), [
            'test_ids' => [$this->hiddenResultsTest->id, $hiddenTest2->id]
        ]);
        $response->assertRedirect();

        // Both tests should now have visible results
        $this->hiddenResultsTest->refresh();
        $hiddenTest2->refresh();
        $this->assertTrue($this->hiddenResultsTest->show_results_immediately);
        $this->assertTrue($hiddenTest2->show_results_immediately);

        // Student should now be able to see both results
        $this->actingAs($this->studentUser);
        
        $response1 = $this->get(route('student.tests.result', [$this->hiddenResultsTest, $attempt1]));
        $response1->assertStatus(200);
        $response1->assertSee('75');

        $response2 = $this->get(route('student.tests.result', [$hiddenTest2, $attempt2]));
        $response2->assertStatus(200);
        $response2->assertSee('80');
    }

    /** @test */
    public function students_cannot_view_incomplete_test_attempts()
    {
        // Create incomplete attempt
        $incompleteAttempt = TestAttempt::factory()->create([
            'test_id' => $this->immediateResultsTest->id,
            'student_id' => $this->student->id,
            'status' => 'in_progress',
            'marks_obtained' => null,
        ]);

        $this->actingAs($this->studentUser);
        
        $response = $this->get(route('student.tests.result', [$this->immediateResultsTest, $incompleteAttempt]));
        
        // Should redirect back to test taking page
        $response->assertRedirect();
    }

    /** @test */
    public function result_visibility_respects_manual_grading_completion()
    {
        $attempt = TestAttempt::factory()->create([
            'test_id' => $this->manualGradingTest->id,
            'student_id' => $this->student->id,
            'status' => 'submitted',
            'marks_obtained' => null,
            'auto_graded_marks' => 0,
            'manual_graded_marks' => null,
        ]);

        $this->actingAs($this->studentUser);

        // Before manual grading - should show pending
        $response1 = $this->get(route('student.tests.result', [$this->manualGradingTest, $attempt]));
        if ($response1->status() === 200) {
            $response1->assertSee('pending');
        }

        // Teacher completes manual grading
        $attempt->update([
            'manual_graded_marks' => 80,
            'marks_obtained' => 80,
        ]);

        // After manual grading - should show results
        $response2 = $this->get(route('student.tests.result', [$this->manualGradingTest, $attempt]));
        $response2->assertStatus(200);
        $response2->assertSee('Test Result');
        $response2->assertSee('80');
    }

    /** @test */
    public function test_model_helper_methods_work_correctly()
    {
        $attempt = TestAttempt::factory()->create([
            'test_id' => $this->manualGradingTest->id,
            'student_id' => $this->student->id,
            'status' => 'submitted',
            'marks_obtained' => null,
            'auto_graded_marks' => 0,
            'manual_graded_marks' => null,
        ]);

        // Test needsManualGrading method
        $this->assertTrue($attempt->needsManualGrading());

        // Complete manual grading
        $attempt->update([
            'manual_graded_marks' => 80,
            'marks_obtained' => 80,
        ]);

        // Should no longer need manual grading
        $this->assertFalse($attempt->needsManualGrading());
    }
}