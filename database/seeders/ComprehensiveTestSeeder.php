<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Test;
use App\Models\TestQuestion;
use App\Models\TestAttempt;
use App\Models\Batch;
use App\Models\User;
use App\Models\Student;
use Carbon\Carbon;

class ComprehensiveTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get teachers and batches
        $teachers = User::whereHas('roles', function($query) {
            $query->where('name', 'teacher');
        })->get();
        
        $batches = Batch::where('status', 'active')->get();
        $students = Student::where('status', 'active')->get();

        if ($teachers->isEmpty() || $batches->isEmpty()) {
            $this->command->info('Skipping test seeder - no teachers or active batches found');
            return;
        }

        $testsCreated = 0;

        // Test scenarios with different statuses and timings
        $testScenarios = [
            // UPCOMING TESTS (Students can see but not take yet)
            [
                'title' => 'Mathematics Final Exam - Calculus',
                'description' => 'Comprehensive final examination covering differential and integral calculus, limits, and applications.',
                'instructions' => 'This is a proctored exam. You will have 2 hours to complete all questions. Calculators are allowed for computational problems only. Show all work for partial credit.',
                'duration_minutes' => 120,
                'passing_marks' => 60,
                'max_attempts' => 1,
                'show_results_immediately' => false,
                'randomize_questions' => true,
                'start_time' => Carbon::now()->addDays(3),
                'end_time' => Carbon::now()->addDays(3)->addHours(3),
                'status' => 'published',
                'scenario' => 'upcoming',
                'questions' => [
                    [
                        'question' => 'Find the derivative of f(x) = 3x³ - 2x² + 5x - 1',
                        'type' => 'short_answer',
                        'correct_answers' => ['9x² - 4x + 5', '9x^2 - 4x + 5'],
                        'explanation' => 'Using power rule: d/dx(ax^n) = nax^(n-1)',
                        'marks' => 5
                    ],
                    [
                        'question' => 'Evaluate the integral ∫(2x + 3)dx',
                        'type' => 'short_answer',
                        'correct_answers' => ['x² + 3x + C', 'x^2 + 3x + C'],
                        'explanation' => 'Using basic integration rules',
                        'marks' => 5
                    ],
                    [
                        'question' => 'What is the limit of (sin x)/x as x approaches 0?',
                        'type' => 'mcq',
                        'options' => ['0', '1', '∞', 'undefined'],
                        'correct_answers' => [1],
                        'explanation' => 'This is a standard limit equal to 1',
                        'marks' => 4
                    ],
                    [
                        'question' => 'Find the area under the curve y = x² from x = 0 to x = 2',
                        'type' => 'short_answer',
                        'correct_answers' => ['8/3', '2.67', '2.667'],
                        'explanation' => '∫₀² x² dx = [x³/3]₀² = 8/3',
                        'marks' => 6
                    ]
                ]
            ],

            // ACTIVE TEST (Students can take now)
            [
                'title' => 'Physics Quiz - Mechanics',
                'description' => 'Quick assessment on Newton\'s laws, motion, and force calculations.',
                'instructions' => 'You have 45 minutes to complete this quiz. Read each question carefully. For calculation problems, include units in your final answer.',
                'duration_minutes' => 45,
                'passing_marks' => 15,
                'max_attempts' => 2,
                'show_results_immediately' => true,
                'randomize_questions' => false,
                'start_time' => Carbon::now()->subHours(1),
                'end_time' => Carbon::now()->addHours(2),
                'status' => 'published',
                'scenario' => 'active',
                'questions' => [
                    [
                        'question' => 'A car accelerates from rest to 30 m/s in 10 seconds. What is its acceleration?',
                        'type' => 'short_answer',
                        'correct_answers' => ['3', '3.0', '3 m/s²', '3.0 m/s²'],
                        'explanation' => 'a = (v - u)/t = (30 - 0)/10 = 3 m/s²',
                        'marks' => 4
                    ],
                    [
                        'question' => 'Which of Newton\'s laws explains why you feel pushed back in your seat when a car accelerates?',
                        'type' => 'mcq',
                        'options' => ['First Law (Inertia)', 'Second Law (F=ma)', 'Third Law (Action-Reaction)', 'Law of Gravitation'],
                        'correct_answers' => [0],
                        'explanation' => 'Your body tends to remain at rest due to inertia',
                        'marks' => 3
                    ],
                    [
                        'question' => 'Is momentum a vector quantity?',
                        'type' => 'true_false',
                        'correct_answers' => ['true'],
                        'explanation' => 'Momentum has both magnitude and direction',
                        'marks' => 2
                    ],
                    [
                        'question' => 'Calculate the force needed to accelerate a 5 kg object at 2 m/s²',
                        'type' => 'short_answer',
                        'correct_answers' => ['10', '10.0', '10 N', '10.0 N'],
                        'explanation' => 'F = ma = 5 × 2 = 10 N',
                        'marks' => 3
                    ],
                    [
                        'question' => 'A ball is thrown upward. At the highest point of its trajectory, what is its velocity?',
                        'type' => 'short_answer',
                        'correct_answers' => ['0', '0.0', '0 m/s', '0.0 m/s'],
                        'explanation' => 'At the highest point, velocity is zero before changing direction',
                        'marks' => 3
                    ]
                ]
            ],

            // COMPLETED TEST (Past test with results)
            [
                'title' => 'English Literature - Poetry Analysis',
                'description' => 'Analysis of romantic poetry focusing on themes, literary devices, and historical context.',
                'instructions' => 'Answer all questions thoroughly. For essay questions, provide specific examples from the poems studied. Minimum word count applies to essay responses.',
                'duration_minutes' => 90,
                'passing_marks' => 25,
                'max_attempts' => 1,
                'show_results_immediately' => true,
                'randomize_questions' => false,
                'start_time' => Carbon::now()->subDays(5),
                'end_time' => Carbon::now()->subDays(5)->addHours(2),
                'status' => 'completed',
                'scenario' => 'completed',
                'questions' => [
                    [
                        'question' => 'Who wrote "She Walks in Beauty"?',
                        'type' => 'mcq',
                        'options' => ['William Wordsworth', 'Lord Byron', 'Samuel Coleridge', 'Percy Shelley'],
                        'correct_answers' => [1],
                        'explanation' => 'Lord Byron wrote this famous romantic poem',
                        'marks' => 2
                    ],
                    [
                        'question' => 'What is the main theme of Wordsworth\'s "I Wandered Lonely as a Cloud"?',
                        'type' => 'short_answer',
                        'correct_answers' => ['nature', 'memory', 'solitude', 'beauty of nature'],
                        'explanation' => 'The poem celebrates the beauty of nature and its lasting impact on memory',
                        'marks' => 4
                    ],
                    [
                        'question' => 'Identify and explain two literary devices used in "The Rime of the Ancient Mariner". Provide specific examples from the text.',
                        'type' => 'essay',
                        'correct_answers' => [''],
                        'explanation' => 'Common devices include alliteration, symbolism, repetition, and supernatural elements',
                        'marks' => 15
                    ],
                    [
                        'question' => 'The Romantic period emphasized emotion over reason.',
                        'type' => 'true_false',
                        'correct_answers' => ['true'],
                        'explanation' => 'Romanticism was a reaction against the rationalism of the Enlightenment',
                        'marks' => 2
                    ]
                ]
            ],

            // PRACTICE TEST (Multiple attempts allowed)
            [
                'title' => 'Chemistry Practice Test - Organic Compounds',
                'description' => 'Practice test for upcoming organic chemistry exam. Take multiple times to improve your score.',
                'instructions' => 'This is a practice test. You can take it up to 5 times. Your highest score will be recorded. Use this to identify areas that need more study.',
                'duration_minutes' => 30,
                'passing_marks' => 12,
                'max_attempts' => 5,
                'show_results_immediately' => true,
                'randomize_questions' => true,
                'start_time' => Carbon::now()->subDays(10),
                'end_time' => Carbon::now()->addDays(10),
                'status' => 'published',
                'scenario' => 'practice',
                'questions' => [
                    [
                        'question' => 'What is the molecular formula for methane?',
                        'type' => 'short_answer',
                        'correct_answers' => ['CH4', 'CH₄'],
                        'explanation' => 'Methane is the simplest alkane with one carbon and four hydrogens',
                        'marks' => 2
                    ],
                    [
                        'question' => 'Which functional group is present in alcohols?',
                        'type' => 'mcq',
                        'options' => ['-OH (hydroxyl)', '-COOH (carboxyl)', '-NH2 (amino)', '-CHO (aldehyde)'],
                        'correct_answers' => [0],
                        'explanation' => 'The hydroxyl group (-OH) characterizes alcohols',
                        'marks' => 3
                    ],
                    [
                        'question' => 'Benzene has a ring structure.',
                        'type' => 'true_false',
                        'correct_answers' => ['true'],
                        'explanation' => 'Benzene (C₆H₆) has a hexagonal ring structure',
                        'marks' => 2
                    ],
                    [
                        'question' => 'Name the process of converting alkenes to alkanes.',
                        'type' => 'short_answer',
                        'correct_answers' => ['hydrogenation', 'reduction'],
                        'explanation' => 'Hydrogenation adds hydrogen across the double bond',
                        'marks' => 3
                    ]
                ]
            ],

            // TIMED CHALLENGE TEST (Short duration, high pressure)
            [
                'title' => 'Speed Math Challenge',
                'description' => 'Quick-fire mathematics problems testing mental calculation and problem-solving speed.',
                'instructions' => 'You have only 15 minutes! Work quickly but accurately. No calculators allowed. This tests your mental math skills.',
                'duration_minutes' => 15,
                'passing_marks' => 8,
                'max_attempts' => 3,
                'show_results_immediately' => true,
                'randomize_questions' => true,
                'start_time' => Carbon::now()->addHours(2),
                'end_time' => Carbon::now()->addDays(1),
                'status' => 'published',
                'scenario' => 'challenge',
                'questions' => [
                    [
                        'question' => '47 + 38 = ?',
                        'type' => 'short_answer',
                        'correct_answers' => ['85'],
                        'explanation' => '47 + 38 = 85',
                        'marks' => 1
                    ],
                    [
                        'question' => '12 × 15 = ?',
                        'type' => 'short_answer',
                        'correct_answers' => ['180'],
                        'explanation' => '12 × 15 = 180',
                        'marks' => 2
                    ],
                    [
                        'question' => 'What is 25% of 80?',
                        'type' => 'short_answer',
                        'correct_answers' => ['20'],
                        'explanation' => '25% of 80 = 0.25 × 80 = 20',
                        'marks' => 2
                    ],
                    [
                        'question' => 'If x + 7 = 15, then x = ?',
                        'type' => 'short_answer',
                        'correct_answers' => ['8'],
                        'explanation' => 'x = 15 - 7 = 8',
                        'marks' => 2
                    ],
                    [
                        'question' => 'What is the square root of 144?',
                        'type' => 'short_answer',
                        'correct_answers' => ['12'],
                        'explanation' => '√144 = 12',
                        'marks' => 2
                    ],
                    [
                        'question' => '7² = ?',
                        'type' => 'short_answer',
                        'correct_answers' => ['49'],
                        'explanation' => '7² = 7 × 7 = 49',
                        'marks' => 1
                    ]
                ]
            ]
        ];

        foreach ($batches as $batch) {
            $teacher = $teachers->random();
            
            // Create 2-3 tests per batch from different scenarios
            $testsForBatch = collect($testScenarios)->random(rand(2, 3));
            
            foreach ($testsForBatch as $testData) {
                // Calculate total marks from questions
                $totalMarks = collect($testData['questions'])->sum('marks');
                
                // Create the test
                $test = Test::create([
                    'batch_id' => $batch->id,
                    'teacher_id' => $teacher->id,
                    'title' => $testData['title'],
                    'description' => $testData['description'],
                    'instructions' => $testData['instructions'],
                    'start_time' => $testData['start_time'],
                    'end_time' => $testData['end_time'],
                    'duration_minutes' => $testData['duration_minutes'],
                    'total_marks' => $totalMarks,
                    'passing_marks' => $testData['passing_marks'],
                    'max_attempts' => $testData['max_attempts'],
                    'show_results_immediately' => $testData['show_results_immediately'],
                    'randomize_questions' => $testData['randomize_questions'],
                    'type' => 'online',
                    'status' => $testData['status'],
                ]);

                // Create test questions
                foreach ($testData['questions'] as $index => $questionData) {
                    TestQuestion::create([
                        'test_id' => $test->id,
                        'question' => $questionData['question'],
                        'type' => $questionData['type'],
                        'options' => $questionData['options'] ?? null,
                        'correct_answers' => $questionData['correct_answers'],
                        'explanation' => $questionData['explanation'] ?? null,
                        'marks' => $questionData['marks'],
                        'order_index' => $index + 1,
                        'is_required' => true,
                    ]);
                }

                // Create sample test attempts for completed tests
                if ($testData['scenario'] === 'completed') {
                    $batchStudents = $batch->students()->wherePivot('status', 'active')->get();
                    
                    foreach ($batchStudents->take(rand(2, 4)) as $student) {
                        $attemptScore = rand($testData['passing_marks'] - 5, $totalMarks);
                        $attemptScore = max(0, min($attemptScore, $totalMarks));
                        
                        TestAttempt::create([
                            'test_id' => $test->id,
                            'student_id' => $student->id,
                            'started_at' => $testData['start_time']->copy()->addMinutes(rand(5, 30)),
                            'submitted_at' => $testData['start_time']->copy()->addMinutes(rand(45, 85)),
                            'marks_obtained' => $attemptScore,
                            'time_taken_minutes' => rand(30, $testData['duration_minutes']),
                            'status' => 'submitted',
                            'answers' => $this->generateSampleAnswers($testData['questions']),
                        ]);
                    }
                }

                $testsCreated++;
            }
        }

        $this->command->info("✓ Comprehensive test seeding completed successfully!");
        $this->command->info("✓ Created {$testsCreated} tests with various scenarios:");
        $this->command->info("  - Upcoming tests (students can see but not take yet)");
        $this->command->info("  - Active tests (students can take now)");
        $this->command->info("  - Completed tests (with sample results)");
        $this->command->info("  - Practice tests (multiple attempts allowed)");
        $this->command->info("  - Challenge tests (short duration, high pressure)");
    }

    private function generateSampleAnswers(array $questions): array
    {
        $answers = [];
        
        foreach ($questions as $index => $question) {
            $questionId = $index + 1;
            
            switch ($question['type']) {
                case 'mcq':
                    // Sometimes correct, sometimes wrong
                    if (rand(1, 100) <= 70) {
                        $answers[$questionId] = $question['correct_answers'][0];
                    } else {
                        $answers[$questionId] = rand(0, count($question['options']) - 1);
                    }
                    break;
                    
                case 'true_false':
                    if (rand(1, 100) <= 75) {
                        $answers[$questionId] = $question['correct_answers'][0];
                    } else {
                        $answers[$questionId] = $question['correct_answers'][0] === 'true' ? 'false' : 'true';
                    }
                    break;
                    
                case 'short_answer':
                case 'fill_blank':
                    if (rand(1, 100) <= 65) {
                        $answers[$questionId] = $question['correct_answers'][0];
                    } else {
                        $answers[$questionId] = 'incorrect answer';
                    }
                    break;
                    
                case 'essay':
                    $answers[$questionId] = 'Sample essay response for question ' . $questionId;
                    break;
            }
        }
        
        return $answers;
    }
}