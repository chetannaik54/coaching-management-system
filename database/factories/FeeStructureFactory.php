<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FeeStructure>
 */
class FeeStructureFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $baseFee = $this->faker->numberBetween(5000, 25000);
        $additionalFees = [
            'registration' => $this->faker->numberBetween(500, 2000),
            'materials' => $this->faker->numberBetween(200, 1000)
        ];
        $totalAdditional = array_sum($additionalFees);
        
        return [
            'branch_id' => \App\Models\Branch::factory(),
            'batch_id' => \App\Models\Batch::factory(),
            'structure_name' => $this->faker->words(3, true) . ' Fee Structure',
            'base_fee' => $baseFee,
            'additional_fees' => $additionalFees,
            'discount_rules' => [
                'early_bird' => $this->faker->numberBetween(5, 15),
                'sibling' => $this->faker->numberBetween(10, 20)
            ],
            'total_fee' => $baseFee + $totalAdditional,
            'payment_frequency' => $this->faker->randomElement(['monthly', 'quarterly', 'semester', 'annual']),
            'effective_from' => $this->faker->dateTimeBetween('-1 month', '+1 month'),
            'effective_until' => $this->faker->optional()->dateTimeBetween('+2 months', '+1 year'),
            'status' => $this->faker->randomElement(['active', 'inactive', 'draft']),
            'notes' => $this->faker->optional()->sentence()
        ];
    }
}
