<?php

namespace Database\Factories;

use App\Models\StudyMaterial;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StudyMaterial>
 */
class StudyMaterialFactory extends Factory
{
    protected $model = StudyMaterial::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $types = ['pdf', 'document', 'presentation', 'image', 'video', 'link'];
        $type = $this->faker->randomElement($types);
        
        return [
            'batch_id' => Batch::factory(),
            'teacher_id' => User::factory(),
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->optional()->paragraph(),
            'chapter' => $this->faker->optional()->words(2, true),
            'type' => $type,
            'file_path' => $type !== 'link' ? 'study-materials/sample-file.' . $this->getExtensionForType($type) : null,
            'external_link' => $type === 'link' ? $this->faker->url() : null,
            'file_size' => $type !== 'link' ? $this->faker->numberBetween(1024, 10485760) : null, // 1KB to 10MB
            'version' => now()->format('Y-m-d H:i:s'),
            'original_filename' => $type !== 'link' ? 'original-' . $this->faker->word() . '.' . $this->getExtensionForType($type) : null,
            'status' => $this->faker->randomElement(['active', 'inactive']),
        ];
    }

    /**
     * Get file extension for material type
     */
    private function getExtensionForType(string $type): string
    {
        return match ($type) {
            'pdf' => 'pdf',
            'document' => 'docx',
            'presentation' => 'pptx',
            'image' => 'jpg',
            'video' => 'mp4',
            default => 'pdf'
        };
    }

    /**
     * Create a PDF material
     */
    public function pdf(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'pdf',
            'file_path' => 'study-materials/sample-document.pdf',
            'external_link' => null,
            'file_size' => $this->faker->numberBetween(102400, 5242880), // 100KB to 5MB
            'original_filename' => 'document-' . $this->faker->word() . '.pdf',
        ]);
    }

    /**
     * Create an image material
     */
    public function image(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'image',
            'file_path' => 'study-materials/sample-image.jpg',
            'external_link' => null,
            'file_size' => $this->faker->numberBetween(51200, 2097152), // 50KB to 2MB
            'original_filename' => 'image-' . $this->faker->word() . '.jpg',
        ]);
    }

    /**
     * Create a link material
     */
    public function link(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'link',
            'file_path' => null,
            'external_link' => $this->faker->url(),
            'file_size' => null,
            'original_filename' => null,
        ]);
    }

    /**
     * Create an active material
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
        ]);
    }

    /**
     * Create an inactive material
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}