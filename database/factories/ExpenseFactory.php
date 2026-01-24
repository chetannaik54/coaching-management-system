<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => \App\Models\Branch::factory(),
            'batch_id' => \App\Models\Batch::factory(),
            'category' => $this->faker->randomElement(['Utilities', 'Supplies', 'Marketing', 'Maintenance', 'Equipment', 'Travel']),
            'amount' => $this->faker->numberBetween(500, 50000),
            'description' => $this->faker->sentence(),
            'expense_date' => $this->faker->dateTimeBetween('-6 months', 'now'),
            'receipt_number' => $this->faker->optional()->regexify('[A-Z]{2}[0-9]{6}'),
            'vendor' => $this->faker->optional()->company(),
            'payment_method' => $this->faker->randomElement(['cash', 'bank_transfer', 'cheque', 'card']),
            'status' => $this->faker->randomElement(['pending', 'approved', 'paid']),
            'approved_by' => null,
            'approved_at' => null
        ];
    }
}
