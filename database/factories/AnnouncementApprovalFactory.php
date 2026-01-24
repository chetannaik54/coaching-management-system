<?php

namespace Database\Factories;

use App\Models\AnnouncementApproval;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Carbon\Carbon;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AnnouncementApproval>
 */
class AnnouncementApprovalFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = AnnouncementApproval::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = $this->faker->randomElement(['pending', 'approved', 'rejected']);
        $submissionDate = $this->faker->dateTimeBetween('-2 weeks', 'now');
        
        return [
            'announcement_id' => Announcement::factory(),
            'status' => $status,
            'submitted_by' => User::factory(),
            'reviewed_by' => $status !== 'pending' ? User::factory() : null,
            'review_date' => $status !== 'pending' ? $this->faker->dateTimeBetween($submissionDate, 'now') : null,
            'review_notes' => $status !== 'pending' ? $this->faker->optional(0.8)->paragraph() : null,
            'submission_notes' => $this->faker->optional(0.6)->sentence(),
        ];
    }

    /**
     * Indicate that the announcement approval is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AnnouncementApproval::STATUS_PENDING,
            'reviewed_by' => null,
            'review_date' => null,
            'review_notes' => null,
            'submission_notes' => $this->faker->optional(0.7)->sentence(),
        ]);
    }

    /**
     * Indicate that the announcement approval is approved.
     */
    public function approved(): static
    {
        return $this->state(function (array $attributes) {
            $reviewDate = $this->faker->dateTimeBetween($attributes['created_at'] ?? '-1 week', 'now');
            
            return [
                'status' => AnnouncementApproval::STATUS_APPROVED,
                'reviewed_by' => User::factory(),
                'review_date' => $reviewDate,
                'review_notes' => $this->faker->randomElement([
                    'Approved. Content is appropriate and informative.',
                    'Good announcement. Approved for publication.',
                    'Approved with minor formatting suggestions.',
                    'Content approved. Well written and clear.'
                ]),
            ];
        });
    }

    /**
     * Indicate that the announcement approval is rejected.
     */
    public function rejected(): static
    {
        return $this->state(function (array $attributes) {
            $reviewDate = $this->faker->dateTimeBetween($attributes['created_at'] ?? '-1 week', 'now');
            
            return [
                'status' => AnnouncementApproval::STATUS_REJECTED,
                'reviewed_by' => User::factory(),
                'review_date' => $reviewDate,
                'review_notes' => $this->faker->randomElement([
                    'Content needs revision. Please review the language used.',
                    'Rejected due to inappropriate content. Please revise and resubmit.',
                    'Information is incomplete. Please add more details.',
                    'Does not meet publication standards. Please revise.',
                    'Timing is not appropriate for this announcement.'
                ]),
            ];
        });
    }

    /**
     * Indicate that this is a recent submission.
     */
    public function recent(): static
    {
        return $this->state(fn (array $attributes) => [
            'created_at' => $this->faker->dateTimeBetween('-3 days', 'now'),
        ]);
    }

    /**
     * Indicate that this is an old submission.
     */
    public function old(): static
    {
        return $this->state(fn (array $attributes) => [
            'created_at' => $this->faker->dateTimeBetween('-1 month', '-1 week'),
        ]);
    }

    /**
     * Indicate that this submission is urgent (pending for a long time).
     */
    public function urgent(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AnnouncementApproval::STATUS_PENDING,
            'created_at' => $this->faker->dateTimeBetween('-1 week', '-3 days'),
            'submission_notes' => 'Urgent: Please review as soon as possible.',
            'reviewed_by' => null,
            'review_date' => null,
            'review_notes' => null,
        ]);
    }

    /**
     * Indicate that this was reviewed quickly.
     */
    public function quickReview(): static
    {
        return $this->state(function (array $attributes) {
            $submissionDate = $attributes['created_at'] ?? $this->faker->dateTimeBetween('-1 week', 'now');
            $reviewDate = Carbon::parse($submissionDate)->addHours($this->faker->numberBetween(1, 24));
            
            return [
                'status' => $this->faker->randomElement([AnnouncementApproval::STATUS_APPROVED, AnnouncementApproval::STATUS_REJECTED]),
                'reviewed_by' => User::factory(),
                'review_date' => $reviewDate,
                'review_notes' => 'Quick review completed.',
            ];
        });
    }

    /**
     * Indicate that this had a slow review process.
     */
    public function slowReview(): static
    {
        return $this->state(function (array $attributes) {
            $submissionDate = $attributes['created_at'] ?? $this->faker->dateTimeBetween('-2 weeks', '-1 week');
            $reviewDate = Carbon::parse($submissionDate)->addDays($this->faker->numberBetween(5, 14));
            
            return [
                'status' => $this->faker->randomElement([AnnouncementApproval::STATUS_APPROVED, AnnouncementApproval::STATUS_REJECTED]),
                'reviewed_by' => User::factory(),
                'review_date' => $reviewDate,
                'review_notes' => 'Review completed after thorough consideration.',
            ];
        });
    }

    /**
     * Indicate that this has detailed submission notes.
     */
    public function withDetailedNotes(): static
    {
        return $this->state(fn (array $attributes) => [
            'submission_notes' => $this->faker->paragraph() . "\n\nPlease review the attached materials and provide feedback on the proposed timeline.",
        ]);
    }

    /**
     * Indicate that this is for a specific announcement type.
     */
    public function forEventAnnouncement(): static
    {
        return $this->state(fn (array $attributes) => [
            'submission_notes' => 'Event announcement for upcoming school function. Please approve for immediate publication.',
        ]);
    }

    /**
     * Indicate that this is for an academic announcement.
     */
    public function forAcademicAnnouncement(): static
    {
        return $this->state(fn (array $attributes) => [
            'submission_notes' => 'Academic announcement regarding curriculum changes. Requires admin approval.',
        ]);
    }
}
