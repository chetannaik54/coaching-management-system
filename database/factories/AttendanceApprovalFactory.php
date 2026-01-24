<?php

namespace Database\Factories;

use App\Models\AttendanceApproval;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Carbon\Carbon;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AttendanceApproval>
 */
class AttendanceApprovalFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = AttendanceApproval::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = $this->faker->randomElement(['pending', 'approved', 'rejected', 'absent']);
        $date = $this->faker->dateTimeBetween('-1 month', 'now');
        
        return [
            'teacher_id' => User::factory(),
            'date' => $date,
            'status' => $status,
            'approved_by' => $status !== 'pending' ? User::factory() : null,
            'approval_date' => $status !== 'pending' ? $this->faker->dateTimeBetween($date, 'now') : null,
            'rejection_reason' => $status === 'rejected' ? $this->faker->sentence() : null,
            'marked_at' => $status !== 'absent' ? $this->faker->dateTimeBetween($date->format('Y-m-d') . ' 08:00:00', $date->format('Y-m-d') . ' 10:00:00') : null,
            'notes' => $this->faker->optional(0.6)->sentence(),
        ];
    }

    /**
     * Indicate that the attendance is pending approval.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AttendanceApproval::STATUS_PENDING,
            'approved_by' => null,
            'approval_date' => null,
            'rejection_reason' => null,
            'marked_at' => $this->faker->dateTimeBetween($attributes['date']->format('Y-m-d') . ' 08:00:00', $attributes['date']->format('Y-m-d') . ' 10:00:00'),
            'notes' => 'Self-marked as present',
        ]);
    }

    /**
     * Indicate that the attendance is approved.
     */
    public function approved(): static
    {
        return $this->state(function (array $attributes) {
            $approvalDate = $this->faker->dateTimeBetween($attributes['date'], 'now');
            
            return [
                'status' => AttendanceApproval::STATUS_APPROVED,
                'approved_by' => User::factory(),
                'approval_date' => $approvalDate,
                'rejection_reason' => null,
                'marked_at' => $this->faker->dateTimeBetween($attributes['date']->format('Y-m-d') . ' 08:00:00', $attributes['date']->format('Y-m-d') . ' 10:00:00'),
                'notes' => 'Approved by admin',
            ];
        });
    }

    /**
     * Indicate that the attendance is rejected.
     */
    public function rejected(): static
    {
        return $this->state(function (array $attributes) {
            $approvalDate = $this->faker->dateTimeBetween($attributes['date'], 'now');
            
            return [
                'status' => AttendanceApproval::STATUS_REJECTED,
                'approved_by' => User::factory(),
                'approval_date' => $approvalDate,
                'rejection_reason' => $this->faker->randomElement([
                    'Marked too late',
                    'Inconsistent with schedule',
                    'Missing documentation',
                    'Invalid time entry'
                ]),
                'marked_at' => $this->faker->dateTimeBetween($attributes['date']->format('Y-m-d') . ' 08:00:00', $attributes['date']->format('Y-m-d') . ' 10:00:00'),
                'notes' => 'Rejected due to policy violation',
            ];
        });
    }

    /**
     * Indicate that the teacher was absent.
     */
    public function absent(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => AttendanceApproval::STATUS_ABSENT,
                'approved_by' => null,
                'approval_date' => Carbon::parse($attributes['date'])->endOfDay(),
                'rejection_reason' => 'No attendance marked by end of day',
                'marked_at' => null,
                'notes' => 'Automatically marked as absent',
            ];
        });
    }

    /**
     * Indicate that this is for today's date.
     */
    public function today(): static
    {
        return $this->state(fn (array $attributes) => [
            'date' => Carbon::today(),
        ]);
    }

    /**
     * Indicate that this is for yesterday's date.
     */
    public function yesterday(): static
    {
        return $this->state(fn (array $attributes) => [
            'date' => Carbon::yesterday(),
        ]);
    }

    /**
     * Indicate that this is for this week.
     */
    public function thisWeek(): static
    {
        return $this->state(fn (array $attributes) => [
            'date' => $this->faker->dateTimeBetween(Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()),
        ]);
    }

    /**
     * Indicate that this is for last week.
     */
    public function lastWeek(): static
    {
        return $this->state(fn (array $attributes) => [
            'date' => $this->faker->dateTimeBetween(Carbon::now()->subWeek()->startOfWeek(), Carbon::now()->subWeek()->endOfWeek()),
        ]);
    }

    /**
     * Indicate that this was marked early in the morning.
     */
    public function markedEarly(): static
    {
        return $this->state(function (array $attributes) {
            $date = Carbon::parse($attributes['date']);
            
            return [
                'marked_at' => $date->copy()->setTime(7, $this->faker->numberBetween(0, 59)),
                'notes' => 'Marked early arrival',
            ];
        });
    }

    /**
     * Indicate that this was marked late.
     */
    public function markedLate(): static
    {
        return $this->state(function (array $attributes) {
            $date = Carbon::parse($attributes['date']);
            
            return [
                'marked_at' => $date->copy()->setTime($this->faker->numberBetween(10, 12), $this->faker->numberBetween(0, 59)),
                'notes' => 'Marked late arrival',
            ];
        });
    }
}
