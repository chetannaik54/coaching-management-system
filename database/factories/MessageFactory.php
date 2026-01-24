<?php

namespace Database\Factories;

use App\Models\Message;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MessageFactory extends Factory
{
    protected $model = Message::class;

    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'sender_id' => User::factory(),
            'subject' => $this->faker->sentence(),
            'content' => $this->faker->paragraph(),
            'type' => $this->faker->randomElement(['announcement', 'fee_reminder', 'schedule_change', 'general']),
            'target_type' => $this->faker->randomElement(['all', 'batch', 'student', 'role']),
            'target_ids' => [],
            'delivery_method' => $this->faker->randomElement(['email', 'sms', 'whatsapp', 'system']),
            'status' => $this->faker->randomElement(['draft', 'scheduled', 'sent', 'failed']),
            'scheduled_at' => null,
            'sent_at' => null,
            'total_recipients' => 0,
            'delivered_count' => 0,
            'failed_count' => 0,
            'delivery_errors' => [],
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'draft',
        ]);
    }

    public function sent(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'sent',
            'sent_at' => $this->faker->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'scheduled',
            'scheduled_at' => $this->faker->dateTimeBetween('now', '+1 week'),
        ]);
    }

    public function withTargetBatch(array $batchIds = []): static
    {
        return $this->state(fn (array $attributes) => [
            'target_type' => 'batch',
            'target_ids' => $batchIds ?: [1, 2, 3],
        ]);
    }

    public function withTargetStudents(array $studentIds = []): static
    {
        return $this->state(fn (array $attributes) => [
            'target_type' => 'student',
            'target_ids' => $studentIds ?: [1, 2, 3],
        ]);
    }

    public function feeReminder(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'fee_reminder',
            'subject' => 'Fee Payment Reminder',
            'content' => 'This is a reminder that your fee payment is due. Please make the payment at your earliest convenience.',
        ]);
    }

    public function announcement(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'announcement',
            'subject' => 'Important Announcement',
            'content' => 'We have an important announcement to share with you.',
        ]);
    }
}