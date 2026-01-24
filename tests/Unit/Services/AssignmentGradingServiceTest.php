<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\AssignmentGradingService;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use App\Events\AssignmentGraded;
use App\Notifications\AssignmentGraded as AssignmentGradedNotification;

class AssignmentGradingServiceTest extends TestCase
{
    use RefreshDatabase;

    private AssignmentGradingService $service;
    private User $teacher;
    private User $studentUser;
    private Student $student;
    private Batch $batch;
    private Assignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->service = new AssignmentGradingService();
        
        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'teacher']);
        \Spatie\Permission\Models\Role::create(['name' => 'student']);
        
        // Create branch
        $branch = Branch::factory()->create();
        
        // Create teacher
        $this->teacher = User::factory()->create(['branch_id' => $branch->id]);
        $this->teacher->assignRole('teacher');
        
        // Create student user and record
        $this->studentUser = User::factory()->create(['branch_id' => $branch->id]);
        $this->studentUser->assignRole('student');
        
        $this->student = Student::factory()->create([
            'email' => $this->studentUser->email,
            'branch_id' => $branch->id
        ]);
        
        // Create batch
        $this->batch = Batch::factory()->create([
            'teacher_id' => $this->teacher->id,
            'branch_id' => $branch->id
        ]);
        
        // Create assignment
        $this->assignment = Assignment::factory()->create([
            'teacher_id' => $this->teacher->id,
            'batch_id' => $this->batch->id,
            'title' => 'Test Assignment',
            'max_marks' => 100
        ]);
    }

    /** @test */
    public function it_can_get_assignments_for_grading()
    {
        // Create assignment submission
        AssignmentSubmission::factory()->create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'grade' => null
        ]);

        $assignments = $this->service->getAssignmentsForGrading($this->teacher);

        $this->assertCount(1, $assignments);
        $this->assertEquals($this->assignment->id, $assignments->first()->id);
        $this->assertObjectHasProperty('grading_stats', $assignments->first());
        $this->assertObjectHasProperty('needs_grading', $assignments->first());
    }

    /** @test */
    public function it_can_update_grades_successfully()
    {
        $submission = AssignmentSubmission::factory()->create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'grade' => null
        ]);

        Event::fake();
        
        $grades = [
            $submission->id => [
                'grade' => 85,
                'feedback' => 'Good work!'
            ]
        ];

        $result = $this->service->updateGrades($this->assignment, $grades);

        $this->assertTrue($result);
        
        $submission->refresh();
        $this->assertEquals(85, $submission->grade);
        $this->assertEquals('Good work!', $submission->feedback);
        $this->assertNotNull($submission->graded_at);

        Event::assertDispatched(AssignmentGraded::class);
    }

    /** @test */
    public function it_validates_grade_data_correctly()
    {
        $submission = AssignmentSubmission::factory()->create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'grade' => null
        ]);

        // Test invalid grade (exceeds max marks)
        $grades = [
            $submission->id => [
                'grade' => 150, // Exceeds max_marks of 100
                'feedback' => 'Test feedback'
            ]
        ];

        $this->expectException(\InvalidArgumentException::class);
        $this->service->updateGrades($this->assignment, $grades);
    }

    /** @test */
    public function it_can_notify_students_about_grades()
    {
        Notification::fake();
        
        $submission = AssignmentSubmission::factory()->create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'grade' => 85,
            'graded_at' => now()
        ]);

        $this->service->notifyStudents($this->assignment);

        Notification::assertSentTo(
            $this->studentUser,
            AssignmentGradedNotification::class
        );
    }

    /** @test */
    public function it_calculates_grading_statistics_correctly()
    {
        // Create multiple submissions with different grades
        AssignmentSubmission::factory()->create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'grade' => 85
        ]);

        $student2 = Student::factory()->create(['branch_id' => $this->batch->branch_id]);
        AssignmentSubmission::factory()->create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $student2->id,
            'grade' => 92
        ]);

        $student3 = Student::factory()->create(['branch_id' => $this->batch->branch_id]);
        AssignmentSubmission::factory()->create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $student3->id,
            'grade' => null // Ungraded
        ]);

        $stats = $this->service->getGradingStatistics($this->assignment);

        $this->assertEquals(3, $stats['total_submissions']);
        $this->assertEquals(2, $stats['graded_submissions']);
        $this->assertEquals(1, $stats['pending_submissions']);
        $this->assertEquals(88.5, $stats['average_grade']); // (85 + 92) / 2
        $this->assertArrayHasKey('grade_distribution', $stats);
    }

    /** @test */
    public function it_can_bulk_grade_assignments()
    {
        Event::fake();
        
        $submission1 = AssignmentSubmission::factory()->create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'grade' => null
        ]);

        $student2 = Student::factory()->create(['branch_id' => $this->batch->branch_id]);
        $submission2 = AssignmentSubmission::factory()->create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $student2->id,
            'grade' => null
        ]);

        $submissionIds = [$submission1->id, $submission2->id];
        $gradeData = [
            'grade' => 80,
            'feedback' => 'Bulk graded - good effort'
        ];

        $result = $this->service->bulkGrade($this->assignment, $submissionIds, $gradeData);

        $this->assertTrue($result);
        
        $submission1->refresh();
        $submission2->refresh();
        
        $this->assertEquals(80, $submission1->grade);
        $this->assertEquals(80, $submission2->grade);
        $this->assertEquals('Bulk graded - good effort', $submission1->feedback);
        $this->assertEquals('Bulk graded - good effort', $submission2->feedback);

        Event::assertDispatched(AssignmentGraded::class);
    }

    /** @test */
    public function it_can_get_pending_assignments()
    {
        // Create assignment with ungraded submission
        AssignmentSubmission::factory()->create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'grade' => null
        ]);

        // Create another assignment with all graded submissions
        $assignment2 = Assignment::factory()->create([
            'teacher_id' => $this->teacher->id,
            'batch_id' => $this->batch->id
        ]);
        
        AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment2->id,
            'student_id' => $this->student->id,
            'grade' => 90
        ]);

        $pendingAssignments = $this->service->getPendingAssignments($this->teacher);

        $this->assertCount(1, $pendingAssignments);
        $this->assertEquals($this->assignment->id, $pendingAssignments->first()->id);
    }

    /** @test */
    public function it_can_export_grades()
    {
        $submission = AssignmentSubmission::factory()->create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'grade' => 85,
            'feedback' => 'Great work!',
            'graded_at' => now()
        ]);

        $exportData = $this->service->exportGrades($this->assignment, 'csv');

        $this->assertArrayHasKey('assignment', $exportData);
        $this->assertArrayHasKey('submissions', $exportData);
        $this->assertArrayHasKey('statistics', $exportData);
        
        $this->assertEquals($this->assignment->title, $exportData['assignment']['title']);
        $this->assertCount(1, $exportData['submissions']);
        $this->assertEquals(85, $exportData['submissions'][0]['grade']);
    }

    /** @test */
    public function it_handles_invalid_submission_ids_gracefully()
    {
        $grades = [
            999 => [ // Non-existent submission ID
                'grade' => 85,
                'feedback' => 'Test feedback'
            ]
        ];

        $result = $this->service->updateGrades($this->assignment, $grades);

        // Should return true even if no valid submissions were updated
        $this->assertTrue($result);
    }

    /** @test */
    public function it_enriches_assignments_with_grading_stats()
    {
        AssignmentSubmission::factory()->create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'grade' => 85
        ]);

        $assignments = $this->service->getAssignmentsForGrading($this->teacher);
        $assignment = $assignments->first();

        $this->assertObjectHasProperty('grading_stats', $assignment);
        $this->assertObjectHasProperty('needs_grading', $assignment);
        $this->assertObjectHasProperty('grading_progress', $assignment);
        
        $this->assertIsArray($assignment->grading_stats);
        $this->assertIsBool($assignment->needs_grading);
        $this->assertIsNumeric($assignment->grading_progress);
    }
}