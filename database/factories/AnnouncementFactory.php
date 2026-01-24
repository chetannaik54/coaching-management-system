<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\User;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Announcement>
 */
class AnnouncementFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Announcement::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'created_by' => User::factory(),
            'title' => $this->faker->sentence(4),
            'content' => $this->faker->paragraphs(3, true),
            'type' => $this->faker->randomElement(['general', 'urgent', 'holiday', 'exam', 'fee']),
            'target_batches' => $this->faker->optional(0.6)->randomElements([1, 2, 3, 4, 5], $this->faker->numberBetween(1, 3)),
            'expires_at' => $this->faker->optional(0.5)->dateTimeBetween('now', '+1 month'),
            'status' => $this->faker->randomElement(['active', 'inactive', 'expired']),
        ];
    }

    /**
     * Indicate that the announcement is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the announcement is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
