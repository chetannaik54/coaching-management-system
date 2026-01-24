<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\User;
use App\Models\Batch;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssignmentFactory extends Factory
{
    protected $model = Assignment::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->paragraph(),
            'teacher_id' => User::factory(),
            'batch_id' => Batch::factory(),
            'due_date' => $this->faker->dateTimeBetween('now', '+1 month'),
            'max_marks' => $this->faker->numberBetween(50, 100),
            'status' => $this->faker->randomElement(['active', 'inactive', 'completed']),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}