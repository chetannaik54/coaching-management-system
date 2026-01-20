<?php

namespace Database\Seeders;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Batch;
use Illuminate\Database\Seeder;

class EnrollmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $students = Student::all();
        $batches = Batch::where('status', 'active')->get();

        if ($students->isEmpty() || $batches->isEmpty()) {
            $this->command->warn('No students or batches found. Skipping enrollment seeding.');
            return;
        }

        $count = 0;
        $statuses = ['active', 'completed', 'dropped', 'transferred'];

        foreach ($students as $student) {
            // Enroll each student in 1-3 batches (not more than available)
            $maxBatches = min(3, $batches->count());
            $batchCount = rand(1, $maxBatches);
            $selectedBatches = $batches->random($batchCount);

            foreach ($selectedBatches as $batch) {
                // Check if already enrolled
                $existing = Enrollment::where('student_id', $student->id)
                    ->where('batch_id', $batch->id)
                    ->exists();

                if ($existing) {
                    continue;
                }

                // Randomly decide status
                $status = $statuses[array_rand($statuses)];
                $enrolledAt = now()->subDays(rand(30, 180));
                $completedAt = null;

                if ($status !== 'active') {
                    $completedAt = $enrolledAt->copy()->addDays(rand(30, 120));
                }

                Enrollment::create([
                    'student_id' => $student->id,
                    'batch_id' => $batch->id,
                    'enrolled_at' => $enrolledAt,
                    'completed_at' => $completedAt,
                    'status' => $status,
                    'notes' => $this->generateNotes($status),
                ]);

                $count++;
            }
        }

        $this->command->info("Created $count enrollments successfully!");
    }

    /**
     * Generate notes based on enrollment status
     */
    private function generateNotes(string $status): ?string
    {
        $notes = [
            'active' => 'Student is actively attending classes and performing well.',
            'completed' => 'Student successfully completed the course with good grades.',
            'dropped' => 'Student dropped the course due to personal reasons.',
            'transferred' => 'Student transferred to another batch of the same course.',
        ];

        return $notes[$status] ?? null;
    }
}
