<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Test;
use App\Models\TestQuestion;
use App\Models\Batch;
use App\Models\User;
use Carbon\Carbon;

class TestSystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get a teacher and batch
        $teacher = User::whereHas('roles', function($query) {
            $query->where('name', 'teacher');
        })->first() ?? User::first();
        
        $batch = Batch::where('status', 'active')->first();

        if (!$teacher || !$batch) {
            $this->command->info('Skipping test seeder - no teacher or active batch found');
            return;
        }

        // Create sample tests with the new enhanced structure
        $tests = [
            [
                'title' => 'Mathematics Quiz - Algebra Basics',
                'description' => 'A comprehensive quiz covering basic algebra concepts including linear equations, quadratic equations, and factorization.',
                'instructions' => 'Read each question carefully. For multiple choice questions, select only one answer. Show your work for calculation problems.',
                'duration_minutes' => 45,
                'passing_marks' => 12,
                'max_attempts' => 2,
                'show_results_immediately' => true,
                'randomize_questions' => false,
                'start_time' => Carbon::now()->addHours(1),
                'end_time' => Carbon::now()->addHours(4),
                'questions' => [
                    [
                        'question' => 'What is the value of x in the equation 2x + 5 = 15?',
                        'type' => 'mcq',
                        'options' => ['5', '10', '7.5', '2.5'],
                        'correct_answers' => [0], // Index of correct option
                        'explanation' => '2x + 5 = 15, so 2x = 10, therefore x = 5',
                        'marks' => 2
                    ],
                    [
                        'question' => 'Solve for y: 3y - 7 = 14',
                        'type' => 'short_answer',
                        'correct_answers' => ['7', '7.0'],
                        'explanation' => '3y - 7 = 14, so 3y = 21, therefore y = 7',
                        'marks' => 3
                    ],
                    [
                        'question' => 'Is the equation x² - 4 = 0 a quadratic equation?',
                        'type' => 'true_false',
                        'correct_answers' => ['true'],
                        'explanation' => 'Yes, because it has x² as the highest power term',
                        'marks' => 1
                    ],
                    [
                        'question' => 'Factor the expression: x² - 9',
                        'type' => 'fill_blank',
                        'correct_answers' => ['(x+3)(x-3)', '(x-3)(x+3)'],
                        'explanation' => 'This is a difference of squares: a² - b² = (a+b)(a-b)',
                        'marks' => 3
                    ],
                    [
                        'question' => 'Which of the following is the correct quadratic formula?',
                        'type' => 'mcq',
                        'options' => [
                            'x = (-b ± √(b²-4ac)) / 2a',
                            'x = (-b ± √(b²+4ac)) / 2a',
                            'x = (b ± √(b²-4ac)) / 2a',
                            'x = (-b ± √(b²-4ac)) / a'
                        ],
                        'correct_answers' => [0],
                        'explanation' => 'The standard quadratic formula for ax² + bx + c = 0',
                        'marks' => 2
                    ],
                    [
                        'question' => 'Explain the difference between a linear equation and a quadratic equation. Provide examples of each.',
                        'type' => 'essay',
                        'correct_answers' => [''], // Will be graded manually
                        'explanation' => 'Linear equations have degree 1, quadratic equations have degree 2',
                        'marks' => 9
                    ]
                ]
            ],
            [
                'title' => 'Physics Midterm - Motion and Forces',
                'description' => 'Comprehensive test covering Newton\'s laws of motion, velocity, acceleration, and force calculations.',
                'instructions' => 'This is a timed test. Use proper units in your calculations. Partial credit will be given for showing work.',
                'duration_minutes' => 90,
                'passing_marks' => 30,
                'max_attempts' => 1,
                'show_results_immediately' => false,
                'randomize_questions' => true,
                'start_time' => Carbon::now()->addDays(1),
                'end_time' => Carbon::now()->addDays(1)->addHours(3),
                'questions' => [
                    [
                        'question' => 'What is Newton\'s first law of motion?',
                        'type' => 'mcq',
                        'options' => [
                            'An object at rest stays at rest unless acted upon by a force',
                            'Force equals mass times acceleration',
                            'For every action there is an equal and opposite reaction',
                            'Energy cannot be created or destroyed'
                        ],
                        'correct_answers' => [0],
                        'explanation' => 'Also known as the law of inertia',
                        'marks' => 3
                    ],
                    [
                        'question' => 'Calculate the acceleration of an object with mass 10kg when a force of 50N is applied. (Answer in m/s²)',
                        'type' => 'short_answer',
                        'correct_answers' => ['5', '5.0', '5 m/s²', '5.0 m/s²'],
                        'explanation' => 'Using F = ma, a = F/m = 50/10 = 5 m/s²',
                        'marks' => 5
                    ],
                    [
                        'question' => 'Is velocity a vector quantity?',
                        'type' => 'true_false',
                        'correct_answers' => ['true'],
                        'explanation' => 'Velocity has both magnitude and direction',
                        'marks' => 2
                    ],
                    [
                        'question' => 'Which of the following is NOT a contact force?',
                        'type' => 'mcq',
                        'options' => ['Friction', 'Normal force', 'Gravitational force', 'Tension'],
                        'correct_answers' => [2],
                        'explanation' => 'Gravitational force acts at a distance',
                        'marks' => 3
                    ],
                    [
                        'question' => 'Explain Newton\'s second law of motion and provide a real-world example demonstrating this law.',
                        'type' => 'essay',
                        'correct_answers' => [''],
                        'explanation' => 'F = ma - force is proportional to mass and acceleration',
                        'marks' => 15
                    ],
                    [
                        'question' => 'A car accelerates from 0 to 60 km/h in 10 seconds. Calculate its acceleration in m/s².',
                        'type' => 'short_answer',
                        'correct_answers' => ['1.67', '1.667', '5/3'],
                        'explanation' => 'Convert 60 km/h to m/s = 16.67 m/s, then a = v/t = 16.67/10 = 1.67 m/s²',
                        'marks' => 7
                    ],
                    [
                        'question' => 'Describe the relationship between force, mass, and acceleration. Include the mathematical formula and explain what happens when each variable changes.',
                        'type' => 'essay',
                        'correct_answers' => [''],
                        'explanation' => 'Newton\'s second law: F = ma',
                        'marks' => 15
                    ]
                ]
            ],
            [
                'title' => 'English Grammar Assessment',
                'description' => 'Test covering parts of speech, sentence structure, and grammar rules.',
                'instructions' => 'Choose the best answer for multiple choice questions. Write complete sentences where required.',
                'duration_minutes' => 60,
                'passing_marks' => 18,
                'max_attempts' => 3,
                'show_results_immediately' => true,
                'randomize_questions' => false,
                'start_time' => Carbon::now()->subHours(3), // Past test
                'end_time' => Carbon::now()->subHours(1),
                'questions' => [
                    [
                        'question' => 'Which of the following is a proper noun?',
                        'type' => 'mcq',
                        'options' => ['city', 'London', 'building', 'person'],
                        'correct_answers' => [1],
                        'explanation' => 'London is a specific place name',
                        'marks' => 2
                    ],
                    [
                        'question' => 'What is the past tense of "go"?',
                        'type' => 'fill_blank',
                        'correct_answers' => ['went'],
                        'explanation' => 'Irregular verb: go → went → gone',
                        'marks' => 1
                    ],
                    [
                        'question' => 'Is "quickly" an adverb?',
                        'type' => 'true_false',
                        'correct_answers' => ['true'],
                        'explanation' => 'Adverbs often end in -ly and modify verbs',
                        'marks' => 1
                    ],
                    [
                        'question' => 'Identify the subject in the sentence: "The cat sat on the mat."',
                        'type' => 'short_answer',
                        'correct_answers' => ['cat', 'the cat'],
                        'explanation' => 'The subject is who or what the sentence is about',
                        'marks' => 2
                    ],
                    [
                        'question' => 'Which sentence is grammatically correct?',
                        'type' => 'mcq',
                        'options' => [
                            'She don\'t like apples',
                            'She doesn\'t like apples',
                            'She not like apples',
                            'She no like apples'
                        ],
                        'correct_answers' => [1],
                        'explanation' => 'Third person singular uses "doesn\'t"',
                        'marks' => 2
                    ],
                    [
                        'question' => 'Write a paragraph (5-7 sentences) explaining the difference between active and passive voice. Include one example of each.',
                        'type' => 'essay',
                        'correct_answers' => [''],
                        'explanation' => 'Active voice: subject performs action. Passive voice: subject receives action',
                        'marks' => 22
                    ]
                ]
            ]
        ];

        foreach ($tests as $testData) {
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
                'status' => 'published',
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
        }

        $this->command->info('Enhanced test system seeded successfully!');
        $this->command->info('Created ' . count($tests) . ' comprehensive tests with questions');
        $this->command->info('Tests include: Active quiz, Upcoming midterm, Past grammar test');
    }
}