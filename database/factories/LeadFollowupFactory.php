<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\LeadFollowup>
 */
class LeadFollowupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $scheduledDate = $this->faker->dateTimeBetween('-1 month', '+1 month');
        $status = $this->faker->randomElement(['scheduled', 'completed', 'missed', 'cancelled']);
        
        return [
            'lead_id' => \App\Models\Lead::factory(),
            'assigned_to' => \App\Models\User::factory(),
            'scheduled_date' => $scheduledDate,
            'followup_type' => $this->faker->randomElement(['call', 'email', 'visit', 'whatsapp', 'sms']),
            'notes' => $this->faker->optional()->sentence(),
            'outcome' => $status === 'completed' ? $this->faker->randomElement(['completed', 'no_response', 'interested', 'not_interested', 'reschedule']) : null,
            'outcome_notes' => $status === 'completed' ? $this->faker->optional()->sentence() : null,
            'next_action' => $status === 'completed' ? $this->faker->randomElement(['call_again', 'send_info', 'schedule_demo', 'convert', 'close']) : null,
            'next_followup_date' => $status === 'completed' ? $this->faker->optional()->dateTimeBetween('+1 day', '+1 week') : null,
            'status' => $status,
            'completed_at' => $status === 'completed' ? $this->faker->dateTimeBetween($scheduledDate, 'now') : null
        ];
    }
}
