<?php

namespace Database\Factories;

use App\Models\Lead;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Lead>
 */
class LeadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'name' => $this->faker->name(),
            'phone' => $this->faker->phoneNumber(),
            'email' => $this->faker->unique()->safeEmail(),
            'source' => $this->faker->randomElement(['call', 'walk-in', 'advertisement', 'referral', 'website', 'social-media']),
            'interested_program' => $this->faker->randomElement(['Mathematics', 'Physics', 'Chemistry', 'Biology', 'Computer Science', 'English']),
            'status' => $this->faker->randomElement(['new', 'contacted', 'interested', 'converted', 'lost']),
            'follow_up_notes' => $this->faker->optional()->paragraph(),
            'last_contacted_at' => $this->faker->optional()->dateTimeBetween('-30 days', 'now'),
            'next_follow_up_at' => $this->faker->optional()->dateTimeBetween('now', '+30 days'),
            'assigned_to' => null, // Will be set by states if needed
            'converted_to_student_id' => null,
            'converted_at' => null,
        ];
    }

    /**
     * Indicate that the lead is new.
     */
    public function newLead(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'new',
            'last_contacted_at' => null,
            'converted_to_student_id' => null,
            'converted_at' => null,
        ]);
    }

    /**
     * Indicate that the lead has been contacted.
     */
    public function contacted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'contacted',
            'last_contacted_at' => $this->faker->dateTimeBetween('-7 days', 'now'),
            'next_follow_up_at' => $this->faker->dateTimeBetween('now', '+7 days'),
        ]);
    }

    /**
     * Indicate that the lead is interested.
     */
    public function interested(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'interested',
            'last_contacted_at' => $this->faker->dateTimeBetween('-3 days', 'now'),
            'next_follow_up_at' => $this->faker->dateTimeBetween('now', '+3 days'),
        ]);
    }

    /**
     * Indicate that the lead has been converted.
     */
    public function converted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'converted',
            'converted_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'next_follow_up_at' => null,
        ]);
    }

    /**
     * Indicate that the lead is lost.
     */
    public function lost(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'lost',
            'follow_up_notes' => $this->faker->paragraph() . "\nLost: " . $this->faker->randomElement([
                'Not interested in the program',
                'Found another institute',
                'Budget constraints',
                'Location not convenient',
                'Timing conflicts'
            ]),
            'next_follow_up_at' => null,
            'converted_to_student_id' => null,
            'converted_at' => null,
        ]);
    }

    /**
     * Indicate that the lead is assigned to a user.
     */
    public function assignedTo(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'assigned_to' => $user->id,
        ]);
    }

    /**
     * Indicate that the lead needs follow-up.
     */
    public function needsFollowUp(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $this->faker->randomElement(['new', 'contacted', 'interested']),
            'next_follow_up_at' => $this->faker->dateTimeBetween('-3 days', 'now'),
        ]);
    }

    /**
     * Indicate that the lead is from a specific source.
     */
    public function fromSource(string $source): static
    {
        return $this->state(fn (array $attributes) => [
            'source' => $source,
        ]);
    }
}