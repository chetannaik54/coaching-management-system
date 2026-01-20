<?php

namespace Database\Seeders;

use App\Models\Doubt;
use App\Models\Student;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Database\Seeder;

class DoubtSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $students = Student::all();
        $batches = Batch::all();
        $teachers = User::role('teacher')->get();

        if ($students->isEmpty() || $batches->isEmpty()) {
            $this->command->warn('No students or batches found. Skipping doubt seeding.');
            return;
        }

        $doubtTopics = [
            [
                'subject' => 'Algebra - Quadratic Equations',
                'question' => 'How do I solve x² + 5x + 6 = 0 using the quadratic formula?',
            ],
            [
                'subject' => 'Geometry - Triangle Properties',
                'question' => 'What is the relationship between the angles in a triangle?',
            ],
            [
                'subject' => 'Calculus - Derivatives',
                'question' => 'Can you explain the chain rule for derivatives?',
            ],
            [
                'subject' => 'Physics - Newton\'s Laws',
                'question' => 'What is the difference between mass and weight?',
            ],
            [
                'subject' => 'Chemistry - Atomic Structure',
                'question' => 'How many electrons can fit in the first shell of an atom?',
            ],
            [
                'subject' => 'Biology - Photosynthesis',
                'question' => 'What are the light-dependent and light-independent reactions?',
            ],
            [
                'subject' => 'English - Literature',
                'question' => 'What is the significance of the green light in The Great Gatsby?',
            ],
            [
                'subject' => 'History - World War II',
                'question' => 'What were the main causes of World War II?',
            ],
        ];

        $count = 0;
        foreach ($students as $student) {
            // Get batches this student is enrolled in
            $enrolledBatches = $student->batches()->pluck('batches.id')->toArray();

            if (empty($enrolledBatches)) {
                continue;
            }

            // Create 2-4 doubts per student
            $doubtCount = rand(2, 4);
            for ($i = 0; $i < $doubtCount; $i++) {
                $batch = Batch::find($enrolledBatches[array_rand($enrolledBatches)]); // Random enrolled batch
                $topic = $doubtTopics[array_rand($doubtTopics)];
                $isAnswered = rand(0, 1);
                $teacher = $batch->teacher;

                $doubt = Doubt::create([
                    'student_id' => $student->id,
                    'batch_id' => $batch->id,
                    'subject' => $topic['subject'],
                    'question' => $topic['question'],
                    'attachments' => null,
                    'status' => $isAnswered ? 'answered' : 'pending',
                    'answer' => $isAnswered ? $this->generateAnswer($topic['subject']) : null,
                    'answered_by' => $isAnswered && $teacher ? $teacher->id : null,
                    'answered_at' => $isAnswered ? now()->subDays(rand(1, 7)) : null,
                    'created_at' => now()->subDays(rand(1, 30)),
                    'updated_at' => now()->subDays(rand(1, 30)),
                ]);

                $count++;
            }
        }

        $this->command->info("Created $count doubts successfully!");
    }

    /**
     * Generate a sample answer based on subject
     */
    private function generateAnswer(string $subject): string
    {
        $answers = [
            'Algebra - Quadratic Equations' => 'To solve x² + 5x + 6 = 0, you can use the quadratic formula: x = (-b ± √(b²-4ac)) / 2a. In this case, a=1, b=5, c=6. So x = (-5 ± √(25-24)) / 2 = (-5 ± 1) / 2. Therefore, x = -2 or x = -3.',
            'Geometry - Triangle Properties' => 'The sum of all angles in a triangle is always 180 degrees. This is known as the angle sum property of triangles. Additionally, the exterior angle of a triangle equals the sum of the two non-adjacent interior angles.',
            'Calculus - Derivatives' => 'The chain rule states that if you have a composite function f(g(x)), then the derivative is f\'(g(x)) × g\'(x). For example, if y = (3x + 2)², then dy/dx = 2(3x + 2) × 3 = 6(3x + 2).',
            'Physics - Newton\'s Laws' => 'Mass is the amount of matter in an object and remains constant. Weight is the force exerted on an object due to gravity and varies with location. Weight = mass × gravitational acceleration (W = mg).',
            'Chemistry - Atomic Structure' => 'The first shell (K shell) can hold a maximum of 2 electrons. The second shell (L shell) can hold 8 electrons, and the third shell (M shell) can hold 18 electrons. The formula is 2n², where n is the shell number.',
            'Biology - Photosynthesis' => 'Light-dependent reactions occur in the thylakoid membranes and produce ATP and NADPH using light energy. Light-independent reactions (Calvin cycle) occur in the stroma and use ATP and NADPH to produce glucose.',
            'English - Literature' => 'The green light in The Great Gatsby symbolizes Gatsby\'s dreams and aspirations, particularly his desire to reunite with Daisy. It represents the American Dream and the illusion of happiness that Gatsby pursues.',
            'History - World War II' => 'The main causes of WWII included the Treaty of Versailles, economic depression, rise of fascism, militarism, and the failure of the League of Nations. Hitler\'s aggressive expansionism and the appeasement policy also contributed significantly.',
        ];

        return $answers[$subject] ?? 'This is a great question! Here\'s a detailed explanation...';
    }
}
