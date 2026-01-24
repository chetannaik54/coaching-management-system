<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Batch;
use Illuminate\Database\Eloquent\Factories\Factory;

class EnrollmentFactory extends Factory
{
    protected $model = Enrollment::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'batch_id' => Batch::factory(),
            'enrolled_at' => $this->faker->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'completed_at' => null,
            'status' => $this->faker->randomElement(['active', 'completed', 'dropped', 'transferred']),
            'notes' => $this->faker->optional()->sentence(),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
            'completed_at' => null,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'completed_at' => $this->faker->dateTimeBetween($attributes['enrolled_at'] ?? '-6 months', 'now')->format('Y-m-d'),
        ]);
    }

    public function dropped(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'dropped',
            'completed_at' => $this->faker->dateTimeBetween($attributes['enrolled_at'] ?? '-6 months', 'now')->format('Y-m-d'),
        ]);
    }

    public function transferred(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'transferred',
            'completed_at' => $this->faker->dateTimeBetween($attributes['enrolled_at'] ?? '-6 months', 'now')->format('Y-m-d'),
        ]);
    }
}