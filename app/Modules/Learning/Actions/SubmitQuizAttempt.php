<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Actions;

use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuizAnswer;
use App\Modules\Learning\Models\QuizAttempt;
use Illuminate\Support\Facades\DB;

/**
 * Mengumpulkan jawaban dan menilai soal objektif.
 *
 * Soal esai tidak dinilai di sini: `is_correct` dibiarkan null, dan
 * percobaannya masuk antrean penilaian mentor.
 */
class SubmitQuizAttempt
{
    public function __construct(private readonly GradeQuizAttempt $grade) {}

    /**
     * @param  array<int, array{options?: list<int>, text?: string|null}>  $answers  Dikunci id soal.
     */
    public function handle(QuizAttempt $attempt, array $answers): QuizAttempt
    {
        return DB::transaction(function () use ($attempt, $answers): QuizAttempt {
            $questions = Question::with('options')
                ->where('quiz_id', $attempt->quiz_id)
                ->get();

            foreach ($questions as $question) {
                $given = $answers[$question->id] ?? [];

                QuizAnswer::updateOrCreate(
                    ['quiz_attempt_id' => $attempt->getKey(), 'question_id' => $question->getKey()],
                    $this->evaluate($question, $given),
                );
            }

            $attempt->update([
                'submitted_at' => now(),
                'time_spent_seconds' => (int) $attempt->started_at->diffInSeconds(now()),
            ]);

            return $this->grade->handle($attempt);
        });
    }

    /**
     * @param  array{options?: list<int>, text?: string|null}  $given
     * @return array<string, mixed>
     */
    private function evaluate(Question $question, array $given): array
    {
        if (! $question->type->isAutoGradable()) {
            return [
                'answer_text' => $given['text'] ?? null,
                'selected_option_ids' => null,
                // Null menandai "menunggu penilaian", bukan "salah".
                'is_correct' => null,
                'score_awarded' => 0,
            ];
        }

        $selected = array_values(array_unique(array_map(intval(...), $given['options'] ?? [])));
        $correct = $question->correctOptionIds();

        sort($selected);
        sort($correct);

        /*
         * Pilihan jamak dinilai utuh: seluruh jawaban benar harus dipilih,
         * dan tidak satu pun yang salah. Nilai sebagian membuat peserta
         * yang mencentang semua pilihan selalu mendapat angka, dan pada uji
         * kompetensi itu menyesatkan.
         */
        $isCorrect = $selected === $correct && $selected !== [];

        return [
            'selected_option_ids' => $selected,
            'answer_text' => null,
            'is_correct' => $isCorrect,
            'score_awarded' => $isCorrect ? $question->score : 0,
        ];
    }
}
