<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\User;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Batch>
 */
class BatchFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Batch::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'name' => $this->faker->words(2, true) . ' Batch',
            'teacher_id' => User::factory(),
            'subject' => $this->faker->randomElement(['Mathematics', 'Physics', 'Chemistry', 'Biology', 'English']),
            'room' => $this->faker->randomElement(['Room A1', 'Room B2', 'Lab 1', 'Hall 3']),
            'start_time' => $this->faker->time('H:i', '10:00'),
            'end_time' => $this->faker->time('H:i', '18:00'),
            'days_of_week' => $this->faker->randomElements(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], $this->faker->numberBetween(2, 5)),
            'start_date' => $this->faker->date(),
            'end_date' => $this->faker->dateTimeBetween('+1 month', '+6 months'),
            'max_students' => $this->faker->numberBetween(10, 50),
            'fee_amount' => $this->faker->randomFloat(2, 1000, 10000),
            'status' => $this->faker->randomElement(['active', 'inactive', 'completed']),
            'description' => $this->faker->optional(0.7)->paragraph(),
        ];
    }

    /**
     * Indicate that the batch is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the batch is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
