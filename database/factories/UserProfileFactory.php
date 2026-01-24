<?php

namespace Database\Factories;

use App\Models\UserProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UserProfile>
 */
class UserProfileFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = UserProfile::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'address' => $this->faker->address,
            'phone' => $this->faker->phoneNumber,
            'emergency_contact_name' => $this->faker->name,
            'emergency_contact_phone' => $this->faker->phoneNumber,
            'emergency_contact_relationship' => $this->faker->randomElement(['parent', 'guardian', 'sibling', 'relative', 'friend', 'spouse', 'other']),
            'parent_name' => $this->faker->name,
            'parent_phone' => $this->faker->phoneNumber,
            'parent_email' => $this->faker->safeEmail,
            'date_of_birth' => $this->faker->date('Y-m-d', '-18 years'),
            'gender' => $this->faker->randomElement(['male', 'female', 'other']),
            'blood_group' => $this->faker->randomElement(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']),
            'medical_conditions' => $this->faker->optional()->randomElements(['Asthma', 'Diabetes', 'Hypertension', 'Allergies'], $this->faker->numberBetween(0, 2)),
            'additional_info' => $this->faker->optional()->paragraph,
            'profile_picture' => null,
            'social_media_links' => $this->faker->optional()->randomElements([
                'linkedin' => 'https://linkedin.com/in/' . $this->faker->userName,
                'twitter' => 'https://twitter.com/' . $this->faker->userName,
                'website' => 'https://' . $this->faker->domainName,
            ], $this->faker->numberBetween(0, 2)),
        ];
    }

    /**
     * Indicate that the profile is for a student.
     */
    public function student(): static
    {
        return $this->state(fn (array $attributes) => [
            'emergency_contact_name' => $this->faker->name,
            'emergency_contact_phone' => $this->faker->phoneNumber,
            'emergency_contact_relationship' => $this->faker->randomElement(['parent', 'guardian', 'relative']),
            'parent_name' => $this->faker->name,
            'parent_phone' => $this->faker->phoneNumber,
            'parent_email' => $this->faker->safeEmail,
            'medical_conditions' => $this->faker->optional(0.3)->randomElements(['Asthma', 'Diabetes', 'Allergies'], $this->faker->numberBetween(1, 2)),
        ]);
    }

    /**
     * Indicate that the profile is for a teacher.
     */
    public function teacher(): static
    {
        return $this->state(fn (array $attributes) => [
            'emergency_contact_name' => $this->faker->name,
            'emergency_contact_phone' => $this->faker->phoneNumber,
            'emergency_contact_relationship' => $this->faker->randomElement(['spouse', 'parent', 'sibling', 'friend']),
            'parent_name' => null,
            'parent_phone' => null,
            'parent_email' => null,
            'medical_conditions' => null,
            'social_media_links' => [
                'linkedin' => 'https://linkedin.com/in/' . $this->faker->userName,
                'website' => $this->faker->optional()->url,
            ],
        ]);
    }

    /**
     * Indicate that the profile has complete emergency contact information.
     */
    public function withEmergencyContact(): static
    {
        return $this->state(fn (array $attributes) => [
            'emergency_contact_name' => $this->faker->name,
            'emergency_contact_phone' => $this->faker->phoneNumber,
            'emergency_contact_relationship' => $this->faker->randomElement(['parent', 'guardian', 'spouse', 'sibling', 'friend']),
        ]);
    }

    /**
     * Indicate that the profile has complete parent information.
     */
    public function withParentInfo(): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_name' => $this->faker->name,
            'parent_phone' => $this->faker->phoneNumber,
            'parent_email' => $this->faker->safeEmail,
        ]);
    }

    /**
     * Indicate that the profile has medical conditions.
     */
    public function withMedicalConditions(): static
    {
        return $this->state(fn (array $attributes) => [
            'medical_conditions' => $this->faker->randomElements(['Asthma', 'Diabetes', 'Hypertension', 'Allergies', 'Heart Disease'], $this->faker->numberBetween(1, 3)),
        ]);
    }

    /**
     * Indicate that the profile is incomplete (missing required fields).
     */
    public function incomplete(): static
    {
        return $this->state(fn (array $attributes) => [
            'emergency_contact_name' => null,
            'emergency_contact_phone' => null,
            'parent_name' => null,
            'parent_phone' => null,
        ]);
    }

    /**
     * Indicate that the profile has social media links.
     */
    public function withSocialMedia(): static
    {
        return $this->state(fn (array $attributes) => [
            'social_media_links' => [
                'linkedin' => 'https://linkedin.com/in/' . $this->faker->userName,
                'twitter' => 'https://twitter.com/' . $this->faker->userName,
                'website' => 'https://' . $this->faker->domainName,
                'github' => 'https://github.com/' . $this->faker->userName,
            ],
        ]);
    }
}