<?php

namespace Database\Factories;

use App\Models\Fee;
use App\Models\Branch;
use App\Models\Batch;
use Illuminate\Database\Eloquent\Factories\Factory;

class FeeFactory extends Factory
{
    protected $model = Fee::class;

    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'name' => $this->faker->randomElement([
                'Monthly Tuition Fee',
                'Registration Fee',
                'Exam Fee',
                'Material Fee',
                'Activity Fee',
                'Transport Fee',
                'Library Fee',
                'Lab Fee'
            ]),
            'description' => $this->faker->optional()->sentence(),
            'amount' => $this->faker->randomFloat(2, 100, 5000),
            'type' => $this->faker->randomElement(['monthly', 'quarterly', 'yearly', 'one-time']),
            'applicable_to' => $this->faker->randomElement(['batch', 'student']),
            'batch_id' => null, // Will be set conditionally
            'is_mandatory' => $this->faker->boolean(80), // 80% chance of being mandatory
            'status' => $this->faker->randomElement(['active', 'inactive']),
        ];
    }

    /**
     * Configure the factory for batch-applicable fees
     */
    public function forBatch(Batch $batch = null): static
    {
        return $this->state(function (array $attributes) use ($batch) {
            return [
                'applicable_to' => 'batch',
                'batch_id' => $batch ? $batch->id : Batch::factory(),
                'branch_id' => $batch ? $batch->branch_id : $attributes['branch_id'],
            ];
        });
    }

    /**
     * Configure the factory for student-applicable fees
     */
    public function forStudent(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'applicable_to' => 'student',
                'batch_id' => null,
            ];
        });
    }

    /**
     * Configure the factory for active fees
     */
    public function active(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'active',
            ];
        });
    }

    /**
     * Configure the factory for inactive fees
     */
    public function inactive(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'inactive',
            ];
        });
    }

    /**
     * Configure the factory for mandatory fees
     */
    public function mandatory(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'is_mandatory' => true,
            ];
        });
    }

    /**
     * Configure the factory for optional fees
     */
    public function optional(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'is_mandatory' => false,
            ];
        });
    }

    /**
     * Configure the factory for monthly fees
     */
    public function monthly(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'monthly',
                'name' => 'Monthly Tuition Fee',
            ];
        });
    }

    /**
     * Configure the factory for one-time fees
     */
    public function oneTime(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'one-time',
                'name' => $this->faker->randomElement([
                    'Registration Fee',
                    'Admission Fee',
                    'Security Deposit',
                    'Material Fee'
                ]),
            ];
        });
    }

    /**
     * Configure the factory for quarterly fees
     */
    public function quarterly(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'quarterly',
                'name' => 'Quarterly Fee',
            ];
        });
    }

    /**
     * Configure the factory for yearly fees
     */
    public function yearly(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'yearly',
                'name' => 'Annual Fee',
            ];
        });
    }
}