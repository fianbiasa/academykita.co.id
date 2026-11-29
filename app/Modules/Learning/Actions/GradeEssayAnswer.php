<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Actions;

use App\Modules\Learning\Models\QuizAnswer;
use App\Modules\Learning\Models\QuizAttempt;
use App\Modules\Shared\Models\User;

/**
 * Penilaian manual satu jawaban esai oleh mentor.
 */
class GradeEssayAnswer
{
    public function __construct(private readonly GradeQuizAttempt $grade) {}

    public function handle(
        QuizAnswer $answer,
        User $grader,
        float $score,
        ?string $feedback = null,
    ): QuizAttempt {
        $question = $answer->question;

        // Nilai dijepit pada bobot soalnya. Mentor yang salah ketik tidak
        // boleh membuat satu soal bernilai lebih dari seluruh kuis.
        $awarded = max(0.0, min($score, (float) $question->score));

        $answer->update([
            'score_awarded' => $awarded,
            /*
             * Untuk esai, `is_correct` berarti "dinilai benar sepenuhnya".
             * Nilai sebagian tetap tercermin pada score_awarded. Yang
             * penting bagi alur kerja adalah kolom ini tidak lagi null —
             * null-lah yang menandai "menunggu penilaian".
             */
            'is_correct' => $awarded >= (float) $question->score,
            'feedback' => $feedback,
        ]);

        $attempt = $answer->attempt;

        $attempt->update(['graded_by' => $grader->getKey(), 'graded_at' => now()]);

        return $this->grade->handle($attempt);
    }
}
