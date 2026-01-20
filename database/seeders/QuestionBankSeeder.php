<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\QuestionBank;
use App\Models\User;

class QuestionBankSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get a teacher user
        $teacher = User::where('role', 'teacher')->first() ?? User::first();

        if (!$teacher) {
            $this->command->info('No teacher found, skipping question bank seeder');
            return;
        }

        $questions = [
            // Mathematics Questions
            [
                'subject' => 'Mathematics',
                'topic' => 'Algebra',
                'question' => 'What is the value of x in the equation 2x + 5 = 15?',
                'type' => 'multiple_choice',
                'options' => ['5', '10', '7.5', '2.5'],
                'correct_answer' => '0',
                'marks' => 2,
                'difficulty_level' => 'easy',
                'explanation' => 'Subtract 5 from both sides: 2x = 10, then divide by 2: x = 5'
            ],
            [
                'subject' => 'Mathematics',
                'topic' => 'Algebra',
                'question' => 'Solve for y: 3y - 7 = 14',
                'type' => 'short_answer',
                'correct_answer' => '7',
                'marks' => 2,
                'difficulty_level' => 'easy',
                'explanation' => 'Add 7 to both sides: 3y = 21, then divide by 3: y = 7'
            ],
            [
                'subject' => 'Mathematics',
                'topic' => 'Quadratic Equations',
                'question' => 'Is the equation x² - 4 = 0 a quadratic equation?',
                'type' => 'true_false',
                'correct_answer' => 'true',
                'marks' => 1,
                'difficulty_level' => 'easy',
                'explanation' => 'Yes, it has the form ax² + bx + c = 0 where a ≠ 0'
            ],
            [
                'subject' => 'Mathematics',
                'topic' => 'Factorization',
                'question' => 'Factor the expression x² - 9',
                'type' => 'short_answer',
                'correct_answer' => '(x+3)(x-3)',
                'marks' => 3,
                'difficulty_level' => 'medium',
                'explanation' => 'This is a difference of squares: a² - b² = (a+b)(a-b)'
            ],
            [
                'subject' => 'Mathematics',
                'topic' => 'Quadratic Formula',
                'question' => 'Which of the following is the correct quadratic formula?',
                'type' => 'multiple_choice',
                'options' => [
                    'x = (-b ± √(b²-4ac)) / 2a',
                    'x = (-b ± √(b²+4ac)) / 2a',
                    'x = (b ± √(b²-4ac)) / 2a',
                    'x = (-b ± √(b²-4ac)) / a'
                ],
                'correct_answer' => '0',
                'marks' => 2,
                'difficulty_level' => 'medium',
                'explanation' => 'The quadratic formula is x = (-b ± √(b²-4ac)) / 2a'
            ],

            // Physics Questions
            [
                'subject' => 'Physics',
                'topic' => 'Newton\'s Laws',
                'question' => 'What is Newton\'s first law of motion?',
                'type' => 'multiple_choice',
                'options' => [
                    'An object at rest stays at rest unless acted upon by a force',
                    'Force equals mass times acceleration',
                    'For every action there is an equal and opposite reaction',
                    'Energy cannot be created or destroyed'
                ],
                'correct_answer' => '0',
                'marks' => 3,
                'difficulty_level' => 'easy',
                'explanation' => 'Newton\'s first law states that an object at rest stays at rest and an object in motion stays in motion unless acted upon by an external force'
            ],
            [
                'subject' => 'Physics',
                'topic' => 'Force and Motion',
                'question' => 'Calculate the acceleration of an object with mass 10kg when a force of 50N is applied.',
                'type' => 'short_answer',
                'correct_answer' => '5',
                'marks' => 5,
                'difficulty_level' => 'medium',
                'explanation' => 'Using F = ma, acceleration = F/m = 50N/10kg = 5 m/s²'
            ],
            [
                'subject' => 'Physics',
                'topic' => 'Vectors',
                'question' => 'Is velocity a vector quantity?',
                'type' => 'true_false',
                'correct_answer' => 'true',
                'marks' => 2,
                'difficulty_level' => 'easy',
                'explanation' => 'Yes, velocity has both magnitude and direction, making it a vector quantity'
            ],
            [
                'subject' => 'Physics',
                'topic' => 'Newton\'s Laws',
                'question' => 'Explain Newton\'s second law of motion with an example.',
                'type' => 'essay',
                'marks' => 15,
                'difficulty_level' => 'hard',
                'explanation' => 'Students should explain F = ma and provide a relevant example'
            ],

            // English Questions
            [
                'subject' => 'English',
                'topic' => 'Grammar',
                'question' => 'Which of the following is a proper noun?',
                'type' => 'multiple_choice',
                'options' => ['city', 'London', 'building', 'person'],
                'correct_answer' => '1',
                'marks' => 2,
                'difficulty_level' => 'easy',
                'explanation' => 'London is a proper noun as it names a specific place'
            ],
            [
                'subject' => 'English',
                'topic' => 'Verb Tenses',
                'question' => 'What is the past tense of "go"?',
                'type' => 'short_answer',
                'correct_answer' => 'went',
                'marks' => 1,
                'difficulty_level' => 'easy',
                'explanation' => 'The past tense of the irregular verb "go" is "went"'
            ],
            [
                'subject' => 'English',
                'topic' => 'Parts of Speech',
                'question' => 'Is "quickly" an adverb?',
                'type' => 'true_false',
                'correct_answer' => 'true',
                'marks' => 1,
                'difficulty_level' => 'easy',
                'explanation' => 'Yes, "quickly" is an adverb as it modifies verbs, adjectives, or other adverbs'
            ],
            [
                'subject' => 'English',
                'topic' => 'Sentence Structure',
                'question' => 'Identify the subject in the sentence: "The cat sat on the mat."',
                'type' => 'short_answer',
                'correct_answer' => 'cat',
                'marks' => 2,
                'difficulty_level' => 'medium',
                'explanation' => 'The subject is "cat" - it\'s what the sentence is about'
            ],

            // Computer Science Questions
            [
                'subject' => 'Computer Science',
                'topic' => 'Programming Basics',
                'question' => 'What is a variable in programming?',
                'type' => 'multiple_choice',
                'options' => [
                    'A fixed value that cannot change',
                    'A container that stores data values',
                    'A type of loop',
                    'A programming language'
                ],
                'correct_answer' => '1',
                'marks' => 2,
                'difficulty_level' => 'easy',
                'explanation' => 'A variable is a container that stores data values that can be changed during program execution'
            ],
            [
                'subject' => 'Computer Science',
                'topic' => 'Web Development',
                'question' => 'What does "HTML" stand for?',
                'type' => 'short_answer',
                'correct_answer' => 'HyperText Markup Language',
                'marks' => 3,
                'difficulty_level' => 'easy',
                'explanation' => 'HTML stands for HyperText Markup Language, used for creating web pages'
            ],
            [
                'subject' => 'Computer Science',
                'topic' => 'Programming Languages',
                'question' => 'Is Python a compiled language?',
                'type' => 'true_false',
                'correct_answer' => 'false',
                'marks' => 2,
                'difficulty_level' => 'medium',
                'explanation' => 'Python is an interpreted language, not compiled'
            ]
        ];

        foreach ($questions as $questionData) {
            QuestionBank::create([
                'teacher_id' => $teacher->id,
                'subject' => $questionData['subject'],
                'topic' => $questionData['topic'],
                'question' => $questionData['question'],
                'type' => $questionData['type'],
                'options' => $questionData['options'] ?? null,
                'correct_answer' => $questionData['correct_answer'] ?? null,
                'marks' => $questionData['marks'],
                'difficulty_level' => $questionData['difficulty_level'],
                'explanation' => $questionData['explanation'],
                'is_active' => true,
            ]);
        }

        $this->command->info('Question bank seeded successfully!');
        $this->command->info('Created ' . count($questions) . ' sample questions');
        $this->command->info('Subjects: Mathematics, Physics, English, Computer Science');
    }
}