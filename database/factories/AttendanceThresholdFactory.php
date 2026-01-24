<?php

namespace Database\Factories;

use App\Models\AttendanceThreshold;
use App\Models\User;
use App\Models\Batch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AttendanceThreshold>
 */
class AttendanceThresholdFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = AttendanceThreshold::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'batch_id' => $this->faker->optional(0.7)->randomElement([null, Batch::factory()]),
            'threshold_count' => $this->faker->numberBetween(2, 10),
            'alert_enabled' => $this->faker->boolean(80), // 80% chance of being enabled
            'created_by' => User::factory(),
        ];
    }

    /**
     * Indicate that the threshold is enabled.
     */
    public function enabled(): static
    {
        return $this->state(fn (array $attributes) => [
            'alert_enabled' => true,
        ]);
    }

    /**
     * Indicate that the threshold is disabled.
     */
    public function disabled(): static
    {
        return $this->state(fn (array $attributes) => [
            'alert_enabled' => false,
        ]);
    }

    /**
     * Indicate that this is a global threshold (no batch specified).
     */
    public function global(): static
    {
        return $this->state(fn (array $attributes) => [
            'batch_id' => null,
        ]);
    }

    /**
     * Indicate that this is a batch-specific threshold.
     */
    public function batchSpecific(): static
    {
        return $this->state(fn (array $attributes) => [
            'batch_id' => Batch::factory(),
        ]);
    }

    /**
     * Set a low threshold count.
     */
    public function lowThreshold(): static
    {
        return $this->state(fn (array $attributes) => [
            'threshold_count' => $this->faker->numberBetween(1, 3),
        ]);
    }

    /**
     * Set a high threshold count.
     */
    public function highThreshold(): static
    {
        return $this->state(fn (array $attributes) => [
            'threshold_count' => $this->faker->numberBetween(8, 15),
        ]);
    }
}
