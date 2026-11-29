<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Actions;

use App\Modules\Learning\Models\Quiz;
use App\Modules\Learning\Models\QuizAttempt;
use App\Modules\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Memulai satu percobaan pengerjaan kuis.
 */
class StartQuizAttempt
{
    public function handle(Quiz $quiz, User $user): QuizAttempt
    {
        return DB::transaction(function () use ($quiz, $user): QuizAttempt {
            /*
             * Percobaan milik peserta ini dikunci lebih dulu. Dua tab yang
             * menekan "Mulai" bersamaan akan sama-sama membaca jumlah
             * percobaan yang sama: tanpa kunci, keduanya lolos batas
             * percobaan, dan keduanya menulis nomor yang sama — ditolak
             * indeks unik sebagai galat yang tidak bisa dijelaskan ke
             * peserta.
             */
            $existing = QuizAttempt::where('quiz_id', $quiz->getKey())
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->get();

            $unfinished = $existing->firstWhere('submitted_at', null);

            // Percobaan yang belum dikumpulkan dilanjutkan, bukan ditambah.
            if ($unfinished !== null) {
                return $unfinished;
            }

            if ($quiz->max_attempts !== null && $existing->count() >= $quiz->max_attempts) {
                throw new LogicException(
                    "Batas percobaan kuis ini sudah tercapai ({$quiz->max_attempts} kali).",
                );
            }

            return QuizAttempt::create([
                'quiz_id' => $quiz->getKey(),
                'user_id' => $user->getKey(),
                'attempt_number' => $existing->count() + 1,
                'started_at' => now(),
                'max_score' => $quiz->maxScore(),
            ]);
        });
    }

    /**
     * Apakah peserta masih boleh memulai percobaan baru.
     */
    public function isAllowed(Quiz $quiz, User $user): bool
    {
        if ($quiz->max_attempts === null) {
            return true;
        }

        $used = QuizAttempt::where('quiz_id', $quiz->getKey())
            ->where('user_id', $user->getKey())
            ->whereNotNull('submitted_at')
            ->count();

        return $used < $quiz->max_attempts;
    }
}
