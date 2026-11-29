<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Database\Factories;

use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuestionOption;
use App\Modules\Learning\Models\Quiz;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'quiz_id' => Quiz::factory(),
            'type' => QuestionType::SingleChoice,
            'text' => fake()->sentence().'?',
            'score' => 1,
            'sort_order' => 0,
        ];
    }

    public function essay(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => QuestionType::Essay,
        ]);
    }

    public function multiple(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => QuestionType::MultipleChoice,
        ]);
    }

    /**
     * Melengkapi soal dengan pilihan jawaban; yang pertama benar.
     */
    public function withOptions(int $count = 4, int $correct = 1): static
    {
        return $this->afterCreating(function (Question $question) use ($count, $correct): void {
            for ($i = 0; $i < $count; $i++) {
                QuestionOption::create([
                    'question_id' => $question->id,
                    'text' => 'Pilihan '.chr(65 + $i),
                    'is_correct' => $i < $correct,
                    'sort_order' => $i,
                ]);
            }
        });
    }
}
