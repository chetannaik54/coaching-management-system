<?php

namespace Database\Factories;

use App\Models\AssignmentSubmission;
use App\Models\Assignment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssignmentSubmissionFactory extends Factory
{
    protected $model = AssignmentSubmission::class;

    public function definition(): array
    {
        return [
            'assignment_id' => Assignment::factory(),
            'student_id' => Student::factory(),
            'submission_text' => $this->faker->paragraph(),
            'file_path' => null,
            'submitted_at' => $this->faker->dateTimeBetween('-1 week', 'now'),
            'grade' => null,
            'feedback' => null,
            'graded_at' => null,
            'graded_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    public function graded(): static
    {
        return $this->state(fn (array $attributes) => [
            'grade' => $this->faker->numberBetween(60, 100),
            'feedback' => $this->faker->sentence(),
            'graded_at' => $this->faker->dateTimeBetween('-1 week', 'now'),
            'graded_by' => 1, // Assuming teacher user ID
        ]);
    }
}