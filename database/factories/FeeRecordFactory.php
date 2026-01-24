<?php

namespace Database\Factories;

use App\Models\FeeRecord;
use App\Models\Fee;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Carbon\Carbon;

class FeeRecordFactory extends Factory
{
    protected $model = FeeRecord::class;

    public function definition(): array
    {
        $amount = $this->faker->randomFloat(2, 100, 5000);
        $paidAmount = 0; // Default to unpaid
        
        return [
            'student_id' => Student::factory(),
            'fee_id' => Fee::factory(),
            'amount' => $amount,
            'due_date' => $this->faker->dateTimeBetween('-30 days', '+60 days'),
            'paid_amount' => $paidAmount,
            'paid_date' => null,
            'status' => 'pending',
            'payment_method' => null,
            'transaction_id' => null,
            'receipt_path' => null,
            'notes' => $this->faker->optional()->sentence(),
            'recorded_by' => User::factory(),
        ];
    }

    /**
     * Configure the factory for paid fee records
     */
    public function paid(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'paid_amount' => $attributes['amount'],
                'paid_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
                'status' => 'paid',
                'payment_method' => $this->faker->randomElement(['cash', 'bank_transfer', 'card', 'upi']),
                'transaction_id' => $this->faker->optional()->regexify('[A-Z0-9]{10}'),
            ];
        });
    }

    /**
     * Configure the factory for partially paid fee records
     */
    public function partial(): static
    {
        return $this->state(function (array $attributes) {
            $partialAmount = $this->faker->randomFloat(2, 1, $attributes['amount'] - 1);
            return [
                'paid_amount' => $partialAmount,
                'paid_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
                'status' => 'partial',
                'payment_method' => $this->faker->randomElement(['cash', 'bank_transfer', 'card', 'upi']),
                'transaction_id' => $this->faker->optional()->regexify('[A-Z0-9]{10}'),
            ];
        });
    }

    /**
     * Configure the factory for overdue fee records
     */
    public function overdue(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'due_date' => $this->faker->dateTimeBetween('-60 days', '-1 day'),
                'paid_amount' => 0,
                'paid_date' => null,
                'status' => 'overdue',
                'payment_method' => null,
                'transaction_id' => null,
            ];
        });
    }

    /**
     * Configure the factory for pending fee records
     */
    public function pending(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'due_date' => $this->faker->dateTimeBetween('now', '+60 days'),
                'paid_amount' => 0,
                'paid_date' => null,
                'status' => 'pending',
                'payment_method' => null,
                'transaction_id' => null,
            ];
        });
    }

    /**
     * Configure the factory with specific amount
     */
    public function withAmount(float $amount): static
    {
        return $this->state(function (array $attributes) use ($amount) {
            return [
                'amount' => $amount,
            ];
        });
    }

    /**
     * Configure the factory with specific due date
     */
    public function dueOn(Carbon $date): static
    {
        return $this->state(function (array $attributes) use ($date) {
            return [
                'due_date' => $date,
            ];
        });
    }

    /**
     * Configure the factory with specific payment amount
     */
    public function withPayment(float $paidAmount, string $method = 'cash'): static
    {
        return $this->state(function (array $attributes) use ($paidAmount, $method) {
            $status = 'pending';
            $paidDate = null;
            
            if ($paidAmount >= $attributes['amount']) {
                $status = 'paid';
                $paidDate = $this->faker->dateTimeBetween('-30 days', 'now');
            } elseif ($paidAmount > 0) {
                $status = 'partial';
                $paidDate = $this->faker->dateTimeBetween('-30 days', 'now');
            }
            
            return [
                'paid_amount' => $paidAmount,
                'paid_date' => $paidDate,
                'status' => $status,
                'payment_method' => $paidAmount > 0 ? $method : null,
                'transaction_id' => $paidAmount > 0 ? $this->faker->optional()->regexify('[A-Z0-9]{10}') : null,
            ];
        });
    }
}