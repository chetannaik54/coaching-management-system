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

        // Comprehensive assignment data with detailed descriptions
        $assignmentData = [
            [
                'title' => 'Linear Algebra Problem Set',
                'description' => "Complete the following problems from Chapter 5: Linear Equations and Systems\n\n1. Solve the system of equations using substitution method\n2. Graph the linear inequalities\n3. Find the intersection points\n4. Word problems on linear applications\n\nSubmit your solutions with complete working steps. Show all algebraic manipulations clearly.",
                'max_marks' => 75,
                'days_from_now' => 7, // Due in 7 days - PENDING
            ],
            [
                'title' => 'English Essay: Climate Change Impact',
                'description' => "Write a 750-word argumentative essay on 'The Impact of Climate Change on Future Generations'.\n\nRequirements:\n- Clear thesis statement\n- At least 3 supporting arguments with evidence\n- Proper citations (APA format)\n- Conclusion with call to action\n- Grammar and spelling accuracy\n\nResources: Use at least 3 credible sources from scientific journals or reputable news outlets.",
                'max_marks' => 100,
                'days_from_now' => 5, // Due in 5 days - PENDING
            ],
            [
                'title' => 'Physics Lab Report: Pendulum Motion',
                'description' => "Document your findings from the Simple Pendulum experiment conducted in class.\n\nReport Structure:\n1. Objective and Hypothesis\n2. Materials and Methods\n3. Data Collection (include tables and graphs)\n4. Analysis and Calculations\n5. Sources of Error\n6. Conclusion\n\nInclude all raw data, calculations for period vs length relationship, and error analysis.",
                'max_marks' => 80,
                'days_from_now' => 10, // Due in 10 days - PENDING
            ],
            [
                'title' => 'History Research: Industrial Revolution',
                'description' => "Research and analyze the social impact of the Industrial Revolution on working-class families in 19th century Britain.\n\nDeliverables:\n- 5-page research paper\n- Bibliography with minimum 5 primary sources\n- Timeline of key events\n- Comparison chart: before vs after industrialization\n\nFocus on living conditions, child labor, and social reforms that emerged during this period.",
                'max_marks' => 90,
                'days_from_now' => 14, // Due in 14 days - PENDING
            ],
            [
                'title' => 'Programming Assignment: Sorting Algorithms',
                'description' => "Implement and compare three sorting algorithms: Bubble Sort, Quick Sort, and Merge Sort.\n\nRequirements:\n- Code in Python with proper documentation\n- Time complexity analysis for each algorithm\n- Performance comparison with different data sizes\n- Test cases with edge conditions\n- README file with instructions\n\nSubmit as a ZIP file with all source code and documentation.",
                'max_marks' => 85,
                'days_from_now' => 12, // Due in 12 days - PENDING
            ],
            [
                'title' => 'Chemistry Lab: Acid-Base Titration',
                'description' => "Complete the acid-base titration experiment and submit a comprehensive lab report.\n\nExperiment: Determine the concentration of unknown HCl solution using standardized NaOH.\n\nReport Requirements:\n- Pre-lab calculations\n- Procedure and observations\n- Data tables with all measurements\n- Calculations and error analysis\n- Post-lab questions (provided separately)\n\nDue date is firm - late submissions will lose 10% per day.",
                'max_marks' => 70,
                'days_from_now' => 3, // Due in 3 days - URGENT PENDING
            ],
            [
                'title' => 'Literature Analysis: Shakespeare\'s Hamlet',
                'description' => "Analyze the theme of revenge in Shakespeare's Hamlet.\n\nEssay Requirements:\n- 1000-1200 words\n- Focus on at least 3 characters seeking revenge\n- Use specific quotes with act/scene citations\n- Discuss how revenge drives the plot\n- Modern relevance of the theme\n\nFormat: MLA style with Works Cited page. Submit both digital and printed copies.",
                'max_marks' => 95,
                'days_from_now' => 8, // Due in 8 days - PENDING
            ],
            [
                'title' => 'Biology Project: Ecosystem Study',
                'description' => "Choose a local ecosystem and conduct a detailed study of its biodiversity and environmental factors.\n\nProject Components:\n1. Field observation report (minimum 3 visits)\n2. Species identification with photographs\n3. Food web diagram\n4. Environmental impact assessment\n5. Conservation recommendations\n6. Presentation slides (15 minutes)\n\nThis is a major project worth significant marks. Start early and document your process.",
                'max_marks' => 120,
                'days_from_now' => 21, // Due in 21 days - PENDING
            ],
            [
                'title' => 'Mathematics: Calculus Applications',
                'description' => "Solve real-world problems using calculus concepts covered in Units 7-9.\n\nProblem Set Includes:\n- Optimization problems (business applications)\n- Related rates (physics applications)\n- Area under curves (engineering applications)\n- Volume of revolution problems\n\nShow all work including derivatives, integrals, and final answers with proper units.",
                'max_marks' => 85,
                'days_from_now' => 6, // Due in 6 days - PENDING
            ],
            [
                'title' => 'Computer Science: Database Design',
                'description' => "Design and implement a database system for a small library management system.\n\nDeliverables:\n- ER diagram with entities and relationships\n- Normalized database schema (3NF)\n- SQL scripts for table creation\n- Sample data insertion (minimum 50 records)\n- 10 complex queries demonstrating joins, aggregations\n- Brief documentation explaining design decisions\n\nUse MySQL or PostgreSQL. Submit SQL files and documentation.",
                'max_marks' => 100,
                'days_from_now' => 15, // Due in 15 days - PENDING
            ],
        ];

        $createdAssignments = 0;
        $pendingAssignments = 0;

        foreach ($batches as $batch) {
            // Create 4-6 assignments per batch, ensuring some are pending
            $assignmentCount = rand(4, 6);
            $assignmentsForBatch = collect($assignmentData)->random($assignmentCount);
            
            foreach ($assignmentsForBatch as $assignmentInfo) {
                $dueDate = Carbon::now()->addDays($assignmentInfo['days_from_now']);
                
                $assignment = Assignment::create([
                    'batch_id' => $batch->id,
                    'teacher_id' => $batch->teacher_id,
                    'title' => $assignmentInfo['title'],
                    'description' => $assignmentInfo['description'],
                    'due_date' => $dueDate,
                    'max_marks' => $assignmentInfo['max_marks'],
                    'status' => 'active',
                    'attachments' => $this->generateSampleAttachments($assignmentInfo['title']),
                ]);

                $createdAssignments++;

                // Get students enrolled in this batch
                $batchStudents = $batch->students()->wherePivot('status', 'active')->get();
                
                if ($batchStudents->isEmpty()) {
                    continue;
                }

                // For assignments due soon (within 7 days), create fewer submissions to show pending work
                if ($assignmentInfo['days_from_now'] <= 7) {
                    // Only 20-40% of students have submitted (showing many pending)
                    $submissionRate = rand(20, 40);
                    $pendingAssignments++;
                } else {
                    // For assignments due later, 50-70% have submitted
                    $submissionRate = rand(50, 70);
                }

                $studentsToSubmit = $batchStudents->random(
                    max(1, (int)($batchStudents->count() * $submissionRate / 100))
                );

                foreach ($studentsToSubmit as $student) {
                    // Submissions are typically made 1-3 days before due date
                    $submittedDaysFromDue = rand(-5, -1);
                    $submittedAt = $dueDate->copy()->addDays($submittedDaysFromDue);
                    
                    // Ensure submission is not in the future
                    if ($submittedAt->isFuture()) {
                        $submittedAt = Carbon::now()->subHours(rand(1, 48));
                    }

                    $submission = AssignmentSubmission::create([
                        'assignment_id' => $assignment->id,
                        'student_id' => $student->id,
                        'content' => $this->generateSubmissionContent($assignmentInfo['title']),
                        'attachments' => $this->generateSubmissionAttachments($assignmentInfo['title']),
                        'submitted_at' => $submittedAt,
                        'status' => 'submitted',
                    ]);

                    // Grade 60% of submitted assignments
                    if (rand(1, 100) <= 60) {
                        $marksObtained = rand(
                            (int)($assignment->max_marks * 0.6),
                            $assignment->max_marks
                        );

                        $submission->update([
                            'marks_obtained' => $marksObtained,
                            'feedback' => $this->getDetailedFeedback($marksObtained, $assignment->max_marks),
                            'graded_by' => $batch->teacher_id,
                            'graded_at' => $submittedAt->copy()->addHours(rand(24, 72)),
                            'status' => 'graded',
                        ]);
                    }
                }
            }
        }

        $this->command->info("✓ Assignment seeding completed successfully!");
        $this->command->info("✓ Created {$createdAssignments} assignments across all batches");
        $this->command->info("✓ {$pendingAssignments} assignments have many students yet to submit (due within 7 days)");
        $this->command->info("✓ Students can now access submission forms for pending assignments");
    }

    private function generateSubmissionContent(string $title): string
    {
        $contents = [
            'Linear Algebra Problem Set' => "I have completed all the problems from Chapter 5. Here are my solutions:\n\nProblem 1: Using substitution method...\nProblem 2: The graph shows the intersection at...\nProblem 3: The solution set is...\n\nAll working steps are shown in the attached document.",
            
            'English Essay: Climate Change Impact' => "Climate Change and Future Generations\n\nIntroduction:\nClimate change represents one of the most pressing challenges of our time...\n\nBody Paragraph 1: Rising sea levels will affect coastal communities...\nBody Paragraph 2: Extreme weather patterns are becoming more frequent...\nBody Paragraph 3: Economic implications for future generations...\n\nConclusion:\nImmediate action is required to mitigate these effects...",
            
            'Physics Lab Report: Pendulum Motion' => "Simple Pendulum Experiment Report\n\nObjective: To determine the relationship between pendulum length and period of oscillation.\n\nHypothesis: The period is proportional to the square root of the length.\n\nMaterials: String, metal bob, stopwatch, meter stick...\n\nData and Analysis:\nLength (cm) | Period (s)\n20 | 0.90\n40 | 1.27\n60 | 1.55\n\nThe results confirm our hypothesis...",
            
            'default' => "I have completed the assignment as per the requirements. Please find my detailed work in the attached files. I have followed all the guidelines provided and ensured that my submission meets the specified criteria."
        ];

        return $contents[$title] ?? $contents['default'];
    }

    private function generateSampleAttachments(string $title): array
    {
        $attachments = [
            'Linear Algebra Problem Set' => [
                ['name' => 'problem_set_instructions.pdf', 'path' => 'assignments/math_problems.pdf'],
                ['name' => 'formula_sheet.pdf', 'path' => 'assignments/formulas.pdf']
            ],
            'English Essay: Climate Change Impact' => [
                ['name' => 'essay_guidelines.pdf', 'path' => 'assignments/essay_guide.pdf'],
                ['name' => 'citation_examples.pdf', 'path' => 'assignments/citations.pdf']
            ],
            'Physics Lab Report: Pendulum Motion' => [
                ['name' => 'lab_manual.pdf', 'path' => 'assignments/lab_manual.pdf'],
                ['name' => 'data_sheet.xlsx', 'path' => 'assignments/data_template.xlsx']
            ],
        ];

        return $attachments[$title] ?? [];
    }

    private function generateSubmissionAttachments(string $title): array
    {
        $attachments = [
            'Linear Algebra Problem Set' => [
                ['name' => 'solutions.pdf', 'path' => 'submissions/math_solutions.pdf'],
                ['name' => 'graphs.png', 'path' => 'submissions/graphs.png']
            ],
            'English Essay: Climate Change Impact' => [
                ['name' => 'climate_essay.docx', 'path' => 'submissions/essay.docx']
            ],
            'Physics Lab Report: Pendulum Motion' => [
                ['name' => 'lab_report.pdf', 'path' => 'submissions/lab_report.pdf'],
                ['name' => 'data_analysis.xlsx', 'path' => 'submissions/data.xlsx']
            ],
        ];

        return $attachments[$title] ?? [
            ['name' => 'assignment_submission.pdf', 'path' => 'submissions/submission.pdf']
        ];
    }

    private function getDetailedFeedback(int $marksObtained, int $maxMarks): string
    {
        $percentage = ($marksObtained / $maxMarks) * 100;
        
        if ($percentage >= 90) {
            $feedbacks = [
                'Excellent work! Your understanding of the concepts is outstanding. Keep up this level of performance.',
                'Outstanding submission! Your analysis is thorough and well-presented. This demonstrates mastery of the subject.',
                'Exceptional quality work. Your attention to detail and clear explanations are commendable.',
            ];
        } elseif ($percentage >= 80) {
            $feedbacks = [
                'Very good work! You have shown a solid understanding of the material. Minor improvements in presentation would make it perfect.',
                'Good job! Your work demonstrates good comprehension. Consider reviewing the areas where you lost marks.',
                'Well done! This is quality work with room for small improvements in accuracy and detail.',
            ];
        } elseif ($percentage >= 70) {
            $feedbacks = [
                'Good effort! You understand the basic concepts well. Work on providing more detailed explanations.',
                'Satisfactory work. You\'re on the right track but need to pay more attention to accuracy and completeness.',
                'Good attempt! Review the feedback carefully and focus on the areas that need improvement.',
            ];
        } elseif ($percentage >= 60) {
            $feedbacks = [
                'Fair work. You understand some concepts but need to review the material more thoroughly.',
                'You\'re making progress but need to work harder on understanding the fundamental concepts.',
                'Acceptable work but there\'s significant room for improvement. Please see me during office hours.',
            ];
        } else {
            $feedbacks = [
                'This work needs significant improvement. Please review the material and consider additional practice.',
                'Below expectations. I recommend you attend extra help sessions and redo this assignment.',
                'Needs major improvement. Please schedule a meeting to discuss your understanding of the material.',
            ];
        }

        return $feedbacks[array_rand($feedbacks)];
    }
}
