<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Batch;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class AssignmentSeeder extends Seeder
{
    public function run(): void
    {
        // Get all active batches and students
        $batches = Batch::where('status', 'active')->get();
        $students = Student::where('status', 'active')->get();

        if ($batches->isEmpty() || $students->isEmpty()) {
            $this->command->info('No active batches or students found. Skipping assignment seeding.');
            return;
        }

        $assignmentTitles = [
            'Mathematics Problem Set',
            'English Essay Writing',
            'Science Lab Report',
            'History Research Project',
            'Programming Assignment',
            'Data Analysis Task',
            'Creative Writing Exercise',
            'Case Study Analysis',
            'Project Presentation',
            'Quiz Preparation',
        ];

        $descriptions = [
            'Complete the assigned problems from chapters 5-7. Show all working steps.',
            'Write a 500-word essay on the given topic. Follow APA format.',
            'Document your lab findings with observations and conclusions.',
            'Research and present findings on the assigned historical period.',
            'Implement the algorithm as per specifications provided in class.',
            'Analyze the dataset and create visualizations with insights.',
            'Write a creative piece (story, poem, or article) on any topic.',
            'Study the case and provide detailed analysis with recommendations.',
            'Prepare and deliver a 10-minute presentation on your project.',
            'Prepare for the upcoming quiz by reviewing all class materials.',
        ];

        foreach ($batches as $batch) {
            // Create 3-5 assignments per batch
            $assignmentCount = rand(3, 5);
            
            for ($i = 0; $i < $assignmentCount; $i++) {
                $daysFromNow = rand(-30, 30);
                $dueDate = Carbon::now()->addDays($daysFromNow);
                
                $assignment = Assignment::create([
                    'batch_id' => $batch->id,
                    'teacher_id' => $batch->teacher_id,
                    'title' => $assignmentTitles[array_rand($assignmentTitles)],
                    'description' => $descriptions[array_rand($descriptions)],
                    'due_date' => $dueDate,
                    'max_marks' => rand(50, 100),
                    'status' => $daysFromNow > 0 ? 'active' : 'completed',
                    'attachments' => [],
                ]);

                // Create submissions for 60-80% of students in the batch
                $batchStudents = $batch->students()->get();
                $submissionRate = rand(60, 80);
                $studentsToSubmit = $batchStudents->random(
                    max(1, (int)($batchStudents->count() * $submissionRate / 100))
                );

                foreach ($studentsToSubmit as $student) {
                    $submittedDaysFromDue = rand(-10, 5);
                    $submittedAt = $dueDate->copy()->addDays($submittedDaysFromDue);
                    $isLate = $submittedAt->isAfter($dueDate);

                    $submission = AssignmentSubmission::create([
                        'assignment_id' => $assignment->id,
                        'student_id' => $student->id,
                        'content' => 'Assignment submission content for ' . $assignment->title,
                        'attachments' => [],
                        'submitted_at' => $submittedAt,
                        'status' => $isLate ? 'late' : 'submitted',
                    ]);

                    // Grade 70% of submitted assignments
                    if (rand(1, 100) <= 70) {
                        $marksObtained = rand(
                            (int)($assignment->max_marks * 0.5),
                            $assignment->max_marks
                        );

                        $submission->update([
                            'marks_obtained' => $marksObtained,
                            'feedback' => 'Good work! ' . $this->getRandomFeedback(),
                            'graded_by' => $batch->teacher_id,
                            'graded_at' => now(),
                            'status' => 'graded',
                        ]);
                    }
                }
            }
        }

        $this->command->info('Assignment seeding completed successfully!');
    }

    private function getRandomFeedback(): string
    {
        $feedbacks = [
            'Well done! Keep up the excellent work.',
            'Good effort. Try to improve on the presentation.',
            'Satisfactory work. Review the concepts once more.',
            'Excellent understanding of the topic.',
            'Good attempt. Pay attention to details.',
            'Well structured and clearly explained.',
            'Needs more practice on this concept.',
            'Great job! This shows good comprehension.',
        ];

        return $feedbacks[array_rand($feedbacks)];
    }
}
