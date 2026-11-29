<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Database\Factories;

use App\Modules\Learning\Enums\QuizType;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\Quiz;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quiz>
 */
class QuizFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'title' => 'Kuis '.fake()->unique()->word(),
            'type' => QuizType::Quiz,
            'passing_score' => 70,
            'shuffle_questions' => false,
            'show_correct_answers' => true,
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => ['is_published' => false]);
    }

    public function limitedTo(int $attempts): static
    {
        return $this->state(fn (array $attributes): array => ['max_attempts' => $attempts]);
    }

    public function timed(int $minutes): static
    {
        return $this->state(fn (array $attributes): array => ['duration_minutes' => $minutes]);
    }
}
