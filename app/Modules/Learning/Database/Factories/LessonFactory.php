<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Database\Factories;

use App\Modules\Learning\Enums\LessonType;
use App\Modules\Learning\Enums\VideoProvider;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = 'Pelajaran '.fake()->unique()->word();

        return [
            'course_module_id' => CourseModule::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'type' => LessonType::Text,
            'content' => '<p>'.fake()->paragraph().'</p>',
            'is_preview' => false,
            'sort_order' => 0,
        ];
    }

    public function video(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => LessonType::Video,
            'content' => null,
            'video_provider' => VideoProvider::Youtube,
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'duration_seconds' => fake()->numberBetween(120, 1800),
        ]);
    }

    public function preview(): static
    {
        return $this->state(fn (array $attributes): array => ['is_preview' => true]);
    }
}
