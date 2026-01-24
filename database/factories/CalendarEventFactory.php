<?php

namespace Database\Factories;

use App\Models\CalendarEvent;
use App\Models\User;
use App\Models\Batch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Carbon\Carbon;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CalendarEvent>
 */
class CalendarEventFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = CalendarEvent::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = $this->faker->dateTimeBetween('-1 month', '+2 months');
        $endDate = (clone $startDate)->modify('+' . $this->faker->numberBetween(1, 4) . ' hours');

        return [
            'user_id' => User::factory(),
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->optional(0.7)->paragraph(),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'event_type' => $this->faker->randomElement(['general', 'class', 'meeting', 'exam', 'holiday', 'workshop']),
            'batch_id' => $this->faker->optional(0.5)->randomElement([null, Batch::factory()]),
            'is_all_day' => $this->faker->boolean(20), // 20% chance of being all day
            'color' => $this->faker->hexColor(),
            'location' => $this->faker->optional(0.6)->address(),
        ];
    }

    /**
     * Indicate that the event is all day.
     */
    public function allDay(): static
    {
        return $this->state(function (array $attributes) {
            $startDate = Carbon::parse($attributes['start_date'])->startOfDay();
            $endDate = $startDate->copy()->endOfDay();
            
            return [
                'is_all_day' => true,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];
        });
    }

    /**
     * Indicate that the event is a class.
     */
    public function classEvent(): static
    {
        return $this->state(fn (array $attributes) => [
            'event_type' => 'class',
            'batch_id' => Batch::factory(),
            'title' => $this->faker->randomElement(['Math Class', 'Physics Lecture', 'Chemistry Lab', 'English Session']),
            'color' => '#10B981', // Green color for classes
        ]);
    }

    /**
     * Indicate that the event is an exam.
     */
    public function examEvent(): static
    {
        return $this->state(fn (array $attributes) => [
            'event_type' => 'exam',
            'batch_id' => Batch::factory(),
            'title' => $this->faker->randomElement(['Mid-term Exam', 'Final Exam', 'Quiz', 'Unit Test']),
            'color' => '#EF4444', // Red color for exams
        ]);
    }

    /**
     * Indicate that the event is a meeting.
     */
    public function meetingEvent(): static
    {
        return $this->state(fn (array $attributes) => [
            'event_type' => 'meeting',
            'title' => $this->faker->randomElement(['Staff Meeting', 'Parent Meeting', 'Review Meeting', 'Planning Session']),
            'color' => '#8B5CF6', // Purple color for meetings
        ]);
    }

    /**
     * Indicate that the event is upcoming.
     */
    public function upcoming(): static
    {
        return $this->state(function (array $attributes) {
            $startDate = $this->faker->dateTimeBetween('now', '+1 month');
            $endDate = (clone $startDate)->modify('+' . $this->faker->numberBetween(1, 4) . ' hours');
            
            return [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];
        });
    }

    /**
     * Indicate that the event is in the past.
     */
    public function past(): static
    {
        return $this->state(function (array $attributes) {
            $startDate = $this->faker->dateTimeBetween('-2 months', '-1 day');
            $endDate = (clone $startDate)->modify('+' . $this->faker->numberBetween(1, 4) . ' hours');
            
            return [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];
        });
    }

    /**
     * Indicate that the event is today.
     */
    public function today(): static
    {
        return $this->state(function (array $attributes) {
            $today = Carbon::today();
            $startTime = $today->copy()->addHours($this->faker->numberBetween(8, 16));
            $endTime = $startTime->copy()->addHours($this->faker->numberBetween(1, 3));
            
            return [
                'start_date' => $startTime,
                'end_date' => $endTime,
            ];
        });
    }

    /**
     * Create a recurring weekly event pattern.
     */
    public function weeklyRecurring(): static
    {
        return $this->state(fn (array $attributes) => [
            'title' => $this->faker->randomElement(['Weekly Math Class', 'Regular Physics Session', 'Chemistry Workshop']),
            'event_type' => 'class',
            'batch_id' => Batch::factory(),
        ]);
    }
}
