<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Actions;

use App\Modules\Learning\Models\QuizAttempt;

/**
 * Menjumlahkan nilai percobaan dan menetapkan kelulusannya.
 *
 * Dipanggil dua kali dalam hidup sebuah percobaan: saat dikumpulkan, dan
 * lagi setiap kali mentor menilai sebuah jawaban esai.
 */
class GradeQuizAttempt
{
    public function handle(QuizAttempt $attempt): QuizAttempt
    {
        // Nilai penuh disalin saat percobaan dimulai, tetapi soal bisa
        // bertambah sesudahnya; yang berlaku adalah isi kuis saat dinilai.
        $maxScore = $attempt->quiz->maxScore();
        $score = (float) $attempt->answers()->sum('score_awarded');

        /*
         * Kelulusan ditahan selama masih ada esai yang belum dinilai.
         * Menetapkannya lebih awal berarti peserta dinyatakan tidak lulus
         * atas soal yang belum pernah dibaca siapa pun.
         */
        $pending = $attempt->answers()->whereNull('is_correct')->exists();

        $attempt->update([
            'score' => $score,
            'max_score' => $maxScore,
            'is_passed' => $pending
                ? null
                : $maxScore > 0 && ($score / $maxScore * 100) >= $attempt->quiz->passing_score,
        ]);

        return $attempt->refresh();
    }
}
