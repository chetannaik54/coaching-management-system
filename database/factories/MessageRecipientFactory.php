<?php

namespace Database\Factories;

use App\Models\MessageRecipient;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MessageRecipientFactory extends Factory
{
    protected $model = MessageRecipient::class;

    public function definition(): array
    {
        return [
            'message_id' => Message::factory(),
            'user_id' => User::factory(),
            'recipient_type' => $this->faker->randomElement(['student', 'teacher', 'admin', 'owner']),
            'contact_method' => $this->faker->randomElement(['email', 'sms', 'whatsapp', 'system']),
            'contact_address' => $this->faker->randomElement([
                $this->faker->email(),
                '+91' . $this->faker->numerify('##########'),
                $this->faker->phoneNumber(),
            ]),
            'delivery_status' => $this->faker->randomElement(['pending', 'processing', 'sent', 'delivered', 'failed', 'read']),
            'sent_at' => null,
            'delivered_at' => null,
            'read_at' => null,
            'error_message' => null,
            'retry_count' => 0,
            'processed_at' => null,
            'failed_at' => null,
            'delivery_error' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_status' => 'pending',
        ]);
    }

    public function processing(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_status' => 'processing',
            'processed_at' => now(),
        ]);
    }

    public function sent(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_status' => 'sent',
            'sent_at' => $this->faker->dateTimeBetween('-1 hour', 'now'),
        ]);
    }

    public function delivered(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_status' => 'delivered',
            'sent_at' => $this->faker->dateTimeBetween('-1 hour', '-30 minutes'),
            'delivered_at' => $this->faker->dateTimeBetween('-30 minutes', 'now'),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_status' => 'failed',
            'sent_at' => $this->faker->dateTimeBetween('-1 hour', 'now'),
            'error_message' => $this->faker->sentence(),
            'delivery_error' => $this->faker->sentence(),
            'failed_at' => now(),
            'retry_count' => $this->faker->numberBetween(1, 3),
        ]);
    }

    public function read(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_status' => 'read',
            'sent_at' => $this->faker->dateTimeBetween('-2 hours', '-1 hour'),
            'delivered_at' => $this->faker->dateTimeBetween('-1 hour', '-30 minutes'),
            'read_at' => $this->faker->dateTimeBetween('-30 minutes', 'now'),
        ]);
    }

    public function sms(): static
    {
        return $this->state(fn (array $attributes) => [
            'contact_method' => 'sms',
            'contact_address' => '+91' . $this->faker->numerify('##########'),
        ]);
    }

    public function whatsapp(): static
    {
        return $this->state(fn (array $attributes) => [
            'contact_method' => 'whatsapp',
            'contact_address' => '+91' . $this->faker->numerify('##########'),
        ]);
    }

    public function email(): static
    {
        return $this->state(fn (array $attributes) => [
            'contact_method' => 'email',
            'contact_address' => $this->faker->email(),
        ]);
    }

    public function system(): static
    {
        return $this->state(fn (array $attributes) => [
            'contact_method' => 'system',
            'contact_address' => 'system',
        ]);
    }

    public function student(): static
    {
        return $this->state(fn (array $attributes) => [
            'recipient_type' => 'student',
        ]);
    }

    public function teacher(): static
    {
        return $this->state(fn (array $attributes) => [
            'recipient_type' => 'teacher',
        ]);
    }
}