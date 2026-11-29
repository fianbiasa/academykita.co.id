<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Database\Factories;

use App\Modules\Learning\Enums\CourseAccessType;
use App\Modules\Learning\Enums\CourseLevel;
use App\Modules\Learning\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = 'Kelas '.fake()->unique()->word();

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'summary' => fake()->sentence(),
            'level' => CourseLevel::Dasar,
            'estimated_minutes' => fake()->numberBetween(60, 600),
            'access_type' => CourseAccessType::EnrolledOnly,
            'requires_sequential' => false,
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => ['is_published' => false]);
    }

    public function free(): static
    {
        return $this->state(fn (array $attributes): array => [
            'access_type' => CourseAccessType::Free,
        ]);
    }

    public function sequential(): static
    {
        return $this->state(fn (array $attributes): array => ['requires_sequential' => true]);
    }
}
